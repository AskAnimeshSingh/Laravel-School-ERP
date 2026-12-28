<?php

namespace App\Services\Exams;

use App\Models\AcademicSession;
use App\Models\ApprovalRequest;
use App\Models\Examination;
use App\Models\ExamSubject;
use App\Models\MarksEntry;
use App\Models\Student;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\AuditLogger;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MarksService
{
    public function __construct(
        private readonly ApprovalEngine $approvals,
        private readonly ReportCardService $reportCards,
        private readonly AuditLogger $auditLogger,
    ) {}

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

        if (AcademicSession::isClosed($examSubject->examination->academic_session_id)) {
            throw new RuntimeException('That academic session is closed.');
        }

        foreach ($rows as $row) {
            $value = $row['marks_obtained'] ?? null;
            if ($value === null || $value === '' || $examSubject->usesDescriptiveMarks()) {
                continue;
            }
            if (! is_numeric($value) || (float) $value < 0 || (float) $value > (float) $examSubject->max_marks) {
                throw new RuntimeException('Marks must be a number between 0 and '.(float) $examSubject->max_marks.'.');
            }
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
                    $payload['marks_obtained'] = is_numeric($row['marks_obtained'] ?? null) ? (float) $row['marks_obtained'] : null;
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
        // Whoever enters marks does not also sign them off.
        if (! $actor->hasPermission('exams.publish')) {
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

    /**
     * A published mark is never edited. The proposed value waits for management, and
     * approval adds a new version beside the old one.
     *
     * @param  array{marks_obtained?: mixed, grade?: ?string, descriptive_remark?: ?string}  $new
     */
    public function requestCorrection(MarksEntry $entry, array $new, string $reason, User $actor): ApprovalRequest
    {
        if (! $entry->isPublished()) {
            throw new RuntimeException('Corrections can only be requested for published marks.');
        }

        $subject = $entry->examSubject()->with('examination')->firstOrFail();
        $value = $new['marks_obtained'] ?? null;
        if (! $subject->usesDescriptiveMarks() && (! is_numeric($value) || (float) $value < 0 || (float) $value > (float) $subject->max_marks)) {
            throw new RuntimeException('Marks must be a number between 0 and '.(float) $subject->max_marks.'.');
        }

        $open = ApprovalRequest::query()
            ->where('type', ApprovalRequest::TYPE_RESULT_CORRECTION)
            ->where('subject_type', MarksEntry::class)
            ->where('subject_id', $entry->id)
            ->where('status', ApprovalRequest::STATUS_PENDING_APPROVAL)
            ->exists();
        if ($open) {
            throw new RuntimeException('A correction for this result is already waiting.');
        }

        return $this->approvals->create(
            ApprovalRequest::TYPE_RESULT_CORRECTION,
            'Result correction: '.$entry->student?->fullName().' · '.$subject->subject?->name,
            $actor,
            $entry,
            null,
            false,
            ['marks_entry_id' => $entry->id, 'reason' => $reason, 'new' => $new, 'old' => $entry->only(['marks_obtained', 'grade', 'descriptive_remark'])],
            ApprovalRequest::STATUS_PENDING_APPROVAL,
        );
    }

    public function applyCorrection(ApprovalRequest $approval, User $actor, ?string $note = null): MarksEntry
    {
        if (! $actor->isManagement()) {
            throw new RuntimeException('Published results can only be changed with management approval.');
        }

        return DB::transaction(function () use ($approval, $actor, $note): MarksEntry {
            $this->approvals->approve($approval, $actor, $note);
            $old = MarksEntry::query()->findOrFail((int) $approval->payload['marks_entry_id']);
            $new = $approval->payload['new'];

            $version = MarksEntry::query()->create([
                'examination_id' => $old->examination_id,
                'exam_subject_id' => $old->exam_subject_id,
                'student_id' => $old->student_id,
                'marks_obtained' => $new['marks_obtained'] ?? null,
                'grade' => $new['grade'] ?? null,
                'descriptive_remark' => $new['descriptive_remark'] ?? null,
                'status' => MarksEntry::STATUS_PUBLISHED,
                'version' => $old->version + 1,
                'entered_by' => $approval->created_by,
                'approved_by' => $actor->id,
                'published_at' => now(),
                'correction_reason' => $approval->payload['reason'],
            ]);

            $this->reportCards->generateForStudent($old->examination, $old->student, $actor);
            $this->approvals->execute($approval->fresh(), $actor, $note);
            $this->auditLogger->log('exams', 'result.correct', $version, $approval->payload['old'], $new, $approval->payload['reason'], $approval->reference());

            return $version;
        });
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
