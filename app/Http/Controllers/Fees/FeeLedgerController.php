<?php

namespace App\Http\Controllers\Fees;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Student;
use App\Services\FeeLedgerService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeeLedgerController extends Controller
{
    public function show(Request $request, Student $student, FeeLedgerService $ledger): View
    {
        abort_unless($request->user()->hasAnyPermission('fees.ledger.view', 'fees.collect'), 403);

        $sessionId = $this->sessionId($request);
        $student->load(['schoolClass', 'section']);

        $ledgerData = $ledger->studentLedger($student, $sessionId);

        return view('fees.ledger.show', [
            'student' => $student,
            'sessionId' => $sessionId,
            'ledger' => $ledgerData,
        ]);
    }

    private function sessionId(Request $request): int
    {
        return (int) ($request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id'));
    }
}
