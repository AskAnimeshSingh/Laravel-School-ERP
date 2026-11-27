<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Services\Reports\AnalyticsService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function show(Request $request, AnalyticsService $analytics): View
    {
        $sessionId = (int) ($request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id'));

        $trend = $analytics->collectionTrend(14);
        $maxTrend = max($trend->max() ?: 1, 1.0);
        $attendance = $analytics->attendancePercentage($sessionId, 30);
        $aging = $analytics->duesAging($sessionId);
        $agingMax = max(array_values($aging) ?: [1], 1.0);

        return view('reports.analytics', [
            'sessionId' => $sessionId,
            'trend' => $trend,
            'maxTrend' => $maxTrend,
            'attendance' => $attendance,
            'aging' => $aging,
            'agingMax' => $agingMax,
            'money' => Money::class,
        ]);
    }
}
