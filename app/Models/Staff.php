<?php

namespace App\Models;

use Database\Factories\StaffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'employee_code',
    'first_name',
    'middle_name',
    'last_name',
    'gender',
    'date_of_birth',
    'phone',
    'email',
    'designation',
    'department',
    'joining_date',
    'employment_type',
    'status',
    'user_id',
    'approval_request_id',
    'created_by',
    'photo_path',
    'address',
    'qualifications',
    'notes',
    'appointed_at',
    'archived_at',
])]
class Staff extends Model
{
    /** @use HasFactory<StaffFactory> */
    use HasFactory;

    protected $table = 'staff';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_VERIFY = 'pending_verify';

    public const STATUS_PENDING_APPROVAL = 'pending_approval';

    public const STATUS_APPOINTED = 'appointed';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_ARCHIVED = 'archived';

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'joining_date' => 'date',
            'appointed_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approvalRequest(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StaffDocument::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(StaffAttendance::class);
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function salaryStructures(): HasMany
    {
        return $this->hasMany(SalaryStructure::class);
    }

    public function activeSalaryStructure(): HasOne
    {
        return $this->hasOne(SalaryStructure::class)->where('status', SalaryStructure::STATUS_ACTIVE);
    }

    public function salaryRevisions(): HasMany
    {
        return $this->hasMany(SalaryRevision::class);
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ])));
    }

    public function isPrincipalRole(): bool
    {
        if ($this->user?->hasRole('principal')) {
            return true;
        }

        return $this->designation !== null
            && stripos($this->designation, 'principal') !== false;
    }

    /**
     * @param  Builder<Staff>  $query
     */
    public function scopeAppointed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPOINTED);
    }
}
