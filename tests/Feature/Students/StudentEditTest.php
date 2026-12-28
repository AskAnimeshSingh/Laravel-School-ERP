<?php

namespace Tests\Feature\Students;

use App\Models\Section;
use App\Models\Student;
use App\Models\StudentCorrectionRequest;
use App\Models\TeacherAllocation;
use App\Models\User;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentEditTest extends TestCase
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

    public function test_office_can_update_permitted_fields_but_not_identity_name(): void
    {
        $office = User::factory()->role('office')->create();
        $student = Student::factory()->create([
            'first_name' => 'Before',
            'middle_name' => 'Old',
            'blood_group' => 'A+',
        ]);

        $this->actingAs($office)
            ->put(route('students.update', $student), [
                'middle_name' => 'New',
                'blood_group' => 'B+',
                'school_class_id' => $student->school_class_id,
                'academic_session_id' => $student->academic_session_id,
                'guardian_name' => 'Guardian',
                'guardian_mobile' => '9876543210',
            ])
            ->assertRedirect(route('students.show', $student));

        $student = $student->fresh();
        $this->assertSame('Before', $student->first_name);
        $this->assertSame('New', $student->middle_name);
        $this->assertSame('B+', $student->blood_group);
    }

    public function test_sensitive_correction_applies_after_approval(): void
    {
        $principal = User::factory()->role('principal')->create();
        $student = Student::factory()->create(['date_of_birth' => '2018-01-01']);

        $this->actingAs($principal)
            ->post(route('students.corrections.store', $student), [
                'field_key' => 'date_of_birth',
                'new_value' => '2018-05-15',
                'reason' => 'Birth certificate correction',
            ])
            ->assertRedirect();

        $correction = StudentCorrectionRequest::query()->firstOrFail();

        // Date of birth needs management: the principal cannot approve it, least of all their own request.
        $this->actingAs($principal)
            ->post(route('students.corrections.approve', [$student, $correction]))
            ->assertForbidden();

        $this->actingAs(User::factory()->role('management_1')->create())
            ->post(route('students.corrections.approve', [$student, $correction]))
            ->assertRedirect();

        $this->assertSame('2018-05-15', optional($student->fresh()->date_of_birth)->format('Y-m-d'));
        $this->assertSame(StudentCorrectionRequest::STATUS_APPLIED, $correction->fresh()->status);
    }

    public function test_teacher_cannot_edit_student_profile(): void
    {
        $teacher = User::factory()->role('teacher')->create();
        $student = Student::factory()->create();

        $this->actingAs($teacher)
            ->get(route('students.edit', $student))
            ->assertForbidden();
    }

    public function test_teacher_can_view_student_but_edit_is_gated(): void
    {
        $teacher = User::factory()->role('teacher')->create();
        $section = Section::query()->firstOrFail();
        $student = Student::factory()->create([
            'section_id' => $section->id,
            'school_class_id' => $section->school_class_id,
            'academic_session_id' => $section->academic_session_id,
        ]);
        TeacherAllocation::query()->create([
            'user_id' => $teacher->id,
            'academic_session_id' => $section->academic_session_id,
            'school_class_id' => $section->school_class_id,
            'section_id' => $section->id,
        ]);

        $this->actingAs($teacher)
            ->get(route('students.show', Student::factory()->create(['section_id' => null])))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get(route('students.show', $student))
            ->assertOk()
            ->assertDontSee('Edit permitted fields');
    }
}
