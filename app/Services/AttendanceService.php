<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\AttendanceCorrection;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeacherAllocation;
use App\Models\User;
use App\Services\Communication\CommunicationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function __construct(
        private SettingsService $settings,
        private AuditLogger $auditLogger,
        private CommunicationService $communication,
    ) {}

    public function editWindowHours(): int
    {
        return (int) ($this->settings->get('academic', 'attendance_edit_window_hours', 6) ?: 6);
    }

    /**
     * @return Collection<int, Section>
     */
    public function markableSections(User $user, int $sessionId): Collection
    {
        if ($user->isManagement() || $user->hasRole('principal') || $user->hasPermission('attendance.mark_all')) {
            return Section::query()
                ->with('schoolClass')
                ->where('academic_session_id', $sessionId)
                ->where('is_active', true)
                ->orderBy('school_class_id')
                ->orderBy('name')
                ->get();
        }

        return TeacherAllocation::query()
            ->with(['section.schoolClass'])
            ->where('user_id', $user->id)
            ->where('academic_session_id', $sessionId)
            ->where('is_active', true)
            ->get()
            ->pluck('section')
            ->filter()
            ->values();
    }

    public function canMarkSection(User $user, Section $section): bool
    {
        if ($user->isManagement() || $user->hasRole('principal') || $user->hasPermission('attendance.mark_all')) {
            return true;
        }

        return TeacherAllocation::query()
            ->where('user_id', $user->id)
            ->where('section_id', $section->id)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * @param  array<int, array{student_id:int, status:string}>  $rows
     * @return Collection<int, StudentAttendance>
     */
    public function submitDaily(Section $section, Carbon $date, array $rows, User $actor, bool $lockNow = false): Collection
    {
        if (! $this->canMarkSection($actor, $section)) {
            throw new \RuntimeException('You cannot mark attendance for this section.');
        }

        if ($date->copy()->startOfDay()->isAfter(now('Asia/Kolkata'))) {
            throw new \RuntimeException('Attendance cannot be marked for a future date.');
        }

        if (AcademicSession::isClosed($section->academic_session_id)) {
            throw new \RuntimeException('That academic session is closed.');
        }

        $sectionStudents = Student::query()->where('section_id', $section->id)->pluck('id')->flip();
        foreach ($rows as $row) {
            if (! $sectionStudents->has((int) $row['student_id'])) {
                throw new \RuntimeException('Every student must belong to the selected section.');
            }
        }

        $windowHours = $this->editWindowHours();

        return DB::transaction(function () use ($section, $date, $rows, $actor, $lockNow, $windowHours): Collection {
            $saved = collect();
            $absentStudents = collect();

            foreach ($rows as $row) {
                $student = Student::query()->findOrFail($row['student_id']);
                $existing = StudentAttendance::query()
                    ->where('student_id', $student->id)
                    ->whereDate('attendance_date', $date->toDateString())
                    ->first();

                if ($existing?->isLocked()) {
                    continue;
                }

                if ($existing && $existing->submitted_at && $existing->submitted_at->diffInHours(now()) >= $windowHours && ! $actor->isManagement() && ! $actor->hasRole('principal')) {
                    continue;
                }

                $payload = [
                    'academic_session_id' => $section->academic_session_id,
                    'school_class_id' => $section->school_class_id,
                    'section_id' => $section->id,
                    'status' => $row['status'],
                    'marked_by' => $actor->id,
                    'submitted_at' => $existing?->submitted_at ?? now(),
                    'locked_at' => $lockNow ? now() : null,
                ];

                $old = $existing?->status;

                if ($existing) {
                    $existing->update($payload);
                    $attendance = $existing->fresh();
                    $this->auditLogger->log('attendance', 'update', $attendance, ['status' => $old], ['status' => $attendance->status]);
                } else {
                    $attendance = StudentAttendance::query()->create([
                        'student_id' => $student->id,
                        'attendance_date' => $date->toDateString(),
                        ...$payload,
                    ]);
                    $this->auditLogger->log('attendance', 'create', $attendance, null, ['status' => $attendance->status]);
                }

                if ($attendance->status === StudentAttendance::ABSENT && ($old ?? null) !== StudentAttendance::ABSENT) {
                    $absentStudents->push($student->load('guardians.user'));
                }

                $saved->push($attendance);
            }

            foreach ($absentStudents as $student) {
                $this->communication->notifyStudentAbsent($student, $date);
            }

            return $saved;
        });
    }

    public function requestCorrection(StudentAttendance $attendance, string $newStatus, string $reason, User $actor): AttendanceCorrection
    {
        $section = $attendance->section;
        if (! $section || ! $this->canMarkSection($actor, $section)) {
            throw new \RuntimeException('You can only request corrections for your own sections.');
        }

        if ($attendance->status === $newStatus) {
            throw new \RuntimeException('The new status is the same as the current one.');
        }

        if (AttendanceCorrection::query()->where('student_attendance_id', $attendance->id)->where('status', AttendanceCorrection::PENDING)->exists()) {
            throw new \RuntimeException('A correction for this entry is already waiting for review.');
        }

        $correction = AttendanceCorrection::query()->create([
            'student_attendance_id' => $attendance->id,
            'old_status' => $attendance->status,
            'new_status' => $newStatus,
            'reason' => $reason,
            'status' => AttendanceCorrection::PENDING,
            'requested_by' => $actor->id,
        ]);

        $this->auditLogger->log('attendance', 'correction.request', $correction);

        return $correction;
    }

    public function reviewCorrection(AttendanceCorrection $correction, bool $approve, User $reviewer, ?string $notes = null): AttendanceCorrection
    {
        if ($correction->status !== AttendanceCorrection::PENDING) {
            throw new \RuntimeException('This correction has already been decided.');
        }

        if ((int) $correction->requested_by === (int) $reviewer->id && ! $reviewer->isManagement()) {
            throw new \RuntimeException('You cannot review your own correction request.');
        }

        return DB::transaction(function () use ($correction, $approve, $reviewer, $notes): AttendanceCorrection {
            $correction->update([
                'status' => $approve ? AttendanceCorrection::APPROVED : AttendanceCorrection::REJECTED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            if ($approve) {
                $attendance = $correction->attendance;
                $old = $attendance->status;
                $attendance->update([
                    'status' => $correction->new_status,
                    'locked_at' => $attendance->locked_at ?? now(),
                ]);
                $this->auditLogger->log('attendance', 'correction.approve', $attendance, ['status' => $old], ['status' => $attendance->status], $correction->reason);
            } else {
                $this->auditLogger->log('attendance', 'correction.reject', $correction);
            }

            return $correction->fresh();
        });
    }

    /**
     * @return array{present:int,absent:int,late:int,leave:int,marked:int,unmarked:int,total:int}
     */
    public function todaySummary(?Carbon $date = null): array
    {
        $date ??= now('Asia/Kolkata');
        $total = Student::query()->active()->count();
        $rows = StudentAttendance::query()->whereDate('attendance_date', $date->toDateString())->get();

        return [
            'present' => $rows->where('status', StudentAttendance::PRESENT)->count(),
            'absent' => $rows->where('status', StudentAttendance::ABSENT)->count(),
            'late' => $rows->where('status', StudentAttendance::LATE)->count(),
            'leave' => $rows->where('status', StudentAttendance::LEAVE)->count(),
            'marked' => $rows->count(),
            'unmarked' => max($total - $rows->count(), 0),
            'total' => $total,
        ];
    }
}
