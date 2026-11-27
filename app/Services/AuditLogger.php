<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function log(
        string $module,
        string $action,
        ?Model $auditable = null,
        ?array $old = null,
        ?array $new = null,
        ?string $reason = null,
        ?string $approvalReference = null,
    ): AuditLog {
        $user = Auth::user();

        return AuditLog::query()->create([
            'event_uuid' => (string) Str::uuid(),
            'user_id' => $user?->id,
            'user_role' => $user?->role?->code,
            'action' => $action,
            'module' => $module,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $old,
            'new_values' => $new,
            'reason' => $reason,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'approval_reference' => $approvalReference,
            'created_at' => now(),
        ]);
    }
}
