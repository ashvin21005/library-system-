<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SessionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_has_username_only_and_is_not_indexed(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertSee('name="username"', false)
            ->assertSee('noindex, nofollow')
            ->assertDontSee('name="email"', false)
            ->assertDontSee('remember me', false)
            ->assertDontSee('Register')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_valid_staff_login_redirects_to_dashboard(): void
    {
        $user = User::factory()->create([
            'username' => 'library-staff',
            'password' => Hash::make('A-valid-password-123'),
        ]);

        $response = $this->post(route('login.store'), [
            'username' => 'library-staff',
            'password' => 'A-valid-password-123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_borrower_login_redirects_to_own_portal(): void
    {
        $user = User::factory()->borrower()->create([
            'username' => 'student-reader',
            'password' => Hash::make('A-valid-password-123'),
        ]);

        $response = $this->post(route('login.store'), [
            'username' => 'student-reader',
            'password' => 'A-valid-password-123',
        ]);

        $response->assertRedirect(route('portal'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_account_cannot_log_in(): void
    {
        User::factory()->inactive()->create([
            'username' => 'inactive-reader',
            'password' => Hash::make('A-valid-password-123'),
        ]);

        $response = $this->post(route('login.store'), [
            'username' => 'inactive-reader',
            'password' => 'A-valid-password-123',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_failed_login_attempts_are_limited_per_username_and_ip(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))->post(route('login.store'), [
                'username' => 'unknown-reader',
                'password' => 'incorrect-password',
            ])->assertRedirect(route('login'));
        }

        $this->post(route('login.store'), [
            'username' => 'unknown-reader',
            'password' => 'incorrect-password',
        ])->assertTooManyRequests();
    }

    public function test_successful_login_clears_failed_attempts_for_that_username_and_ip(): void
    {
        $user = User::factory()->create([
            'username' => 'recovering-user',
            'password' => Hash::make('A-valid-password-123'),
        ]);

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->from(route('login'))->post(route('login.store'), [
                'username' => 'recovering-user',
                'password' => 'incorrect-password',
            ])->assertRedirect(route('login'));
        }

        $this->post(route('login.store'), [
            'username' => 'recovering-user',
            'password' => 'A-valid-password-123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))->post(route('login.store'), [
                'username' => 'recovering-user',
                'password' => 'incorrect-password',
            ])->assertRedirect(route('login'));
        }

        $this->post(route('login.store'), [
            'username' => 'recovering-user',
            'password' => 'incorrect-password',
        ])->assertTooManyRequests();
    }

    public function test_first_login_requires_password_change_and_persists_new_password(): void
    {
        $user = User::factory()->admin()->mustChangePassword()->create([
            'username' => 'new-admin',
            'password' => Hash::make('Temporary-password'),
        ]);

        $this->post(route('login.store'), [
            'username' => 'new-admin',
            'password' => 'Temporary-password',
        ])->assertRedirect(route('password.change.edit'));

        $this->get(route('dashboard'))->assertRedirect(route('password.change.edit'));

        $this->put(route('password.change.update'), [
            'password' => 'A-new-secure-password-123',
            'password_confirmation' => 'A-new-secure-password-123',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'must_change_password' => false,
        ]);
        $this->assertTrue(Hash::check('A-new-secure-password-123', $user->fresh()->password));
    }

    public function test_password_change_requires_confirmation_and_twelve_characters(): void
    {
        $user = User::factory()->admin()->mustChangePassword()->create();

        $this->actingAs($user)
            ->put(route('password.change.update'), [
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_logout_invalidates_authentication(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
