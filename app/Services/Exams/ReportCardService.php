<?php

namespace App\Services\Exams;

use App\Models\Examination;
use App\Models\MarksEntry;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\File;

class ReportCardService
{
    public function generateForStudent(Examination $exam, Student $student, User $actor): ReportCard
    {
        $entries = MarksEntry::query()
            ->with('examSubject.subject')
            ->where('examination_id', $exam->id)
            ->where('student_id', $student->id)
            ->where('status', MarksEntry::STATUS_PUBLISHED)
            ->get();

        $lines = [
            '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Report Card</title></head><body>',
            '<h1>Report Card</h1>',
            '<p><strong>Student:</strong> '.e($student->first_name.' '.$student->last_name).'</p>',
            '<p><strong>Admission no:</strong> '.e($student->admission_no).'</p>',
            '<p><strong>Examination:</strong> '.e($exam->name).'</p>',
            '<table border="1" cellpadding="6"><tr><th>Subject</th><th>Result</th></tr>',
        ];

        foreach ($entries as $entry) {
            $subjectName = $entry->examSubject?->subject?->name ?? 'Subject';
            $result = $entry->examSubject?->usesDescriptiveMarks()
                ? e((string) ($entry->grade ?? '—').' — '.($entry->descriptive_remark ?? ''))
                : e((string) ($entry->marks_obtained ?? '—'));

            $lines[] = '<tr><td>'.e($subjectName).'</td><td>'.$result.'</td></tr>';
        }

        $lines[] = '</table></body></html>';
        $html = implode("\n", $lines);

        $directory = 'report-cards/'.$exam->academic_session_id;
        $absoluteDir = public_path('uploads/'.$directory);
        File::ensureDirectoryExists($absoluteDir);

        $filename = $student->id.'-'.$exam->id.'.html';
        $relativePath = 'uploads/'.$directory.'/'.$filename;
        File::put(public_path($relativePath), $html);

        return ReportCard::query()->updateOrCreate(
            [
                'examination_id' => $exam->id,
                'student_id' => $student->id,
            ],
            [
                'academic_session_id' => $exam->academic_session_id,
                'pdf_path' => $relativePath,
                'status' => ReportCard::STATUS_PUBLISHED,
                'published_at' => now(),
                'generated_by' => $actor->id,
            ],
        );
    }
}
