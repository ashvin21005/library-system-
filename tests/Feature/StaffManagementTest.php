<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_activate_deactivate_and_reset_staff_access(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->post(route('admin.staff.store'), [
            'name' => 'Library Assistant',
            'username' => 'library-assistant',
            'email' => 'assistant@example.test',
            'password' => 'TemporaryPassword123',
            'password_confirmation' => 'TemporaryPassword123',
        ])->assertRedirect(route('admin.staff.index'));

        $staff = User::query()->where('username', 'library-assistant')->firstOrFail();
        $this->assertSame(UserRole::Staff, $staff->role);
        $this->assertTrue($staff->must_change_password);
        $this->assertTrue(Hash::check('TemporaryPassword123', $staff->password));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'staff_created',
            'description' => 'Created a staff account.',
        ]);

        $this->put(route('admin.staff.update', $staff), [
            'name' => 'Library Assistant Two',
            'username' => 'library-assistant',
            'email' => 'assistant@example.test',
        ])->assertRedirect(route('admin.staff.index'));

        $this->put(route('admin.staff.password.reset', $staff), [
            'password' => 'ChangedTemporaryPassword456',
            'password_confirmation' => 'ChangedTemporaryPassword456',
        ])->assertRedirect(route('admin.staff.edit', $staff));

        $this->assertTrue($staff->fresh()->must_change_password);
        $this->assertTrue(Hash::check('ChangedTemporaryPassword456', $staff->fresh()->password));

        $this->patch(route('admin.staff.active', $staff), ['active' => '0'])
            ->assertRedirect(route('admin.staff.index'));
        $this->assertFalse($staff->fresh()->is_active);

        $this->patch(route('admin.staff.active', $staff), ['active' => '1'])
            ->assertRedirect(route('admin.staff.index'));
        $this->assertTrue($staff->fresh()->is_active);
    }

    public function test_staff_and_admin_accounts_cannot_be_manipulated_through_staff_management(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('admin.staff.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.staff.edit', $admin))
            ->assertForbidden();

        $this->put(route('admin.staff.update', $admin), [
            'name' => 'Changed Admin',
            'username' => $admin->username,
            'email' => null,
        ])->assertForbidden();

        $this->patch(route('admin.staff.active', $admin), ['active' => '0'])->assertForbidden();
        $this->put(route('admin.staff.password.reset', $admin), [
            'password' => 'ChangedTemporaryPassword456',
            'password_confirmation' => 'ChangedTemporaryPassword456',
        ])->assertForbidden();

        $this->assertSame(UserRole::Admin, $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);
    }
}
