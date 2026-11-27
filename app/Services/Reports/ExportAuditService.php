<?php

namespace App\Services\Reports;

use App\Models\ExportLog;
use App\Models\User;

class ExportAuditService
{
    /**
     * @param  array<string, mixed>|null  $filters
     */
    public function log(
        string $module,
        string $reportKey,
        string $format,
        int $rowCount,
        User $user,
        ?array $filters = null,
        ?string $path = null,
    ): ExportLog {
        return ExportLog::query()->create([
            'module' => $module,
            'report_key' => $reportKey,
            'format' => $format,
            'row_count' => $rowCount,
            'user_id' => $user->id,
            'filters' => $filters,
            'file_path' => $path,
        ]);
    }
}
