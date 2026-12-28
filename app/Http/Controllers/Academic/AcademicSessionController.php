<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AcademicSessionController extends Controller
{
    public function index(): View
    {
        return view('academic.sessions.index', [
            'sessions' => AcademicSession::query()->orderByDesc('starts_on')->paginate(20),
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'name_hi' => ['nullable', 'string', 'max:40'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'is_current' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data, $auditLogger): void {
            if (! empty($data['is_current'])) {
                AcademicSession::query()->where('is_current', true)->update(['is_current' => false]);
            }

            $session = AcademicSession::query()->create([
                'name' => $data['name'],
                'name_hi' => $data['name_hi'] ?? null,
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'is_current' => (bool) ($data['is_current'] ?? false),
                'status' => 'active',
            ]);

            $auditLogger->log('academic', 'session.create', $session);
        });

        return back()->with('success', 'Academic session created.');
    }

    public function close(Request $request, AcademicSession $session, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()->isManagement() || $request->user()->hasRole('principal'), 403);

        if ($session->is_current) {
            return back()->with('error', 'Make another session current before closing this one.');
        }

        $session->update(['status' => 'closed', 'closed_at' => now(), 'closed_by' => $request->user()->id]);
        $auditLogger->log('academic', 'session.close', $session);

        return back()->with('success', 'Session closed. Its records are now read-only.');
    }

    public function reopen(Request $request, AcademicSession $session, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()->isManagement(), 403);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:255']])['reason'];

        $session->update(['status' => 'active', 'closed_at' => null, 'closed_by' => null]);
        $auditLogger->log('academic', 'session.reopen', $session, null, null, $reason);

        return back()->with('success', 'Session reopened.');
    }

    public function makeCurrent(AcademicSession $session, AuditLogger $auditLogger): RedirectResponse
    {
        if ($session->closed_at) {
            return back()->with('error', 'Reopen the session before making it current.');
        }

        DB::transaction(function () use ($session, $auditLogger): void {
            AcademicSession::query()->where('is_current', true)->update(['is_current' => false]);
            $session->update(['is_current' => true, 'status' => 'active']);
            $auditLogger->log('academic', 'session.current', $session);
        });

        return back()->with('success', 'Current session updated.');
    }
}
