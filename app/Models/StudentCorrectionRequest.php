<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_id',
    'field_key',
    'old_value',
    'new_value',
    'reason',
    'document_path',
    'status',
    'requires_management',
    'requested_by',
    'verified_by',
    'approved_by',
    'approval_request_id',
    'applied_at',
])]
class StudentCorrectionRequest extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_APPLIED = 'applied';

    protected function casts(): array
    {
        return [
            'requires_management' => 'boolean',
            'applied_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
