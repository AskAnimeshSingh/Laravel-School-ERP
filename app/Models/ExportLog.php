<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'module',
    'report_key',
    'format',
    'row_count',
    'file_path',
    'user_id',
    'filters',
])]
class ExportLog extends Model
{
    protected function casts(): array
    {
        return [
            'row_count' => 'integer',
            'filters' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
