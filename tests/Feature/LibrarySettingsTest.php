<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibrarySettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_settings_used_by_public_pages_and_circulation(): void
    {
        $admin = User::factory()->admin()->create();
        $values = $this->validSettings();
        $values['school_address'] = '12 Reading Lane';
        $values['max_books_student'] = '3';
        $values['fine_per_overdue_day'] = '0.25';
        $values['block_overdue_loans'] = '0';

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $values)
            ->assertRedirect(route('admin.settings.edit'));

        $this->assertDatabaseHas('settings', ['key' => 'max_books_student', 'value' => '3']);
        $this->assertDatabaseHas('settings', ['key' => 'fine_per_overdue_day', 'value' => '0.25']);
        $this->assertDatabaseHas('settings', ['key' => 'block_overdue_loans', 'value' => '0']);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'settings_updated',
            'description' => 'Updated library settings.',
        ]);
        $this->get(route('about'))->assertOk()->assertSee('12 Reading Lane');
        $this->get(route('rules'))->assertOk()->assertSee('3 books');
    }

    public function test_settings_reject_invalid_values_and_staff_cannot_manage_settings(): void
    {
        $admin = User::factory()->admin()->create();
        $values = $this->validSettings();
        $values['fine_per_overdue_day'] = '1000000';

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.update'), $values)
            ->assertSessionHasErrors('fine_per_overdue_day');

        $staff = User::factory()->create();
        $this->actingAs($staff)->get(route('admin.settings.edit'))->assertForbidden();
        $this->put(route('admin.settings.update'), $this->validSettings())->assertForbidden();
        $this->assertSame(0, Setting::query()->count());
    }

    /**
     * @return array<string, string>
     */
    private function validSettings(): array
    {
        return [
            'school_address' => '[School Address]',
            'librarian_name' => '[Librarian Name]',
            'school_email' => '[School Email]',
            'school_phone' => '[School Phone]',
            'library_hours' => '[Library Hours]',
            'max_books_student' => '2',
            'max_books_teacher' => '5',
            'loan_days_student' => '7',
            'loan_days_teacher' => '14',
            'max_renewals' => '1',
            'block_overdue_loans' => '1',
            'fine_per_overdue_day' => '0.00',
        ];
    }
}
