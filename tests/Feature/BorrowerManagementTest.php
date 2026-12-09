<?php

namespace Tests\Feature;

use App\Enums\BorrowerType;
use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\BorrowTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BorrowerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_register_and_edit_borrowers_without_setting_system_fields(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->post(route('borrowers.store'), $this->studentData() + ['is_active' => false])
            ->assertRedirect();

        $borrower = Borrower::query()->where('borrower_no', 'STU-10001')->firstOrFail();
        $this->assertSame(BorrowerType::Student, $borrower->type);
        $this->assertTrue($borrower->is_active);

        $this->put(route('borrowers.update', $borrower), [
            'borrower_no' => 'STU-10001',
            'type' => BorrowerType::Teacher->value,
            'first_name' => 'Ari',
            'last_name' => 'Reader',
            'department' => 'Library',
            'is_active' => false,
        ])->assertRedirect(route('borrowers.show', $borrower));

        $this->assertSame(BorrowerType::Teacher, $borrower->fresh()->type);
        $this->assertSame('Library', $borrower->fresh()->department);
        $this->assertNull($borrower->fresh()->grade_level);
        $this->assertNull($borrower->fresh()->section);
        $this->assertTrue($borrower->fresh()->is_active);
    }

    public function test_borrower_form_requires_fields_for_the_selected_type(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('borrowers.create'))
            ->post(route('borrowers.store'), [
                'borrower_no' => 'TCH-20001',
                'type' => BorrowerType::Teacher->value,
                'first_name' => 'Ari',
                'last_name' => 'Reader',
            ])
            ->assertSessionHasErrors(['department']);

        $this->from(route('borrowers.create'))
            ->post(route('borrowers.store'), [
                'borrower_no' => 'STU-20001',
                'type' => BorrowerType::Student->value,
                'first_name' => 'Sam',
                'last_name' => 'Learner',
            ])
            ->assertSessionHasErrors(['grade_level']);

        $this->assertDatabaseCount('borrowers', 0);
    }

    public function test_admin_can_deactivate_and_reactivate_borrower_login_access(): void
    {
        $admin = User::factory()->admin()->create();
        $borrower = Borrower::factory()->create();
        $login = User::factory()->borrower()->create([
            'name' => $borrower->fullName(),
            'is_active' => true,
        ]);
        $borrower->forceFill(['user_id' => $login->id])->save();

        $this->actingAs($admin)
            ->patch(route('borrowers.active', $borrower), ['active' => false])
            ->assertRedirect(route('borrowers.show', $borrower));

        $this->assertFalse($borrower->fresh()->is_active);
        $this->assertFalse($login->fresh()->is_active);

        $this->patch(route('borrowers.active', $borrower), ['active' => true])
            ->assertRedirect(route('borrowers.show', $borrower));

        $this->assertTrue($borrower->fresh()->is_active);
        $this->assertTrue($login->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'borrower_deactivated',
            'description' => 'Deactivated a borrower account.',
        ]);
        $this->assertDatabaseMissing('activity_logs', [
            'description' => 'Deactivated '.$borrower->borrower_no.'.',
        ]);
    }

    public function test_admin_can_create_and_reset_borrower_login_with_forced_password_change(): void
    {
        $admin = User::factory()->admin()->create();
        $borrower = Borrower::factory()->create();
        $this->actingAs($admin);

        $this->post(route('borrowers.login.create', $borrower), [
            'username' => 'student-login',
            'password' => 'TemporaryPassword123',
            'password_confirmation' => 'TemporaryPassword123',
        ])->assertRedirect(route('borrowers.show', $borrower));

        $login = User::query()->where('username', 'student-login')->firstOrFail();
        $this->assertSame(UserRole::Borrower, $login->role);
        $this->assertSame($borrower->id, $login->borrower->id);
        $this->assertTrue($login->must_change_password);
        $this->assertTrue(Hash::check('TemporaryPassword123', $login->password));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'borrower_login_created',
            'description' => 'Updated login access for a borrower.',
        ]);
        $this->assertDatabaseMissing('activity_logs', [
            'description' => 'Updated login access for '.$borrower->borrower_no.'.',
        ]);

        $login->forceFill(['must_change_password' => false])->save();
        $this->put(route('borrowers.login.reset', $borrower), [
            'password' => 'AnotherTemporaryPassword456',
            'password_confirmation' => 'AnotherTemporaryPassword456',
        ])->assertRedirect(route('borrowers.show', $borrower));

        $this->assertTrue($login->fresh()->must_change_password);
        $this->assertTrue(Hash::check('AnotherTemporaryPassword456', $login->fresh()->password));
    }

    public function test_borrower_sees_only_own_loans_and_borrower_details_escape_free_text(): void
    {
        $ownUser = User::factory()->borrower()->create();
        $otherUser = User::factory()->borrower()->create();
        $ownBorrower = Borrower::factory()->create([
            'user_id' => $ownUser->id,
            'first_name' => '<script>alert(1)</script>',
            'contact_info' => '<img src=x onerror=alert(1)>',
        ]);
        $otherBorrower = Borrower::factory()->create(['user_id' => $otherUser->id]);
        $staff = User::factory()->create();
        $this->createOpenLoan($ownBorrower, $staff, 'A private title');
        $this->createOpenLoan($otherBorrower, $staff, 'A different private title');

        $this->actingAs($ownUser)
            ->get(route('portal.loans.index'))
            ->assertOk()
            ->assertSee('A private title')
            ->assertDontSee('A different private title');

        $this->actingAs($staff)
            ->get(route('borrowers.show', $ownBorrower))
            ->assertOk()
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('<img src=x onerror=alert(1)>')
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }

    public function test_borrower_cannot_open_another_borrowers_loan_history(): void
    {
        $borrowerUser = User::factory()->borrower()->create();
        $otherUser = User::factory()->borrower()->create();
        $borrower = Borrower::factory()->create(['user_id' => $borrowerUser->id]);
        $otherBorrower = Borrower::factory()->create(['user_id' => $otherUser->id]);
        $staff = User::factory()->create();
        $loan = $this->createOpenLoan($otherBorrower, $staff, 'Another borrower book');

        $this->actingAs($borrowerUser)
            ->get(route('borrowers.show', $otherBorrower))
            ->assertForbidden();

        $this->get(route('portal.loans.index', ['borrower' => $otherBorrower->id]))
            ->assertOk()
            ->assertDontSee('Another borrower book');

        $this->assertSame($otherBorrower->id, $loan->fresh()->borrower_id);
        $this->assertSame($borrower->id, $borrowerUser->borrower->id);
    }

    public function test_staff_cannot_deactivate_borrowers_or_manage_their_logins(): void
    {
        $staff = User::factory()->create();
        $borrower = Borrower::factory()->create();
        $login = User::factory()->borrower()->create();
        $borrower->forceFill(['user_id' => $login->id])->save();

        $this->actingAs($staff)
            ->patch(route('borrowers.active', $borrower), ['active' => false])
            ->assertForbidden();

        $this->post(route('borrowers.login.create', $borrower), [
            'username' => 'forbidden-login',
            'password' => 'TemporaryPassword123',
            'password_confirmation' => 'TemporaryPassword123',
        ])->assertForbidden();

        $this->put(route('borrowers.login.reset', $borrower), [
            'password' => 'AnotherTemporaryPassword456',
            'password_confirmation' => 'AnotherTemporaryPassword456',
        ])->assertForbidden();

        $this->assertTrue($borrower->fresh()->is_active);
        $this->assertDatabaseMissing('users', ['username' => 'forbidden-login']);
        $this->assertFalse($login->fresh()->must_change_password);
    }

    private function createOpenLoan(Borrower $borrower, User $issuer, string $title): BorrowTransaction
    {
        $book = Book::factory()->create(['title' => $title]);
        $copy = BookCopy::factory()->create(['book_id' => $book->id]);
        $copy->forceFill(['status' => CopyStatus::Borrowed])->save();

        return BorrowTransaction::query()->forceCreate([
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
    }

    /**
     * @return array<string, string>
     */
    private function studentData(): array
    {
        return [
            'borrower_no' => 'STU-10001',
            'type' => BorrowerType::Student->value,
            'first_name' => 'Sam',
            'last_name' => 'Learner',
            'grade_level' => 'Grade 4',
            'section' => 'Rizal',
            'contact_info' => 'Guardian contact on file.',
        ];
    }
}
