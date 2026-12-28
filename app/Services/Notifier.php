<?php

namespace App\Services;

use App\Models\Guardian;
use App\Models\User;
use App\Notifications\DispatchInAppNotification;
use Illuminate\Support\Facades\Notification;

/**
 * In-app notices for the events the school cares about. Messages stay short and leave
 * out amounts and marks, so nothing sensitive shows in a preview.
 */
class Notifier
{
    /**
     * @param  iterable<int>  $studentIds
     */
    public function guardiansOf(iterable $studentIds, string $title, string $message, string $event): void
    {
        $userIds = Guardian::query()
            ->whereNotNull('user_id')
            ->whereHas('students', fn ($q) => $q->whereIn('students.id', collect($studentIds)->all()))
            ->pluck('user_id')
            ->unique();

        $this->users(User::query()->whereIn('id', $userIds)->where('is_active', true)->get(), $title, $message, $event);
    }

    /**
     * @param  iterable<User>|User|null  $users
     */
    public function users(iterable|User|null $users, string $title, string $message, string $event): void
    {
        $users = $users instanceof User ? [$users] : ($users ?? []);
        Notification::send($users, new DispatchInAppNotification($title, $message, $event));
    }
}
