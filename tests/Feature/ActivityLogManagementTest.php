<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_view_the_activity_log(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create();
        ActivityLog::query()->create([
            'user_id' => $staff->id,
            'action' => 'loan_returned',
            'subject_type' => 'App\\Models\\BorrowTransaction',
            'subject_id' => 42,
            'description' => 'Returned copy ACC-123456.',
        ]);

        $this->actingAs($staff)
            ->get(route('admin.activity-log.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.activity-log.index'))
            ->assertOk()
            ->assertSee('Returned copy ACC-123456.');
    }
}
