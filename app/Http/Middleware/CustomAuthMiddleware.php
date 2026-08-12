<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $userId = session('user_id');
        $sessionIp = session('ip');
        $sessionUserAgent = session('user_agent');

        if (! $userId) {
            return redirect()->route('login')->withErrors(['email' => 'Please log in to access this area.']);
        }

        $user = User::find($userId);

        if (! $user || $user->status !== 'active') {
            $request->session()->flush();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Session expired or account deactivated.']);
        }

        // Validate session fingerprint (IP & User-Agent match)
        if ($sessionIp !== $request->ip() || $sessionUserAgent !== $request->userAgent()) {
            ActivityLogger::log(
                'session_hijack_suspected',
                'User',
                $user->id,
                [
                    'expected_ip' => $sessionIp,
                    'actual_ip' => $request->ip(),
                    'expected_user_agent' => $sessionUserAgent,
                    'actual_user_agent' => $request->userAgent(),
                ],
                $request
            );

            $request->session()->flush();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Session security validation failed. Please log in again.']);
        }

        // Share current user with views and request
        view()->share('authUser', $user);
        $request->merge(['auth_user' => $user]);

        return $next($request);
    }
}
