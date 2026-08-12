<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class CustomAuthController extends Controller
{
    /**
     * Display the custom login view.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $rateLimitKey = 'login_attempt:'.$request->ip();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);

            return back()
                ->withErrors(['email' => "Too many login attempts. Please try again in {$seconds} seconds."])
                ->withInput($request->only('email'));
        }

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            RateLimiter::hit($rateLimitKey, 60);

            return back()
                ->withErrors(['email' => 'Invalid email or password credentials.'])
                ->withInput($request->only('email'));
        }

        if ($user->status !== 'active') {
            RateLimiter::hit($rateLimitKey, 60);

            return back()
                ->withErrors(['email' => 'Your account is disabled. Please contact an administrator.'])
                ->withInput($request->only('email'));
        }

        RateLimiter::clear($rateLimitKey);

        $request->session()->regenerate();
        session([
            'user_id' => $user->id,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        ActivityLogger::log('user_login', 'User', $user->id, ['ip' => $request->ip()], $request);

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Destroy an authenticated session.
     */
    public function logout(Request $request): RedirectResponse
    {
        if (session()->has('user_id')) {
            ActivityLogger::log('user_logout', 'User', session('user_id'), null, $request);
        }

        $request->session()->flush();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been logged out successfully.');
    }
}
