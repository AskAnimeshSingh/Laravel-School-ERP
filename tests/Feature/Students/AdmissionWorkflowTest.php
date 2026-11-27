<?php

namespace Tests\Feature\Students;

use App\Models\AcademicSession;
use App\Models\Enquiry;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdmissionWorkflowTest extends TestCase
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

    public function test_principal_can_create_enquiry_and_admit_student(): void
    {
        Notification::fake();
        $principal = User::factory()->role('principal')->create();
        $class = SchoolClass::query()->where('code', 'NUR')->firstOrFail();
        $sessionId = AcademicSession::query()->current()->value('id');
        $sectionId = Section::query()
            ->where('school_class_id', $class->id)
            ->where('academic_session_id', $sessionId)
            ->value('id');

        $this->actingAs($principal)
            ->post(route('enquiries.store'), [
                'source' => 'phone',
                'academic_session_id' => $sessionId,
            ])
            ->assertRedirect();

        $enquiry = Enquiry::query()->firstOrFail();

        $this->actingAs($principal)->post(route('enquiries.application.step', ['enquiry' => $enquiry, 'step' => 2]), [
            'student_name' => 'Aarav Kumar',
            'date_of_birth' => '2019-05-12',
            'gender' => 'male',
        ]);
        $this->actingAs($principal)->post(route('enquiries.application.step', ['enquiry' => $enquiry, 'step' => 3]), [
            'guardian_name' => 'Ramesh Kumar',
            'guardian_mobile' => '9876543210',
            'guardian_relation' => 'father',
            'emergency_contact_name' => 'Sunita',
            'emergency_contact_mobile' => '9876500002',
            'emergency_contact_relation' => 'mother',
        ]);
        $this->actingAs($principal)->post(route('enquiries.application.step', ['enquiry' => $enquiry, 'step' => 4]), [
            'academic_session_id' => $sessionId,
            'school_class_id' => $class->id,
            'section_id' => $sectionId,
            'address' => 'Ramnagar',
        ]);
        $this->actingAs($principal)->post(route('enquiries.application.step', ['enquiry' => $enquiry, 'step' => 5]), [
            'birth_certificate' => UploadedFile::fake()->create('birth.pdf', 120, 'application/pdf'),
        ]);
        $this->actingAs($principal)->post(route('enquiries.application.step', ['enquiry' => $enquiry, 'step' => 6]), ['confirm_submit' => '1']);

        $enquiry = $enquiry->fresh();
        $this->actingAs($principal)->post(route('enquiries.office-check', $enquiry));
        $this->actingAs($principal)->post(route('enquiries.verify-documents', $enquiry->fresh()));
        $this->actingAs($principal)->post(route('enquiries.principal-review', $enquiry->fresh()));
        $this->actingAs($principal)->post(route('enquiries.approve', $enquiry->fresh()));

        $response = $this->actingAs($principal)
            ->post(route('admissions.store', $enquiry->fresh()), [
                'create_parent_login' => 1,
            ]);

        $student = Student::query()->firstOrFail();
        $response->assertRedirect(route('students.show', $student));
        $this->assertStringStartsWith('ADM', $student->admission_no);
        $this->assertSame(Enquiry::STATUS_ADMITTED, $enquiry->fresh()->status);
        $this->assertNotNull($student->guardians()->first()?->user_id);
    }

    public function test_teacher_cannot_approve_enquiry(): void
    {
        $teacher = User::factory()->role('teacher')->create();
        $enquiry = Enquiry::factory()->create([
            'workflow_stage' => Enquiry::STAGE_PRINCIPAL_REVIEW,
            'status' => Enquiry::STATUS_UNDER_REVIEW,
        ]);

        $this->actingAs($teacher)
            ->post(route('enquiries.approve', $enquiry))
            ->assertForbidden();
    }
}
