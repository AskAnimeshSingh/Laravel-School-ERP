<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\Homework;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use App\Services\Exams\ExamService;
use Illuminate\Database\Seeder;

class ExamsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $session = AcademicSession::query()->current()->first();

        if (! $session) {
            return;
        }

        $principal = User::query()->whereHas('role', fn ($q) => $q->where('code', 'principal'))->first()
            ?? User::query()->whereHas('role', fn ($q) => $q->where('code', 'management_1'))->first();

        if (! $principal) {
            return;
        }

        $nurseryId = (int) SchoolClass::query()->where('code', 'NUR')->value('id');
        $sectionId = (int) Section::query()
            ->where('academic_session_id', $session->id)
            ->where('school_class_id', $nurseryId)
            ->value('id');

        if (! $nurseryId || ! $sectionId) {
            return;
        }

        /** @var ExamService $exams */
        $exams = app(ExamService::class);

        $examination = $exams->createExam([
            'academic_session_id' => $session->id,
            'name' => 'Term I Assessment',
            'name_hi' => 'प्रथम सत्र मूल्यांकन',
            'starts_on' => now()->subWeeks(2)->toDateString(),
            'ends_on' => now()->subWeek()->toDateString(),
            'uses_descriptive_grades' => true,
        ], $principal);

        $subjectCodes = ['ENG', 'HIN'];

        foreach ($subjectCodes as $code) {
            $subjectId = (int) Subject::query()->where('code', $code)->value('id');

            if (! $subjectId) {
                continue;
            }

            $exams->addSubject($examination, [
                'subject_id' => $subjectId,
                'school_class_id' => $nurseryId,
                'is_descriptive' => true,
            ]);
        }

        Homework::query()->updateOrCreate(
            [
                'academic_session_id' => $session->id,
                'school_class_id' => $nurseryId,
                'section_id' => $sectionId,
                'title' => 'Practice alphabet tracing',
            ],
            [
                'description' => 'Complete pages 3–4 in the workbook.',
                'due_on' => now()->addDays(3)->toDateString(),
                'status' => Homework::STATUS_DRAFT,
                'created_by' => $principal->id,
            ],
        );
    }
}
