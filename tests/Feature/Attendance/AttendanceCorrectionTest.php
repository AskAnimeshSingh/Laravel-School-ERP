<?php

namespace Tests\Feature\Attendance;

use App\Models\AcademicSession;
use App\Models\AttendanceCorrection;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TeacherAllocation;
use App\Models\User;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceCorrectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolesAndPermissionsSeeder::class,
            SettingsSeeder::class,
            AcademicStructureSeeder::class,
        ]);
    }

    public function test_principal_can_approve_correction_without_deleting_history(): void
    {
        $sessionId = AcademicSession::query()->current()->value('id');
        $section = Section::query()->where('academic_session_id', $sessionId)->firstOrFail();
        $teacher = User::factory()->role('teacher')->create();
        $principal = User::factory()->role('principal')->create();
        $student = Student::factory()->create([
            'section_id' => $section->id,
            'school_class_id' => $section->school_class_id,
            'academic_session_id' => $sessionId,
        ]);

        $attendance = StudentAttendance::query()->create([
            'student_id' => $student->id,
            'academic_session_id' => $sessionId,
            'school_class_id' => $section->school_class_id,
            'section_id' => $section->id,
            'attendance_date' => now()->toDateString(),
            'status' => StudentAttendance::ABSENT,
            'marked_by' => $teacher->id,
            'submitted_at' => now(),
            'locked_at' => now(),
        ]);

        TeacherAllocation::query()->create([
            'user_id' => $teacher->id,
            'academic_session_id' => $sessionId,
            'school_class_id' => $section->school_class_id,
            'section_id' => $section->id,
        ]);

        $this->actingAs($teacher)
            ->post(route('attendance.corrections.store', $attendance), [
                'new_status' => StudentAttendance::PRESENT,
                'reason' => 'Marked absent by mistake',
            ])
            ->assertRedirect();

        $correction = AttendanceCorrection::query()->firstOrFail();

        $this->actingAs($principal)
            ->post(route('attendance.corrections.approve', $correction))
            ->assertRedirect();

        $this->assertSame(StudentAttendance::PRESENT, $attendance->fresh()->status);
        $this->assertNotNull($attendance->fresh()->id);
        $this->assertSame(AttendanceCorrection::APPROVED, $correction->fresh()->status);
    }
}
