<?php

namespace App\Services\Staff;

use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Carbon;
use RuntimeException;

class StaffAttendanceService
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function markDaily(Staff $staff, string $date, string $status, User $actor, ?string $remarks = null): StaffAttendance
    {
        if (! $actor->hasPermission('staff.attendance.mark') && ! $actor->isManagement()) {
            throw new RuntimeException('You cannot mark staff attendance.');
        }

        if ($staff->status !== Staff::STATUS_APPOINTED) {
            throw new RuntimeException('Attendance can only be marked for appointed staff.');
        }

        $allowed = [
            StaffAttendance::STATUS_PRESENT,
            StaffAttendance::STATUS_ABSENT,
            StaffAttendance::STATUS_LATE,
            StaffAttendance::STATUS_LEAVE,
            StaffAttendance::STATUS_HALF_DAY,
        ];

        if (! in_array($status, $allowed, true)) {
            throw new RuntimeException('Invalid attendance status.');
        }

        $attendance = StaffAttendance::query()->updateOrCreate(
            ['staff_id' => $staff->id, 'attendance_date' => $date],
            ['status' => $status, 'marked_by' => $actor->id, 'remarks' => $remarks],
        );

        $this->auditLogger->log('staff', 'attendance.mark', $attendance, null, [
            'staff_id' => $staff->id,
            'date' => $date,
            'status' => $status,
        ], null, $staff->employee_code);

        return $attendance;
    }

    /**
     * @return array{present: int, absent: int, late: int, leave: int, half_day: int, unmarked: int, total_appointed: int}
     */
    public function todaySummary(?Carbon $date = null): array
    {
        $date = ($date ?? now('Asia/Kolkata'))->toDateString();
        $totalAppointed = Staff::query()->appointed()->count();

        $counts = StaffAttendance::query()
            ->whereDate('attendance_date', $date)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $marked = (int) $counts->sum();

        return [
            'present' => (int) ($counts[StaffAttendance::STATUS_PRESENT] ?? 0),
            'absent' => (int) ($counts[StaffAttendance::STATUS_ABSENT] ?? 0),
            'late' => (int) ($counts[StaffAttendance::STATUS_LATE] ?? 0),
            'leave' => (int) ($counts[StaffAttendance::STATUS_LEAVE] ?? 0),
            'half_day' => (int) ($counts[StaffAttendance::STATUS_HALF_DAY] ?? 0),
            'unmarked' => max(0, $totalAppointed - $marked),
            'total_appointed' => $totalAppointed,
        ];
    }
}
