<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Parent accounts created automatically at admission all shared the password "password".
        // The office now issues a temporary one from the student's Guardians tab.
        DB::table('users')
            ->where('email', 'like', 'parent.%@school.test')
            ->orderBy('id')
            ->get(['id', 'password'])
            ->filter(fn ($user): bool => Hash::check('password', $user->password))
            ->each(fn ($user) => DB::table('users')->where('id', $user->id)->update([
                'password' => Hash::make(Str::random(40)),
                'must_change_password' => true,
                'remember_token' => null,
            ]));
    }

    public function down(): void
    {
        // The shared password is deliberately not restored.
    }
};
