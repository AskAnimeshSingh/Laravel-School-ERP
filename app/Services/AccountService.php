<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Account actions shared by user management, staff onboarding and parent logins. */
class AccountService
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * Sets a one-off password the person must change at first sign-in, and returns it
     * so it can be handed over once. It is never stored or logged in readable form.
     */
    public function issueTemporaryPassword(User $user): string
    {
        $password = Str::password(10, symbols: false);

        $user->forceFill([
            'password' => $password,
            'must_change_password' => true,
            'locked_at' => null,
            'failed_logins' => 0,
        ])->save();

        $this->endSessions($user);
        $this->auditLogger->log('users', 'password.reset', $user);

        return $password;
    }

    /** Signs the user out everywhere, including "remember me" cookies. */
    public function endSessions(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
