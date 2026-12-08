<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user !== null) {
            if ($user->must_change_password) {
                return redirect()->route('password.change.edit');
            }

            return $this->destination($user->role);
        }

        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $authenticatedUser = Auth::user();

        if ($authenticatedUser !== null) {
            return $authenticatedUser->must_change_password
                ? redirect()->route('password.change.edit')
                : $this->destination($authenticatedUser->role);
        }

        $username = $request->string('username')->toString();
        $key = $this->rateLimitKey($username, $request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            abort(429, 'Too many login attempts. Please try again in '.RateLimiter::availableIn($key).' seconds.');
        }

        if (! Auth::attempt([
            'username' => $username,
            'password' => $request->string('password')->toString(),
            'is_active' => true,
        ])) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'username' => 'The username or password is incorrect.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $user = Auth::user();

        if ($user->must_change_password) {
            return redirect()->route('password.change.edit');
        }

        return $this->destination($user->role);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function rateLimitKey(string $username, ?string $ipAddress): string
    {
        return 'login:'.hash('sha256', Str::transliterate(Str::lower($username).'|'.($ipAddress ?? '')));
    }

    private function destination(UserRole $role): RedirectResponse
    {
        return redirect()->route(
            $role === UserRole::Borrower ? 'portal' : 'dashboard',
        );
    }
}
