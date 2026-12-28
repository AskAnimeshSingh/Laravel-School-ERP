<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_FAILURES = 8;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $account = User::query()->where('email', $credentials['email'])->first();

        if ($account?->locked_at) {
            throw ValidationException::withMessages([
                'email' => __('This account is locked. Contact the school office.'),
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            if ($account) {
                $failures = $account->failed_logins + 1;
                $account->forceFill([
                    'failed_logins' => $failures,
                    'locked_at' => $failures >= self::MAX_FAILURES ? now() : null,
                ])->save();
                $auditLogger->log('auth', $failures >= self::MAX_FAILURES ? 'login.locked' : 'login.failed', $account);
            }

            throw ValidationException::withMessages([
                'email' => __('These credentials do not match our records.'),
            ]);
        }

        $request->session()->regenerate();

        $user = $request->user();

        if (! $user->isActive()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => __('This account is inactive. Contact the school office.'),
            ]);
        }

        $user->forceFill(['last_login_at' => now(), 'failed_logins' => 0])->save();

        $auditLogger->log('auth', 'login', $user);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $auditLogger->log('auth', 'logout', $request->user());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
