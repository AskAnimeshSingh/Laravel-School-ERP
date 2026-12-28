<?php

namespace App\Services\Exams;

use App\Models\Examination;
use App\Models\ExamSubject;
use App\Models\MarksEntry;
use App\Models\Student;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ExamService
{
    public function __construct(
        private readonly MarksService $marksService,
        private readonly ReportCardService $reportCards,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createExam(array $data, User $actor): Examination
    {
        return Examination::query()->create([
            'academic_session_id' => (int) $data['academic_session_id'],
            'name' => (string) $data['name'],
            'name_hi' => $data['name_hi'] ?? null,
            'exam_type' => $data['exam_type'] ?? 'term',
            'starts_on' => $data['starts_on'] ?? null,
            'ends_on' => $data['ends_on'] ?? null,
            'uses_descriptive_grades' => (bool) ($data['uses_descriptive_grades'] ?? false),
            'status' => Examination::STATUS_DRAFT,
            'created_by' => $actor->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addSubject(Examination $exam, array $data): ExamSubject
    {
        if ($exam->isPublished()) {
            throw new RuntimeException('Cannot add subjects to a published examination.');
        }

        if ((float) ($data['pass_marks'] ?? 33) > (float) ($data['max_marks'] ?? 100)) {
            throw new RuntimeException('Pass marks cannot be higher than maximum marks.');
        }

        if (ExamSubject::query()->where('examination_id', $exam->id)->where('subject_id', $data['subject_id'])->where('school_class_id', $data['school_class_id'])->exists()) {
            throw new RuntimeException('That subject is already in this examination for the class.');
        }

        $subject = ExamSubject::query()->create([
            'examination_id' => $exam->id,
            'subject_id' => (int) $data['subject_id'],
            'school_class_id' => (int) $data['school_class_id'],
            'max_marks' => $data['max_marks'] ?? 100,
            'pass_marks' => $data['pass_marks'] ?? 33,
            'is_descriptive' => (bool) ($data['is_descriptive'] ?? $exam->uses_descriptive_grades),
        ]);

        if ($exam->status === Examination::STATUS_DRAFT) {
            $exam->update(['status' => Examination::STATUS_MARKS_ENTRY]);
        }

        return $subject;
    }

    /**
     * @return Collection<int, Examination>
     */
    public function listForSession(int $sessionId): Collection
    {
        return Examination::query()
            ->with(['creator', 'examSubjects.subject', 'examSubjects.schoolClass'])
            ->where('academic_session_id', $sessionId)
            ->orderByDesc('created_at')
            ->get();
    }

    public function submitForPublish(Examination $exam, User $actor): Examination
    {
        if ($exam->isPublished()) {
            throw new RuntimeException('Examination is already published.');
        }

        $approvedCount = MarksEntry::query()
            ->where('examination_id', $exam->id)
            ->where('status', MarksEntry::STATUS_APPROVED)
            ->count();

        if ($approvedCount === 0) {
            throw new RuntimeException('No approved marks to publish.');
        }

        $exam->update(['status' => Examination::STATUS_PENDING_PUBLISH]);

        return $exam->fresh();
    }

    public function publishExam(Examination $exam, User $actor): Examination
    {
        if (! $actor->hasPermission('exams.publish') && ! $actor->hasRole('principal')) {
            throw new RuntimeException('You are not allowed to publish examinations.');
        }

        if ($exam->isPublished()) {
            throw new RuntimeException('Examination is already published.');
        }

        return DB::transaction(function () use ($exam, $actor): Examination {
            $pending = MarksEntry::query()
                ->where('examination_id', $exam->id)
                ->whereIn('status', [MarksEntry::STATUS_DRAFT, MarksEntry::STATUS_SUBMITTED])
                ->count();
            if ($pending > 0) {
                throw new RuntimeException($pending.' marks are still in draft or waiting for approval.');
            }

            if (! MarksEntry::query()->where('examination_id', $exam->id)->where('status', MarksEntry::STATUS_APPROVED)->exists()) {
                throw new RuntimeException('There are no approved marks to publish.');
            }

            $now = Carbon::now();

            MarksEntry::query()
                ->where('examination_id', $exam->id)
                ->where('status', MarksEntry::STATUS_APPROVED)
                ->update([
                    'status' => MarksEntry::STATUS_PUBLISHED,
                    'published_at' => $now,
                ]);

            $studentIds = MarksEntry::query()
                ->where('examination_id', $exam->id)
                ->where('status', MarksEntry::STATUS_PUBLISHED)
                ->distinct()
                ->pluck('student_id');

            $students = Student::query()->whereIn('id', $studentIds)->get();

            foreach ($students as $student) {
                $this->reportCards->generateForStudent($exam, $student, $actor);
            }

            $exam->update([
                'status' => Examination::STATUS_PUBLISHED,
                'published_at' => $now,
            ]);

            app(Notifier::class)->guardiansOf($studentIds, 'Results published', $exam->name.' report card is in the parent portal.', 'exams.published');

            return $exam->fresh();
        });
    }
}
