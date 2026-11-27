<?php

namespace App\Services\Communication;

use App\Models\AlertRule;
use Illuminate\Support\Collection;

class AlertRuleService
{
    /**
     * @return Collection<int, AlertRule>
     */
    public function listActive(): Collection
    {
        return AlertRule::query()->orderBy('name')->get();
    }

    public function ensureDefaults(): void
    {
        $defaults = [
            [
                'key' => 'attendance.unmarked',
                'name' => 'Unmarked attendance',
                'event_key' => 'attendance.unmarked',
                'severity' => 'warning',
                'threshold' => ['hours' => 2],
                'notify_roles' => ['principal', 'office'],
                'channels' => ['in_app'],
            ],
            [
                'key' => 'fees.dues_overdue',
                'name' => 'Fee dues overdue',
                'event_key' => 'fees.dues_overdue',
                'severity' => 'warning',
                'threshold' => ['days' => 7],
                'notify_roles' => ['accountant', 'principal'],
                'channels' => ['in_app', 'sms'],
            ],
            [
                'key' => 'whatsapp.disconnected',
                'name' => 'WhatsApp bridge disconnected',
                'event_key' => 'whatsapp.disconnected',
                'severity' => 'critical',
                'threshold' => null,
                'notify_roles' => ['it'],
                'channels' => ['in_app'],
            ],
        ];

        foreach ($defaults as $rule) {
            AlertRule::query()->updateOrCreate(
                ['key' => $rule['key']],
                $rule + ['is_active' => true],
            );
        }
    }

    public function toggle(AlertRule $rule): AlertRule
    {
        $rule->update(['is_active' => ! $rule->is_active]);

        return $rule->fresh();
    }
}
