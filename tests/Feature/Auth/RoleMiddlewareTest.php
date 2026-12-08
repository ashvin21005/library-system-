<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_dashboard_request_redirects_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_borrower_cannot_open_staff_dashboard(): void
    {
        $borrower = User::factory()->borrower()->create();

        $this->actingAs($borrower)->get(route('dashboard'))->assertForbidden();
    }

    public function test_staff_cannot_open_borrower_portal(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)->get(route('portal'))->assertForbidden();
    }

    public function test_active_borrower_can_open_own_portal(): void
    {
        $borrower = User::factory()->borrower()->create();

        $this->actingAs($borrower)
            ->get(route('portal'))
            ->assertOk()
            ->assertSee('My library portal')
            ->assertSee('noindex, nofollow');
    }

    public function test_deactivated_user_is_logged_out_on_next_protected_request(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
