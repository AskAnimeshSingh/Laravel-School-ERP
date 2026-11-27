<?php

namespace Tests\Feature\Students;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectAdmissionTest extends TestCase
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

    public function test_office_can_directly_admit_student(): void
    {
        $office = User::factory()->role('office')->create();
        $student = $this->admitAs($office);

        $this->assertStringStartsWith('ADM', $student->admission_no);
        $this->assertSame('active', $student->status);
    }

    public function test_principal_can_directly_admit_student(): void
    {
        $principal = User::factory()->role('principal')->create();
        $student = $this->admitAs($principal);

        $this->assertStringStartsWith('ADM', $student->admission_no);
        $this->assertDatabaseHas('students', ['id' => $student->id]);
    }

    public function test_teacher_cannot_access_direct_admission(): void
    {
        $teacher = User::factory()->role('teacher')->create();

        $this->actingAs($teacher)
            ->get(route('students.create'))
            ->assertForbidden();
    }

    private function admitAs(User $user): Student
    {
        $class = SchoolClass::query()->where('code', 'NUR')->firstOrFail();
        $sessionId = AcademicSession::query()->current()->value('id');
        $sectionId = Section::query()
            ->where('school_class_id', $class->id)
            ->where('academic_session_id', $sessionId)
            ->value('id');

        $response = $this->actingAs($user)
            ->post(route('students.store'), [
                'student_name' => 'Direct Student',
                'date_of_birth' => '2019-01-15',
                'gender' => 'male',
                'academic_session_id' => $sessionId,
                'school_class_id' => $class->id,
                'section_id' => $sectionId,
                'guardian_name' => 'Parent Name',
                'guardian_mobile' => '9876501234',
                'guardian_relation' => 'father',
                'emergency_contact_name' => 'Parent Name',
                'emergency_contact_mobile' => '9876501234',
                'emergency_contact_relation' => 'father',
                'address' => 'Test address',
            ]);

        $student = Student::query()->firstOrFail();
        $response->assertRedirect(route('students.show', ['student' => $student, 'tab' => 'fees']));

        return $student;
    }
}
