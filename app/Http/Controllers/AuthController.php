<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const LOGIN_FAILED_MAX_ATTEMPTS = 5;

    private const LOGIN_FAILED_DECAY_SECONDS = 300;

    private const RESET_TOKEN_MAX_ATTEMPTS = 5;

    private const RESET_TOKEN_DECAY_SECONDS = 900;

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $failedLimitKey = $this->loginFailedKey($request, $credentials['email']);

        $this->ensureNotRateLimited($failedLimitKey, self::LOGIN_FAILED_MAX_ATTEMPTS);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($failedLimitKey, self::LOGIN_FAILED_DECAY_SECONDS);

            return back()->withErrors([
                'email' => 'Invalid email or password.',
            ])->onlyInput('email');
        }

        $user = Auth::user();
        if (! $user->is_active) {
            RateLimiter::hit($failedLimitKey, self::LOGIN_FAILED_DECAY_SECONDS);
            Auth::logout();

            return back()->withErrors([
                'email' => 'Your account is inactive. Please contact an administrator.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($failedLimitKey);

        $request->session()->regenerate();
        ActivityLogger::log('auth.login', "User {$user->email} logged in.", $user);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user) {
            ActivityLogger::log('auth.logout', "User {$user->email} logged out.", $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been signed out.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink($request->only('email'));

        // Uniform response prevents account enumeration for existing and unknown emails.
        return back()->with('status', __('passwords.sent'));
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $invalidTokenLimitKey = $this->resetTokenInvalidKey($request, $validated['email']);

        $this->ensureNotRateLimited($invalidTokenLimitKey, self::RESET_TOKEN_MAX_ATTEMPTS);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();
                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            RateLimiter::clear($invalidTokenLimitKey);

            return redirect()->route('login')->with('success', __($status));
        }

        RateLimiter::hit($invalidTokenLimitKey, self::RESET_TOKEN_DECAY_SECONDS);

        return back()->withInput($request->only('email'))->withErrors(['email' => __('passwords.token')]);
    }

    private function ensureNotRateLimited(string $key, int $maxAttempts): void
    {
        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            abort(429, 'Too Many Attempts.', [
                'Retry-After' => (string) max(1, RateLimiter::availableIn($key)),
                'X-RateLimit-Limit' => (string) $maxAttempts,
                'X-RateLimit-Remaining' => '0',
            ]);
        }
    }

    private function loginFailedKey(Request $request, string $email): string
    {
        return 'login-failed:'.hash('sha256', $this->normalizeEmail($email).'|'.(string) $request->ip());
    }

    private function resetTokenInvalidKey(Request $request, string $email): string
    {
        return 'reset-password-invalid:'.hash('sha256', $this->normalizeEmail($email).'|'.(string) $request->ip());
    }

    private function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }
}
