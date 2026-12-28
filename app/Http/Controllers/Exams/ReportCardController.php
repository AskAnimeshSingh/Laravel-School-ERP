<?php

namespace App\Http\Controllers\Exams;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Examination;
use App\Models\ReportCard;
use App\Services\AccessScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportCardController extends Controller
{
    public function index(Request $request, Examination $exam): View
    {
        abort_unless($exam->academic_session_id === $this->sessionId($request), 404);
        abort_unless($exam->isPublished(), 404);

        $cards = ReportCard::query()
            ->with('student')
            ->where('examination_id', $exam->id)
            ->where('status', ReportCard::STATUS_PUBLISHED)
            ->whereHas('student', fn ($q) => app(AccessScope::class)->students($q, $request->user()))
            ->orderBy('student_id')
            ->paginate(30);

        return view('exams.report-cards.index', compact('exam', 'cards'));
    }

    public function show(Request $request, ReportCard $reportCard): View
    {
        abort_unless($reportCard->academic_session_id === $this->sessionId($request), 404);
        abort_unless($reportCard->status === ReportCard::STATUS_PUBLISHED, 404);

        abort_unless(app(AccessScope::class)->canSeeStudent($request->user(), (int) $reportCard->student_id), 403);

        $reportCard->load(['student', 'examination']);

        return view('exams.report-cards.show', compact('reportCard'));
    }

    public function download(Request $request, ReportCard $reportCard): BinaryFileResponse
    {
        abort_unless($reportCard->academic_session_id === $this->sessionId($request), 404);
        abort_unless($reportCard->pdf_path, 404);
        abort_unless(app(AccessScope::class)->canSeeStudent($request->user(), (int) $reportCard->student_id), 403);

        $absolute = public_path($reportCard->pdf_path);
        abort_unless(File::isFile($absolute), 404);

        return response()->download($absolute, basename($absolute));
    }

    private function sessionId(Request $request): int
    {
        return (int) ($request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id'));
    }
}
