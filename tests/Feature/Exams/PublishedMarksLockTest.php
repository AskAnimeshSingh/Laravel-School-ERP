<?php

namespace Tests\Feature\Exams;

use App\Models\AcademicSession;
use App\Models\MarksEntry;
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
use RuntimeException;
use Tests\TestCase;

class PublishedMarksLockTest extends TestCase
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

    public function test_published_results_cannot_be_silently_altered(): void
    {
        $sessionId = (int) AcademicSession::query()->current()->value('id');
        $classId = (int) SchoolClass::query()->where('code', 'C1')->value('id');
        $sectionId = (int) Section::query()->where('school_class_id', $classId)->value('id');
        $subjectId = (int) Subject::query()->where('code', 'MAT')->value('id');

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
            'name' => 'Unit Test',
        ], $principal);

        $examSubject = $exams->addSubject($exam, [
            'subject_id' => $subjectId,
            'school_class_id' => $classId,
        ]);

        /** @var MarksService $marks */
        $marks = app(MarksService::class);
        $marks->upsertDraft($examSubject, $sectionId, [[
            'student_id' => $student->id,
            'marks_obtained' => 88,
        ]], $teacher);
        $marks->submitMarks($examSubject, $sectionId, $teacher);
        $marks->approveMarks($exam, $principal);
        $exams->publishExam($exam, $principal);

        $entry = MarksEntry::query()->where('student_id', $student->id)->firstOrFail();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Published results cannot be silently altered.');

        $marks->updatePublishedMarks($entry, ['marks_obtained' => 95], $teacher);
    }

    public function test_request_correction_creates_new_draft_version(): void
    {
        $sessionId = (int) AcademicSession::query()->current()->value('id');
        $classId = (int) SchoolClass::query()->where('code', 'C1')->value('id');
        $sectionId = (int) Section::query()->where('school_class_id', $classId)->value('id');
        $subjectId = (int) Subject::query()->where('code', 'MAT')->value('id');

        $principal = User::factory()->role('principal')->create();
        $teacher = User::factory()->role('teacher')->create();

        $student = Student::factory()->create([
            'academic_session_id' => $sessionId,
            'school_class_id' => $classId,
            'section_id' => $sectionId,
        ]);

        $exams = app(ExamService::class);
        $exam = $exams->createExam([
            'academic_session_id' => $sessionId,
            'name' => 'Unit Test',
        ], $principal);

        $examSubject = $exams->addSubject($exam, [
            'subject_id' => $subjectId,
            'school_class_id' => $classId,
        ]);

        $marks = app(MarksService::class);
        $marks->upsertDraft($examSubject, $sectionId, [[
            'student_id' => $student->id,
            'marks_obtained' => 40,
        ]], $teacher);
        $marks->submitMarks($examSubject, $sectionId, $teacher);
        $marks->approveMarks($exam, $principal);
        $exams->publishExam($exam, $principal);

        $published = MarksEntry::query()->where('student_id', $student->id)->where('version', 1)->firstOrFail();

        $draft = $marks->requestCorrection($published, $principal);

        $this->assertSame(2, $draft->version);
        $this->assertSame(MarksEntry::STATUS_DRAFT, $draft->status);
    }
}
