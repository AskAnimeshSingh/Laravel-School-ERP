<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'module',
    'source_name',
    'file_path',
    'status',
    'is_dry_run',
    'total_rows',
    'valid_rows',
    'invalid_rows',
    'committed_rows',
    'summary',
    'uploaded_by',
    'committed_at',
])]
class ImportBatch extends Model
{
    public const STATUS_UPLOADED = 'uploaded';

    public const STATUS_DRY_RUN = 'dry_run';

    public const STATUS_COMMITTED = 'committed';

    public const STATUS_FAILED = 'failed';

    protected function casts(): array
    {
        return [
            'is_dry_run' => 'boolean',
            'total_rows' => 'integer',
            'valid_rows' => 'integer',
            'invalid_rows' => 'integer',
            'committed_rows' => 'integer',
            'summary' => 'array',
            'committed_at' => 'datetime',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(ImportRow::class);
    }
}
