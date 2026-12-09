<?php

namespace Tests\Feature;

use App\Enums\CopyStatus;
use App\Enums\GradeBand;
use App\Enums\LoanStatus;
use App\Models\Announcement;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\BorrowTransaction;
use App\Models\Category;
use App\Models\Inquiry;
use App\Models\Setting;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPortalTest extends TestCase
{
    use RefreshDatabase;

    public static function catalogSearchValues(): array
    {
        return [
            'title' => ['Forest'],
            'author' => ['Mia Reader'],
            'ISBN' => ['9780000000001'],
            'accession number' => ['SIES-ACC-0001'],
        ];
    }

    #[DataProvider('catalogSearchValues')]
    public function test_catalog_search_finds_books_by_each_supported_field(string $search): void
    {
        $category = Category::factory()->create();
        $book = Book::factory()->create([
            'title' => 'The Forest Library',
            'author' => 'Mia Reader',
            'isbn' => '9780000000001',
            'category_id' => $category->id,
        ]);
        BookCopy::factory()->create([
            'book_id' => $book->id,
            'accession_number' => 'SIES-ACC-0001',
        ]);

        $this->get(route('catalog.index', ['q' => $search]))
            ->assertOk()
            ->assertSee('The Forest Library');
    }

    public function test_catalog_search_escapes_like_wildcards(): void
    {
        $category = Category::factory()->create();
        $searchCases = [
            ['100%', '100% Fun', '100X Fun'],
            ['Forest_', 'Forest_Story', 'ForestXStory'],
            ['C:\\', 'C:\\Library Books', 'C:Library Books'],
        ];

        foreach ($searchCases as [$search, $matchingTitle, $nonMatchingTitle]) {
            Book::factory()->create([
                'category_id' => $category->id,
                'title' => $matchingTitle,
            ]);
            Book::factory()->create([
                'category_id' => $category->id,
                'title' => $nonMatchingTitle,
            ]);

            $this->get(route('catalog.index', ['q' => $search]))
                ->assertOk()
                ->assertSee($matchingTitle)
                ->assertDontSee($nonMatchingTitle);
        }
    }

    public function test_catalog_filters_by_category_grade_level_and_availability(): void
    {
        $science = Category::factory()->create(['name' => 'Science']);
        $stories = Category::factory()->create(['name' => 'Stories']);
        $scienceBook = Book::factory()->create([
            'title' => 'Science for Readers',
            'category_id' => $science->id,
            'grade_band' => GradeBand::Grades4To6,
        ]);
        $storyBook = Book::factory()->create([
            'title' => 'Story for Readers',
            'category_id' => $stories->id,
            'grade_band' => GradeBand::Grades1To3,
        ]);
        BookCopy::factory()->create(['book_id' => $scienceBook->id]);
        $unavailableCopy = BookCopy::factory()->create(['book_id' => $storyBook->id]);
        $unavailableCopy->forceFill(['status' => CopyStatus::Borrowed])->save();

        $this->get(route('catalog.index', ['category_id' => $science->id]))
            ->assertOk()
            ->assertSee('Science for Readers')
            ->assertDontSee('Story for Readers');

        $this->get(route('catalog.index', ['grade_band' => GradeBand::Grades1To3->value]))
            ->assertOk()
            ->assertSee('Story for Readers')
            ->assertDontSee('Science for Readers');

        $this->get(route('catalog.index', ['availability' => 'available']))
            ->assertOk()
            ->assertSee('Science for Readers')
            ->assertDontSee('Story for Readers');
    }

    public function test_catalog_sort_options_are_whitelisted_and_order_books_deterministically(): void
    {
        $category = Category::factory()->create();
        $zulu = Book::factory()->create([
            'title' => 'Zulu Book',
            'author' => 'A Reader',
            'category_id' => $category->id,
        ]);
        BookCopy::factory()->create(['book_id' => $zulu->id]);
        $alpha = Book::factory()->create([
            'title' => 'Alpha Book',
            'author' => 'Z Reader',
            'category_id' => $category->id,
        ]);
        BookCopy::factory()->count(2)->create(['book_id' => $alpha->id]);
        $middle = Book::factory()->create([
            'title' => 'Middle Book',
            'author' => 'M Reader',
            'category_id' => $category->id,
        ]);
        $unavailableCopy = BookCopy::factory()->create(['book_id' => $middle->id]);
        $unavailableCopy->forceFill(['status' => CopyStatus::Borrowed])->save();

        $this->get(route('catalog.index', ['sort' => 'title']))
            ->assertOk()
            ->assertViewHas('books', static fn (LengthAwarePaginator $books): bool => $books
                ->pluck('title')->all() === ['Alpha Book', 'Middle Book', 'Zulu Book']);

        $this->get(route('catalog.index', ['sort' => 'author']))
            ->assertOk()
            ->assertViewHas('books', static fn (LengthAwarePaginator $books): bool => $books
                ->pluck('title')->all() === ['Zulu Book', 'Middle Book', 'Alpha Book']);

        $this->get(route('catalog.index', ['sort' => 'availability']))
            ->assertOk()
            ->assertViewHas('books', static fn (LengthAwarePaginator $books): bool => $books
                ->pluck('title')->all() === ['Alpha Book', 'Zulu Book', 'Middle Book']);

        $this->get(route('catalog.index', ['sort' => 'title desc']))
            ->assertSessionHasErrors('sort');
    }

    public function test_catalog_paginates_and_preserves_filters_in_page_links(): void
    {
        $category = Category::factory()->create();
        foreach (range(1, 13) as $number) {
            Book::factory()->create([
                'category_id' => $category->id,
                'title' => sprintf('Reader Book %02d', $number),
            ]);
        }

        $this->get(route('catalog.index', [
            'category_id' => $category->id,
            'page' => 2,
        ]))
            ->assertOk()
            ->assertSee('Reader Book 01')
            ->assertSee('Page 2 of 2')
            ->assertSee('category_id='.$category->id);
    }

    public function test_book_details_show_availability_and_shelf_without_showing_withdrawn_copies(): void
    {
        $category = Category::factory()->create();
        $shelf = Shelf::factory()->create(['code' => 'A-01', 'name' => 'Story shelf']);
        $book = Book::factory()->create([
            'title' => 'The Forest Path',
            'author' => 'Mia Reader',
            'category_id' => $category->id,
            'synopsis' => 'A story about a quiet forest.',
        ]);
        BookCopy::factory()->create([
            'book_id' => $book->id,
            'shelf_id' => $shelf->id,
        ]);
        $borrowedCopy = BookCopy::factory()->create(['book_id' => $book->id]);
        $borrowedCopy->forceFill(['status' => CopyStatus::Borrowed])->save();
        $withdrawnCopy = BookCopy::factory()->create(['book_id' => $book->id]);
        $withdrawnCopy->forceFill(['status' => CopyStatus::Withdrawn])->save();

        $this->get(route('catalog.show', $book))
            ->assertOk()
            ->assertSee('1 of 2 copies')
            ->assertSee('Story shelf')
            ->assertSee('A-01')
            ->assertSee('A story about a quiet forest.');
    }

    public function test_archived_books_are_hidden_from_catalog_and_direct_details(): void
    {
        $book = Book::factory()->create([
            'title' => 'Archived Story',
            'archived_at' => now(),
        ]);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertDontSee('Archived Story');

        $this->get(route('catalog.show', $book))
            ->assertNotFound();
    }

    public function test_home_shows_featured_new_books_published_news_and_library_hours(): void
    {
        $this->travelTo('2026-12-09 08:00:00');
        $featured = Book::factory()->create([
            'title' => 'Featured Story',
            'is_featured' => true,
        ]);
        BookCopy::factory()->create(['book_id' => $featured->id]);
        $latest = Book::factory()->create(['title' => 'New Science Book']);
        BookCopy::factory()->create(['book_id' => $latest->id]);
        Book::factory()->create([
            'title' => 'Archived Featured Book',
            'is_featured' => true,
            'archived_at' => now(),
        ]);
        Announcement::factory()->create([
            'title' => 'Published library news',
            'slug' => 'published-library-news',
            'published_at' => now()->subHour(),
        ]);
        Announcement::factory()->unpublished()->create([
            'title' => 'Unpublished library news',
            'slug' => 'unpublished-library-news',
        ]);
        Announcement::factory()->create([
            'title' => 'Future library news',
            'slug' => 'future-library-news',
            'published_at' => now()->addDay(),
        ]);
        Setting::query()->create(['key' => 'library_hours', 'value' => '8:00 AM to 3:00 PM']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Featured Story')
            ->assertSee('New Science Book')
            ->assertSee('Published library news')
            ->assertSee('8:00 AM to 3:00 PM')
            ->assertDontSee('Archived Featured Book')
            ->assertDontSee('Unpublished library news')
            ->assertDontSee('Future library news');
    }

    public function test_announcements_and_events_show_only_published_matching_items(): void
    {
        $this->travelTo('2026-12-09 08:00:00');
        $announcement = Announcement::factory()->create([
            'title' => 'Published announcement',
            'slug' => 'published-announcement',
            'body' => 'The library has new reading lists.',
        ]);
        $event = Announcement::factory()->event()->create([
            'title' => 'Published reading event',
            'slug' => 'published-reading-event',
        ]);
        $unpublished = Announcement::factory()->unpublished()->create([
            'title' => 'Draft announcement',
            'slug' => 'draft-announcement',
        ]);
        $future = Announcement::factory()->event()->create([
            'title' => 'Future event draft',
            'slug' => 'future-event-draft',
            'published_at' => now()->addDay(),
        ]);

        $this->get(route('announcements.index'))
            ->assertOk()
            ->assertSee('Published announcement')
            ->assertDontSee('Published reading event')
            ->assertDontSee('Draft announcement')
            ->assertDontSee('Future event draft');

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Published reading event')
            ->assertDontSee('Published announcement')
            ->assertDontSee('Future event draft');

        $this->get(route('announcements.show', $announcement->slug))
            ->assertOk()
            ->assertSee('The library has new reading lists.');
        $this->get(route('events.show', $event->slug))->assertOk();
        $this->get(route('announcements.show', $unpublished->slug))->assertNotFound();
        $this->get(route('events.show', $future->slug))->assertNotFound();
    }

    public function test_public_pages_escape_announcement_content(): void
    {
        $announcement = Announcement::factory()->create([
            'title' => '<script>alert(1)</script>',
            'slug' => 'safe-output-check',
            'body' => '<img src=x onerror=alert(1)>',
        ]);

        $this->get(route('announcements.show', $announcement->slug))
            ->assertOk()
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('<img src=x onerror=alert(1)>')
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_rules_page_reads_current_limits_and_hides_fines_when_disabled(): void
    {
        $this->setSetting('max_books_student', '3');
        $this->setSetting('max_books_teacher', '6');
        $this->setSetting('loan_days_student', '8');
        $this->setSetting('loan_days_teacher', '15');
        $this->setSetting('max_renewals', '2');
        $this->setSetting('block_overdue_loans', '1');
        $this->setSetting('fine_per_overdue_day', '0.00');
        $this->setSetting('library_hours', '9:00 AM to 2:00 PM');

        $this->get(route('rules'))
            ->assertOk()
            ->assertSee('3 books at a time')
            ->assertSee('8 days')
            ->assertSee('6 books at a time')
            ->assertSee('15 days')
            ->assertSee('2 times')
            ->assertSee('9:00 AM to 2:00 PM')
            ->assertDontSee('Fine per overdue day');
    }

    public function test_about_and_contact_pages_use_safe_placeholder_settings(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('[School Address]')
            ->assertSee('[Librarian Name]')
            ->assertSee('[Library Hours]');

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('[School Email]')
            ->assertSee('name="_token"', false)
            ->assertSee('name="website"', false);
    }

    public function test_contact_form_saves_only_validated_inquiry_fields(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'Ari Reader',
            'contact' => 'ari@example.test',
            'message' => 'Please help me find a science book.',
            'website' => '',
            'read_at' => '2020-01-01 00:00:00',
        ])
            ->assertRedirect(route('contact'))
            ->assertSessionHas('status', 'Your message has been sent to the library.');

        $inquiry = Inquiry::query()->firstOrFail();
        $this->assertSame('Ari Reader', $inquiry->name);
        $this->assertSame('ari@example.test', $inquiry->contact);
        $this->assertSame('Please help me find a science book.', $inquiry->message);
        $this->assertNull($inquiry->read_at);
    }

    public function test_contact_honeypot_and_required_validation_do_not_save_inquiries(): void
    {
        $this->from(route('contact'))
            ->post(route('contact.store'), [
                'name' => 'Ari Reader',
                'contact' => 'ari@example.test',
                'message' => 'A message.',
                'website' => 'https://bot.example.test',
            ])
            ->assertSessionHasErrors([
                'website' => 'The message could not be submitted. Leave the website field blank.',
            ]);

        $this->from(route('contact'))
            ->post(route('contact.store'), [])
            ->assertSessionHasErrors(['name', 'contact', 'message']);

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_contact_form_is_rate_limited(): void
    {
        $this->travelTo('2026-12-09 08:00:00');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.42'])
                ->post(route('contact.store'), [
                    'name' => 'Ari Reader',
                    'contact' => 'ari@example.test',
                    'message' => 'A library question.',
                    'website' => '',
                ])
                ->assertRedirect(route('contact'));
        }

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.42'])
            ->post(route('contact.store'), [
                'name' => 'Ari Reader',
                'contact' => 'ari@example.test',
                'message' => 'One message too many.',
                'website' => '',
            ])
            ->assertStatus(429);

        $this->assertDatabaseCount('inquiries', 5);
    }

    public function test_public_pages_never_render_borrower_names_or_contact_information(): void
    {
        $borrower = Borrower::factory()->create([
            'first_name' => 'Private Student Name',
            'last_name' => 'Private Family Name',
            'contact_info' => 'private-student@example.test',
        ]);
        $issuer = User::factory()->create();
        $book = Book::factory()->create(['title' => 'Public Catalog Book']);
        $copy = BookCopy::factory()->create(['book_id' => $book->id]);
        $copy->forceFill(['status' => CopyStatus::Borrowed])->save();
        BorrowTransaction::query()->forceCreate([
            'book_copy_id' => $copy->id,
            'open_copy_id' => $copy->id,
            'borrower_id' => $borrower->id,
            'issued_by' => $issuer->id,
            'received_by' => null,
            'borrow_date' => today()->toDateString(),
            'due_date' => today()->addDays(7)->toDateString(),
            'return_date' => null,
            'renewal_count' => 0,
            'status' => LoanStatus::Open,
            'fine_amount' => '0.00',
            'remarks' => null,
        ]);
        $announcement = Announcement::factory()->create([
            'slug' => 'public-information',
            'title' => 'Public information',
        ]);
        $event = Announcement::factory()->event()->create([
            'slug' => 'public-event',
            'title' => 'Public event',
        ]);

        $publicUrls = [
            route('home'),
            route('catalog.index'),
            route('catalog.show', $book),
            route('announcements.index'),
            route('announcements.show', $announcement->slug),
            route('events.index'),
            route('events.show', $event->slug),
            route('rules'),
            route('about'),
            route('contact'),
        ];

        foreach ($publicUrls as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('Private Student Name')
                ->assertDontSee('Private Family Name')
                ->assertDontSee('private-student@example.test');
        }
    }

    private function setSetting(string $key, string $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
