<?php

namespace App\Http\Controllers\Health;

use App\Http\Controllers\Controller;
use App\Models\BugReport;
use App\Models\MessageDispatch;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HealthMonitorController extends Controller
{
    public function index(Request $request, SettingsService $settings): View
    {
        $dbOk = false;

        try {
            DB::connection()->getPdo();
            $dbOk = true;
        } catch (\Throwable) {
            $dbOk = false;
        }

        $cacheOk = false;

        try {
            Cache::put('health:ping', true, 10);
            $cacheOk = Cache::get('health:ping') === true;
        } catch (\Throwable) {
            $cacheOk = false;
        }

        $queueCount = null;

        if (Schema::hasTable('jobs')) {
            $queueCount = (int) DB::table('jobs')->count();
        }

        $diskFree = @disk_free_space(base_path());
        $whatsappStatus = (string) $settings->get('whatsapp', 'status', 'NOT LINKED');

        $failedDispatches = MessageDispatch::query()
            ->where('status', MessageDispatch::STATUS_FAILED)
            ->where('failed_at', '>=', now()->subDays(7))
            ->count();

        $bugReports = BugReport::query()
            ->with('reporter:id,name')
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        return view('health.index', [
            'dbOk' => $dbOk,
            'cacheOk' => $cacheOk,
            'queueCount' => $queueCount,
            'diskFree' => $diskFree,
            'whatsappStatus' => $whatsappStatus,
            'failedDispatches' => $failedDispatches,
            'bugReports' => $bugReports,
            'canViewHealth' => $request->user()->hasPermission('health.view'),
        ]);
    }
}
