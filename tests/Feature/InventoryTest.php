<?php

namespace Tests\Feature;

use App\Enums\CopyStatus;
use App\Enums\GradeBand;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\BorrowTransaction;
use App\Models\Category;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_categories_and_shelves(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post(route('inventory.categories.store'), [
            'name' => 'Young Readers',
            'description' => 'Books for early readers.',
        ])->assertRedirect(route('inventory.categories.index'));

        $category = Category::query()->where('name', 'Young Readers')->firstOrFail();
        $this->assertSame('young-readers', $category->slug);

        $this->put(route('inventory.categories.update', $category), [
            'name' => 'Early Readers',
            'description' => 'Updated description.',
        ])->assertRedirect(route('inventory.categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Early Readers',
            'slug' => 'early-readers',
        ]);
        $this->delete(route('inventory.categories.destroy', $category->fresh()))
            ->assertRedirect(route('inventory.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);

        $categoryInUse = Category::factory()->create();
        Book::factory()->create(['category_id' => $categoryInUse->id]);
        $this->delete(route('inventory.categories.destroy', $categoryInUse))
            ->assertSessionHasErrors('category');
        $this->assertDatabaseHas('categories', ['id' => $categoryInUse->id]);

        $this->post(route('inventory.shelves.store'), [
            'code' => 'A-01',
            'name' => 'Storybook shelf',
            'description' => null,
        ])->assertRedirect(route('inventory.shelves.index'));

        $shelf = Shelf::query()->where('code', 'A-01')->firstOrFail();
        $copy = BookCopy::factory()->create(['shelf_id' => $shelf->id]);

        $this->put(route('inventory.shelves.update', $shelf), [
            'code' => 'A-02',
            'name' => 'Updated shelf',
            'description' => null,
        ])->assertRedirect(route('inventory.shelves.index'));

        $this->delete(route('inventory.shelves.destroy', $shelf->fresh()))
            ->assertRedirect(route('inventory.shelves.index'));
        $this->assertDatabaseMissing('shelves', ['id' => $shelf->id]);
        $this->assertDatabaseHas('book_copies', ['id' => $copy->id, 'shelf_id' => null]);
    }

    public function test_staff_can_view_inventory_but_cannot_change_it(): void
    {
        $staff = User::factory()->create();
        $category = Category::factory()->create();

        $this->actingAs($staff)
            ->get(route('inventory.books.index'))
            ->assertOk();

        $this->post(route('inventory.books.store'), $this->bookData($category))
            ->assertForbidden();

        $this->post(route('inventory.categories.store'), [
            'name' => 'Not allowed',
        ])->assertForbidden();

        $this->assertDatabaseMissing('books', ['title' => 'The Forest Library']);
        $this->assertDatabaseMissing('categories', ['name' => 'Not allowed']);
    }

    public function test_admin_can_render_inventory_lists_forms_and_book_details(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $shelf = Shelf::factory()->create();
        $book = Book::factory()->create([
            'category_id' => $category->id,
            'title' => 'The Forest Library',
        ]);
        $copy = BookCopy::factory()->create([
            'book_id' => $book->id,
            'shelf_id' => $shelf->id,
        ]);
        $this->actingAs($admin);

        $routes = [
            route('inventory.categories.index'),
            route('inventory.categories.create'),
            route('inventory.categories.edit', $category),
            route('inventory.shelves.index'),
            route('inventory.shelves.create'),
            route('inventory.shelves.edit', $shelf),
            route('inventory.books.index'),
            route('inventory.books.create'),
            route('inventory.books.show', $book),
            route('inventory.books.edit', $book),
            route('inventory.books.copies.index', $book),
            route('inventory.books.copies.create', $book),
            route('inventory.books.copies.edit', [$book, $copy]),
        ];

        foreach ($routes as $route) {
            $this->get($route)->assertOk();
        }

        $this->get(route('inventory.books.show', $book))
            ->assertSee('The Forest Library')
            ->assertSee('book-cover-title-cover-'.$book->id);
    }

    public function test_nested_copy_routes_cannot_access_a_copy_from_another_book(): void
    {
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create();
        $otherBook = Book::factory()->create();
        $copy = BookCopy::factory()->create(['book_id' => $otherBook->id]);

        $this->actingAs($admin)
            ->get(route('inventory.books.copies.edit', [$book, $copy]))
            ->assertNotFound();
    }

    public function test_admin_can_create_books_with_normalized_isbns_and_cannot_set_system_fields(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $data = $this->bookData($category) + [
            'isbn' => '978-1-4028-9462-6',
            'cover_path' => 'untrusted/cover.svg',
            'archived_at' => now()->toDateTimeString(),
        ];

        $this->actingAs($admin)
            ->post(route('inventory.books.store'), $data)
            ->assertRedirect();

        $book = Book::query()->where('title', 'The Forest Library')->firstOrFail();

        $this->assertSame('9781402894626', $book->isbn);
        $this->assertNull($book->cover_path);
        $this->assertNull($book->archived_at);
        $this->assertFalse($book->is_featured);

        $duplicateIsbn = $this->bookData($category) + ['isbn' => '978-1-4028-9462-6'];
        $this->post(route('inventory.books.store'), $duplicateIsbn)
            ->assertSessionHasErrors('isbn');
    }

    public function test_copy_accession_numbers_are_unique_and_borrowed_status_is_not_editable(): void
    {
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create();
        $shelf = Shelf::factory()->create();
        $this->actingAs($admin);

        $this->post(route('inventory.books.copies.store', $book), [
            'accession_number' => 'ACC-000001',
            'shelf_id' => $shelf->id,
            'condition_notes' => 'Good condition.',
            'acquired_at' => '2025-01-15',
        ])->assertRedirect(route('inventory.books.copies.index', $book));

        $copy = BookCopy::query()->where('accession_number', 'ACC-000001')->firstOrFail();
        $this->assertSame(CopyStatus::Available, $copy->status);

        $this->post(route('inventory.books.copies.store', $book), [
            'accession_number' => 'ACC-000001',
        ])->assertSessionHasErrors('accession_number');

        $this->put(route('inventory.books.copies.update', [$book, $copy]), [
            'accession_number' => $copy->accession_number,
            'shelf_id' => $shelf->id,
            'status' => CopyStatus::Borrowed->value,
        ])->assertSessionHasErrors('status');
        $this->assertSame(CopyStatus::Available, $copy->fresh()->status);

        $copy->forceFill(['status' => CopyStatus::Borrowed])->save();
        $this->put(route('inventory.books.copies.update', [$book, $copy]), [
            'accession_number' => $copy->accession_number,
            'shelf_id' => $shelf->id,
            'status' => CopyStatus::Available->value,
        ])->assertSessionHasErrors('status');
        $this->assertSame(CopyStatus::Borrowed, $copy->fresh()->status);

        $lostCopy = BookCopy::factory()->create(['book_id' => $book->id]);
        $this->put(route('inventory.books.copies.update', [$book, $lostCopy]), [
            'accession_number' => $lostCopy->accession_number,
            'status' => CopyStatus::Lost->value,
        ])->assertSessionHasErrors('status');
        $this->assertSame(CopyStatus::Available, $lostCopy->fresh()->status);

        $lostCopy->forceFill(['status' => CopyStatus::Lost])->save();
        $this->put(route('inventory.books.copies.update', [$book, $lostCopy]), [
            'accession_number' => $lostCopy->accession_number,
            'status' => CopyStatus::Available->value,
        ])->assertSessionHasErrors('status');
        $this->assertSame(CopyStatus::Lost, $lostCopy->fresh()->status);

        $deletableCopy = BookCopy::factory()->create(['book_id' => $book->id]);
        $this->delete(route('inventory.books.copies.destroy', [$book, $deletableCopy]))
            ->assertRedirect(route('inventory.books.copies.index', $book));
        $this->assertDatabaseMissing('book_copies', ['id' => $deletableCopy->id]);
    }

    public function test_cover_uploads_are_randomized_replaced_and_removed_safely(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create(['cover_path' => 'book-covers/old-cover.jpg']);
        Storage::disk('public')->put('book-covers/old-cover.jpg', 'old cover');

        $this->actingAs($admin)
            ->put(route('inventory.books.update', $book), $this->bookData($book->category) + [
                'cover' => UploadedFile::fake()->create('front-cover.png', 10, 'image/png'),
            ])
            ->assertRedirect(route('inventory.books.show', $book));

        $newCoverPath = $book->fresh()->cover_path;
        $this->assertIsString($newCoverPath);
        $this->assertNotSame('front-cover.png', basename($newCoverPath));
        Storage::disk('public')->assertExists($newCoverPath);
        Storage::disk('public')->assertMissing('book-covers/old-cover.jpg');

        $this->put(route('inventory.books.update', $book), $this->bookData($book->category) + [
            'remove_cover' => '1',
        ])->assertRedirect(route('inventory.books.show', $book));

        $this->assertNull($book->fresh()->cover_path);
        Storage::disk('public')->assertMissing($newCoverPath);
    }

    public function test_svg_and_oversized_cover_uploads_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $this->actingAs($admin);

        $this->post(route('inventory.books.store'), $this->bookData($category) + [
            'cover' => UploadedFile::fake()->create('unsafe.svg', 10, 'image/svg+xml'),
        ])->assertSessionHasErrors('cover');

        $response = $this->post(route('inventory.books.store'), $this->bookData($category) + [
            'cover' => UploadedFile::fake()->create('too-large.png', 4097, 'image/png'),
        ]);

        $response->assertSessionHasErrors('cover');
        $this->assertStringContainsString('4096 kilobytes', session('errors')->first('cover'));
    }

    public function test_books_and_copies_with_loan_history_cannot_be_deleted_but_can_be_archived(): void
    {
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create();
        $copy = BookCopy::factory()->create(['book_id' => $book->id]);
        BorrowTransaction::factory()->create(['book_copy_id' => $copy->id]);
        $this->actingAs($admin);

        $this->delete(route('inventory.books.copies.destroy', [$book, $copy]))
            ->assertSessionHasErrors('copy');
        $this->assertDatabaseHas('book_copies', ['id' => $copy->id]);

        $this->delete(route('inventory.books.destroy', $book))
            ->assertSessionHasErrors('book');
        $this->assertDatabaseHas('books', ['id' => $book->id]);

        $this->patch(route('inventory.books.archive', $book))
            ->assertRedirect(route('inventory.books.show', $book));
        $this->assertNotNull($book->fresh()->archived_at);
        $this->assertDatabaseMissing('books', [
            'id' => $book->id,
            'archived_at' => null,
        ]);
        $this->assertNull(Book::query()->visible()->find($book->id));
    }

    public function test_books_without_loan_history_can_be_deleted_with_their_copies(): void
    {
        $admin = User::factory()->admin()->create();
        $book = Book::factory()->create();
        $copy = BookCopy::factory()->create(['book_id' => $book->id]);

        $this->actingAs($admin)
            ->delete(route('inventory.books.destroy', $book))
            ->assertRedirect(route('inventory.books.index'));

        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        $this->assertDatabaseMissing('book_copies', ['id' => $copy->id]);
    }

    public function test_book_search_treats_like_wildcards_as_literal_characters(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        Book::factory()->create([
            'category_id' => $category->id,
            'title' => '100% Fun',
        ]);
        Book::factory()->create([
            'category_id' => $category->id,
            'title' => '100X Fun',
        ]);

        $this->actingAs($admin)
            ->get(route('inventory.books.index', ['search' => '100%']))
            ->assertOk()
            ->assertSee('100% Fun')
            ->assertDontSee('100X Fun');
    }

    /**
     * @return array<string, mixed>
     */
    private function bookData(Category $category): array
    {
        return [
            'title' => 'The Forest Library',
            'author' => 'A. Reader',
            'category_id' => $category->id,
            'grade_band' => GradeBand::AllLevels->value,
        ];
    }
}
