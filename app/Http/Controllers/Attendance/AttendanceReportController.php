<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\StudentAttendance;
use App\Services\AccessScope;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceReportController extends Controller
{
    public function index(Request $request, AccessScope $scope): View
    {
        $sectionIds = $scope->seesWholeSchool($request->user()) ? null : $scope->sectionIds($request->user());
        $from = $request->input('from', now('Asia/Kolkata')->startOfMonth()->toDateString());
        $to = $request->input('to', now('Asia/Kolkata')->toDateString());

        $rows = StudentAttendance::query()
            ->with(['student', 'schoolClass', 'section', 'marker'])
            ->when($sectionIds !== null, fn ($q) => $q->whereIn('section_id', $sectionIds))
            ->when($request->integer('school_class_id'), fn ($q, $id) => $q->where('school_class_id', $id))
            ->whereDate('attendance_date', '>=', $from)
            ->whereDate('attendance_date', '<=', $to)
            ->latest('attendance_date')
            ->paginate(40)
            ->withQueryString();

        $summary = StudentAttendance::query()
            ->when($sectionIds !== null, fn ($q) => $q->whereIn('section_id', $sectionIds))
            ->whereDate('attendance_date', '>=', $from)
            ->whereDate('attendance_date', '<=', $to)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('attendance.reports', [
            'rows' => $rows,
            'summary' => $summary,
            'classes' => SchoolClass::query()->orderBy('sort_order')->get(),
            'from' => $from,
            'to' => $to,
        ]);
    }
}
