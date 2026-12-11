<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class EnsureUserIsActive
{
    public const INACTIVE_MESSAGE = 'Akun Anda dinonaktifkan. Silakan hubungi administrator.';

    /**
     * Handle an incoming request.
     *
     * @return Response|RedirectResponse|Closure
     */
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()) {
            return $next($request);
        }

        if (! $request->user()->is_active) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors([
                    'email' => self::INACTIVE_MESSAGE,
                ]);
        }

        return $next($request);
    }
}
