<?php

namespace App\Services\Exams;

use App\Models\Examination;
use App\Models\ExamSubject;
use App\Models\MarksEntry;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MarksService
{
    /**
     * @param  list<array{student_id: int, marks_obtained?: float|null, grade?: string|null, descriptive_remark?: string|null}>  $rows
     * @return Collection<int, MarksEntry>
     */
    public function upsertDraft(ExamSubject $examSubject, int $sectionId, array $rows, User $actor): Collection
    {
        $examSubject->loadMissing('examination');

        if ($examSubject->examination?->isPublished()) {
            throw new RuntimeException('Examination is published; marks are locked.');
        }

        $studentIds = Student::query()
            ->where('academic_session_id', $examSubject->examination->academic_session_id)
            ->where('school_class_id', $examSubject->school_class_id)
            ->where('section_id', $sectionId)
            ->pluck('id');

        return DB::transaction(function () use ($examSubject, $rows, $actor, $studentIds): Collection {
            $saved = collect();

            foreach ($rows as $row) {
                $studentId = (int) $row['student_id'];

                if (! $studentIds->contains($studentId)) {
                    continue;
                }

                $latest = $this->latestEntry($examSubject->id, $studentId);

                if ($latest && $latest->isPublished()) {
                    throw new RuntimeException('Published results cannot be silently altered.');
                }

                if ($latest && ! in_array($latest->status, [MarksEntry::STATUS_DRAFT], true)) {
                    throw new RuntimeException('Only draft marks can be edited. Submit a correction request.');
                }

                $descriptive = $examSubject->usesDescriptiveMarks();

                $payload = [
                    'examination_id' => $examSubject->examination_id,
                    'exam_subject_id' => $examSubject->id,
                    'student_id' => $studentId,
                    'status' => MarksEntry::STATUS_DRAFT,
                    'entered_by' => $actor->id,
                    'version' => $latest?->version ?? 1,
                ];

                if ($descriptive) {
                    $payload['grade'] = $row['grade'] ?? null;
                    $payload['descriptive_remark'] = $row['descriptive_remark'] ?? null;
                    $payload['marks_obtained'] = null;
                } else {
                    $payload['marks_obtained'] = isset($row['marks_obtained']) ? (float) $row['marks_obtained'] : null;
                    $payload['grade'] = null;
                    $payload['descriptive_remark'] = null;
                }

                if ($latest && $latest->status === MarksEntry::STATUS_DRAFT) {
                    $latest->update($payload);
                    $saved->push($latest->fresh());
                } else {
                    $saved->push(MarksEntry::query()->create($payload));
                }
            }

            return $saved;
        });
    }

    public function submitMarks(ExamSubject $examSubject, int $sectionId, User $actor): int
    {
        $studentIds = Student::query()
            ->where('school_class_id', $examSubject->school_class_id)
            ->where('section_id', $sectionId)
            ->pluck('id');

        return MarksEntry::query()
            ->where('exam_subject_id', $examSubject->id)
            ->whereIn('student_id', $studentIds)
            ->where('status', MarksEntry::STATUS_DRAFT)
            ->update([
                'status' => MarksEntry::STATUS_SUBMITTED,
                'entered_by' => $actor->id,
            ]);
    }

    public function approveMarks(Examination $exam, User $actor): int
    {
        if (! $actor->hasPermission('exams.marks') && ! $actor->hasRole('principal')) {
            throw new RuntimeException('You are not allowed to approve marks.');
        }

        return MarksEntry::query()
            ->where('examination_id', $exam->id)
            ->where('status', MarksEntry::STATUS_SUBMITTED)
            ->update([
                'status' => MarksEntry::STATUS_APPROVED,
                'approved_by' => $actor->id,
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePublishedMarks(MarksEntry $entry, array $data, User $actor): never
    {
        if ($entry->isPublished()) {
            throw new RuntimeException('Published results cannot be silently altered.');
        }

        throw new RuntimeException('Published results cannot be silently altered.');
    }

    public function requestCorrection(MarksEntry $entry, User $actor): MarksEntry
    {
        if ($entry->status !== MarksEntry::STATUS_PUBLISHED) {
            throw new RuntimeException('Corrections can only be requested for published marks.');
        }

        return MarksEntry::query()->create([
            'examination_id' => $entry->examination_id,
            'exam_subject_id' => $entry->exam_subject_id,
            'student_id' => $entry->student_id,
            'marks_obtained' => $entry->marks_obtained,
            'grade' => $entry->grade,
            'descriptive_remark' => $entry->descriptive_remark,
            'status' => MarksEntry::STATUS_DRAFT,
            'version' => $entry->version + 1,
            'entered_by' => $actor->id,
        ]);
    }

    public function latestEntry(int $examSubjectId, int $studentId): ?MarksEntry
    {
        return MarksEntry::query()
            ->where('exam_subject_id', $examSubjectId)
            ->where('student_id', $studentId)
            ->orderByDesc('version')
            ->first();
    }

    /**
     * @return Collection<int, MarksEntry>
     */
    public function gridForSection(ExamSubject $examSubject, int $sectionId): Collection
    {
        $students = Student::query()
            ->where('school_class_id', $examSubject->school_class_id)
            ->where('section_id', $sectionId)
            ->orderBy('admission_no')
            ->get();

        $entries = MarksEntry::query()
            ->where('exam_subject_id', $examSubject->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->groupBy('student_id');

        return $students->map(function (Student $student) use ($entries): array {
            $versions = $entries->get($student->id, collect());
            $entry = $versions->sortByDesc('version')->first();

            return [
                'student' => $student,
                'entry' => $entry,
            ];
        });
    }
}
