<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $userId = session('user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user || (! empty($roles) && ! in_array($user->role, $roles, true))) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized access for your role.'], 403);
            }

            return redirect()->route('dashboard')->withErrors(['error' => 'You do not have permission to access that resource.']);
        }

        return $next($request);
    }
}
