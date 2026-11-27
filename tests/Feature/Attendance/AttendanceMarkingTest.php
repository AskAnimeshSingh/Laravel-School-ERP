<?php

namespace Tests\Feature\Attendance;

use App\Models\AcademicSession;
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

class AttendanceMarkingTest extends TestCase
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

    public function test_teacher_can_mark_only_assigned_section(): void
    {
        $sessionId = AcademicSession::query()->current()->value('id');
        $section = Section::query()->where('academic_session_id', $sessionId)->firstOrFail();
        $other = Section::query()->where('academic_session_id', $sessionId)->where('id', '!=', $section->id)->firstOrFail();

        $teacher = User::factory()->role('teacher')->create();
        TeacherAllocation::query()->create([
            'user_id' => $teacher->id,
            'academic_session_id' => $sessionId,
            'school_class_id' => $section->school_class_id,
            'section_id' => $section->id,
            'is_class_teacher' => true,
            'is_active' => true,
        ]);

        $student = Student::factory()->create([
            'academic_session_id' => $sessionId,
            'school_class_id' => $section->school_class_id,
            'section_id' => $section->id,
        ]);

        $this->actingAs($teacher)
            ->get(route('attendance.mark', ['section_id' => $other->id, 'date' => now()->toDateString()]))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->post(route('attendance.store'), [
                'section_id' => $section->id,
                'date' => now()->toDateString(),
                'rows' => [
                    ['student_id' => $student->id, 'status' => 'present'],
                ],
            ])
            ->assertRedirect(route('attendance.index'));

        $this->assertDatabaseHas('student_attendances', [
            'student_id' => $student->id,
            'status' => StudentAttendance::PRESENT,
        ]);
    }

    public function test_principal_can_open_attendance_hub(): void
    {
        $principal = User::factory()->role('principal')->create();

        $this->actingAs($principal)
            ->get(route('attendance.index'))
            ->assertOk()
            ->assertSee('Attendance Hub');
    }
}
