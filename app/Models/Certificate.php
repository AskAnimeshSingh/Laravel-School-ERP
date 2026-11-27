<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'type',
    'certificate_no',
    'student_id',
    'academic_session_id',
    'status',
    'issued_on',
    'purpose',
    'payload',
    'file_path',
    'verify_token',
    'issued_by',
    'cancelled_at',
    'cancel_reason',
])]
class Certificate extends Model
{
    public const TYPE_TC = 'tc';

    public const TYPE_BONAFIDE = 'bonafide';

    public const TYPE_ID_CARD = 'id_card';

    public const TYPE_ADMISSION_LETTER = 'admission_letter';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_CANCELLED = 'cancelled';

    protected function casts(): array
    {
        return [
            'issued_on' => 'date',
            'cancelled_at' => 'datetime',
            'payload' => 'array',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_TC => 'Transfer Certificate',
            self::TYPE_BONAFIDE => 'Bonafide Certificate',
            self::TYPE_ID_CARD => 'ID Card',
            self::TYPE_ADMISSION_LETTER => 'Admission Letter',
        ];
    }
}
