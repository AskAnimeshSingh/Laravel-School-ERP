<?php

namespace App\Http\Controllers\Fees;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Services\FeeCollectionService;
use App\Services\FeeLedgerService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FeeReportController extends Controller
{
    public function index(Request $request, FeeCollectionService $collections, FeeLedgerService $ledger): View
    {
        $sessionId = $this->sessionId($request);
        $today = now('Asia/Kolkata')->toDateString();
        $summary = $collections->collectionSummaryForDate($today);
        $defaulters = $ledger->defaulters($sessionId)->take(25);

        return view('fees.reports.index', [
            'sessionId' => $sessionId,
            'today' => $today,
            'summary' => $summary,
            'defaulters' => $defaulters,
            'totalDues' => $ledger->totalDues($sessionId),
        ]);
    }

    public function defaulters(Request $request, FeeLedgerService $ledger): View
    {
        $sessionId = $this->sessionId($request);
        $defaulters = $ledger->defaulters($sessionId);

        return view('fees.reports.index', [
            'sessionId' => $sessionId,
            'today' => now('Asia/Kolkata')->toDateString(),
            'summary' => null,
            'defaulters' => $defaulters,
            'totalDues' => $ledger->totalDues($sessionId),
            'fullDefaulters' => true,
        ]);
    }

    public function export(Request $request, FeeLedgerService $ledger): StreamedResponse
    {
        $sessionId = $this->sessionId($request);
        $rows = $ledger->defaulters($sessionId);
        $filename = 'fee-defaulters-'.now('Asia/Kolkata')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Admission', 'Student', 'Class', 'Section', 'Outstanding', 'Max overdue days']);

            foreach ($rows as $row) {
                $student = $row['student'];
                fputcsv($handle, [
                    $student->admission_no,
                    $student->fullName(),
                    $student->schoolClass?->name,
                    $student->section?->name,
                    Money::format($row['outstanding']),
                    $row['overdue_days'],
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function closeDay(Request $request, FeeCollectionService $collections): RedirectResponse
    {
        $data = $request->validate([
            'closing_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $day = $data['closing_date']
            ? Carbon::parse($data['closing_date'], 'Asia/Kolkata')->toDateString()
            : now('Asia/Kolkata')->toDateString();

        try {
            $collections->closeDay($day, $request->user(), $data['notes'] ?? null);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', "Cash closing saved for {$day}.");
    }

    private function sessionId(Request $request): int
    {
        return (int) ($request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id'));
    }
}
