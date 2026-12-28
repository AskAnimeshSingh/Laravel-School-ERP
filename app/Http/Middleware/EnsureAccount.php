<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every signed-in request: ends the session of a deactivated or locked account,
 * forces a new password where one is due, and keeps parents and students inside their portal.
 */
class EnsureAccount
{
    private const ALWAYS_ALLOWED = ['logout', 'password.*', 'files.show', 'locale.switch'];

    private const PORTAL_ALLOWED = ['portal.*', 'notifications.*', 'dashboard', 'locale.switch', 'session.switch', 'communication.complaints.*', 'communication.notices.index'];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if (! $user->isActive() || $user->locked_at) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => __('This account is inactive. Contact the school office.')]);
        }

        app()->setLocale($user->locale === 'hi' ? 'hi' : 'en');

        if ($request->routeIs(...self::ALWAYS_ALLOWED)) {
            return $next($request);
        }

        if ($user->must_change_password) {
            return redirect()->route('password.edit');
        }

        if ($user->hasRole('parent', 'student')) {
            abort_unless($request->routeIs(...self::PORTAL_ALLOWED), 403, 'This page is for school staff.');
        }

        return $next($request);
    }
}
