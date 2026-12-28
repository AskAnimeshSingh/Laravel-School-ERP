<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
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
            'user_id' => $user?->id ?? ($auditable instanceof User ? $auditable->id : null),
            'user_role' => $user?->role?->code,
            'action' => $action,
            'module' => $module,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $old,
            'new_values' => $new,
            'reason' => $reason === null ? null : Str::limit($reason, 250, ''),
            'ip_address' => request()?->ip(),
            'user_agent' => Str::limit((string) request()?->userAgent(), 250, ''),
            'approval_reference' => $approvalReference,
            'created_at' => now(),
        ]);
    }
}
