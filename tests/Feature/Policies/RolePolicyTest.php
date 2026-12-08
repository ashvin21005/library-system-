<?php

namespace Tests\Feature\Policies;

use App\Enums\CopyStatus;
use App\Enums\LoanStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrower;
use App\Models\BorrowTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RolePolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_and_circulation_policy_permissions_match_each_role(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        $borrowerUser = User::factory()->borrower()->create();
        $borrower = new Borrower(['user_id' => $borrowerUser->id]);
        $loan = new BorrowTransaction;
        $loan->setRelation('borrower', $borrower);

        $this->assertTrue(Gate::forUser($admin)->allows('create', Book::class));
        $this->assertFalse(Gate::forUser($staff)->allows('create', Book::class));
        $this->assertTrue(Gate::forUser($staff)->allows('viewAny', Book::class));
        $this->assertFalse(Gate::forUser($borrowerUser)->allows('viewAny', Book::class));
        $this->assertTrue(Gate::forUser($staff)->allows('create', BorrowTransaction::class));
        $this->assertFalse(Gate::forUser($borrowerUser)->allows('create', BorrowTransaction::class));
        $this->assertTrue(Gate::forUser($admin)->allows('markLost', $loan));
        $this->assertFalse(Gate::forUser($staff)->allows('markLost', $loan));
        $this->assertTrue(Gate::forUser($borrowerUser)->allows('view', $borrower));
        $this->assertFalse(Gate::forUser($staff)->allows('deactivate', $borrower));
        $this->assertTrue(Gate::forUser($admin)->allows('deactivate', $borrower));
    }

    public function test_borrower_can_view_only_their_own_loan(): void
    {
        $borrowerUser = User::factory()->borrower()->create();
        $otherBorrowerUser = User::factory()->borrower()->create();
        $ownBorrower = new Borrower(['user_id' => $borrowerUser->id]);
        $otherBorrower = new Borrower(['user_id' => $otherBorrowerUser->id]);
        $ownLoan = new BorrowTransaction;
        $ownLoan->setRelation('borrower', $ownBorrower);
        $otherLoan = new BorrowTransaction;
        $otherLoan->setRelation('borrower', $otherBorrower);

        $this->assertTrue(Gate::forUser($borrowerUser)->allows('view', $ownLoan));
        $this->assertFalse(Gate::forUser($borrowerUser)->allows('view', $otherLoan));
    }

    public function test_last_active_admin_cannot_be_deactivated_or_demoted(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertFalse(Gate::forUser($admin)->allows('deactivate', $admin));
        $this->assertFalse(Gate::forUser($admin)->allows('demote', $admin));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $admin));

        $secondAdmin = User::factory()->admin()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('deactivate', $secondAdmin));
        $this->assertTrue(Gate::forUser($admin)->allows('demote', $secondAdmin));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $secondAdmin));
    }

    public function test_sensitive_account_and_circulation_fields_are_not_mass_assignable(): void
    {
        $user = User::factory()->create();
        $copy = new BookCopy;
        $transaction = new BorrowTransaction;

        $user->fill([
            'role' => UserRole::Admin,
            'is_active' => false,
            'must_change_password' => true,
        ]);
        $copy->fill(['status' => CopyStatus::Borrowed]);
        $transaction->fill([
            'open_copy_id' => 42,
            'status' => LoanStatus::Lost,
            'fine_amount' => 500,
        ]);

        $freshUser = $user->fresh();

        $this->assertSame(UserRole::Staff, $freshUser->role);
        $this->assertTrue($freshUser->is_active);
        $this->assertFalse($freshUser->must_change_password);
        $this->assertNull($copy->status);
        $this->assertNull($transaction->status);
        $this->assertNull($transaction->fine_amount);
        $this->assertNull($transaction->open_copy_id);
    }
}
