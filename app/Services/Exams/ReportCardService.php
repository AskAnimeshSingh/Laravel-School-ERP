<?php

namespace App\Services\Exams;

use App\Models\Examination;
use App\Models\MarksEntry;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Support\Facades\File;

class ReportCardService
{
    public function generateForStudent(Examination $exam, Student $student, User $actor): ReportCard
    {
        // Latest published version of each subject.
        $entries = MarksEntry::query()
            ->with('examSubject.subject')
            ->where('examination_id', $exam->id)
            ->where('student_id', $student->id)
            ->where('status', MarksEntry::STATUS_PUBLISHED)
            ->orderByDesc('version')
            ->get()
            ->unique('exam_subject_id')
            ->sortBy('exam_subject_id');

        $version = (int) $entries->max('version') ?: 1;
        $student->loadMissing(['schoolClass', 'section']);
        $school = app(SettingsService::class)->schoolName();

        $rows = '';
        $total = 0.0;
        $maximum = 0.0;
        foreach ($entries as $entry) {
            $subject = $entry->examSubject;
            $name = e($subject?->subject?->name ?? 'Subject');

            if ($subject?->usesDescriptiveMarks()) {
                $rows .= '<tr><td>'.$name.'</td><td>—</td><td>'.e(trim(($entry->grade ?? '—').' '.($entry->descriptive_remark ?? ''))).'</td><td>—</td></tr>';

                continue;
            }

            $obtained = $entry->marks_obtained;
            $maximum += (float) $subject?->max_marks;
            $total += (float) $obtained;
            $result = $obtained === null ? 'Absent' : ((float) $obtained >= (float) $subject?->pass_marks ? 'Pass' : 'Needs improvement');
            $rows .= '<tr><td>'.$name.'</td><td>'.(float) $subject?->max_marks.'</td><td>'.($obtained === null ? '—' : (float) $obtained).'</td><td>'.$result.'</td></tr>';
        }

        if ($maximum > 0) {
            $rows .= '<tr><th>Total</th><th>'.$maximum.'</th><th>'.$total.'</th><th>'.round($total / $maximum * 100, 1).'%</th></tr>';
        }

        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Report Card</title>'
            .'<style>body{font-family:system-ui,sans-serif;margin:1.5rem;color:#1e293b}h1,h2{margin:0 0 .5rem;text-align:center}table{width:100%;border-collapse:collapse;margin-top:1rem}td,th{border:1px solid #cbd5e1;padding:8px;text-align:left}</style></head><body>'
            .'<h1>'.e($school).'</h1><h2>Report Card · रिपोर्ट कार्ड</h2>'
            .'<p><strong>Student:</strong> '.e($student->fullName()).'<br><strong>Admission no:</strong> '.e($student->admission_no)
            .'<br><strong>Class:</strong> '.e(trim(($student->schoolClass?->name ?? '').' '.($student->section?->name ?? '')))
            .'<br><strong>Examination:</strong> '.e($exam->name).($version > 1 ? ' · corrected, version '.$version : '').'</p>'
            .'<table><tr><th>Subject</th><th>Maximum</th><th>Obtained</th><th>Result</th></tr>'.$rows.'</table></body></html>';

        $directory = 'report-cards/'.$exam->academic_session_id;
        File::ensureDirectoryExists(public_path('uploads/'.$directory));

        // A corrected card is a new file; the earlier one is kept.
        $filename = $student->id.'-'.$exam->id.($version > 1 ? '-v'.$version : '').'.html';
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
