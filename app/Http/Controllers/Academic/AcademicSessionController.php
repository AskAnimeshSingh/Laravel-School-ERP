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

    public function makeCurrent(AcademicSession $session, AuditLogger $auditLogger): RedirectResponse
    {
        DB::transaction(function () use ($session, $auditLogger): void {
            AcademicSession::query()->where('is_current', true)->update(['is_current' => false]);
            $session->update(['is_current' => true, 'status' => 'active']);
            $auditLogger->log('academic', 'session.current', $session);
        });

        return back()->with('success', 'Current session updated.');
    }
}
