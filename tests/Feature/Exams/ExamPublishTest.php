<?php

namespace Tests\Feature\Exams;

use App\Models\AcademicSession;
use App\Models\Examination;
use App\Models\MarksEntry;
use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\Exams\ExamService;
use App\Services\Exams\MarksService;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamPublishTest extends TestCase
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

    public function test_principal_can_publish_exam_and_generate_report_cards(): void
    {
        $sessionId = (int) AcademicSession::query()->current()->value('id');
        $classId = (int) SchoolClass::query()->where('code', 'NUR')->value('id');
        $sectionId = (int) Section::query()->where('school_class_id', $classId)->value('id');
        $subjectId = (int) Subject::query()->where('code', 'ENG')->value('id');

        $principal = User::factory()->role('principal')->create();
        $teacher = User::factory()->role('teacher')->create();

        $student = Student::factory()->create([
            'academic_session_id' => $sessionId,
            'school_class_id' => $classId,
            'section_id' => $sectionId,
        ]);

        /** @var ExamService $exams */
        $exams = app(ExamService::class);
        $exam = $exams->createExam([
            'academic_session_id' => $sessionId,
            'name' => 'Mid Term',
            'uses_descriptive_grades' => true,
        ], $principal);

        $examSubject = $exams->addSubject($exam, [
            'subject_id' => $subjectId,
            'school_class_id' => $classId,
            'is_descriptive' => true,
        ]);

        /** @var MarksService $marks */
        $marks = app(MarksService::class);
        $marks->upsertDraft($examSubject, $sectionId, [[
            'student_id' => $student->id,
            'grade' => 'A',
            'descriptive_remark' => 'Very good',
        ]], $teacher);
        $marks->submitMarks($examSubject, $sectionId, $teacher);
        $marks->approveMarks($exam, $principal);

        $exams->submitForPublish($exam, $principal);
        $exams->publishExam($exam, $principal);

        $this->assertSame(Examination::STATUS_PUBLISHED, $exam->fresh()->status);
        $this->assertDatabaseHas('marks_entries', [
            'student_id' => $student->id,
            'status' => MarksEntry::STATUS_PUBLISHED,
        ]);
        $this->assertDatabaseHas('report_cards', [
            'examination_id' => $exam->id,
            'student_id' => $student->id,
            'status' => ReportCard::STATUS_PUBLISHED,
        ]);
    }
}
