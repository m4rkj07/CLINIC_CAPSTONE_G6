<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticatedWithRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            return redirect()->route(match ($user->role) {
                'admin', 'super_admin', 'doctor', 'nurse' => 'admin.dashboard',
                'user', 'student' => 'user.dashboard',
                default => 'dashboard',
            });
        }
        return $next($request);
    }
}
