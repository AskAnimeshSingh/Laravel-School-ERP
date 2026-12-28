<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Models\Notice;
use App\Services\AuditLogger;
use App\Services\Communication\NoticeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoticeController extends Controller
{
    public function index(Request $request, NoticeService $notices): View
    {
        $publishedOnly = ! $request->user()->hasPermission('communication.notice.manage') && ! $request->user()->isManagement();

        return view('communication.notices.index', [
            'notices' => $notices->listForAudience($publishedOnly, $request->user()),
            'canManage' => $request->user()->hasPermission('communication.notice.manage') || $request->user()->isManagement(),
        ]);
    }

    public function create(): View
    {
        return view('communication.notices.create');
    }

    public function store(Request $request, NoticeService $notices): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'title_hi' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string'],
            'body_hi' => ['nullable', 'string'],
            'audience' => ['required', 'in:all,staff,parents,students'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $notices->create($data, $request->user());

        return redirect()->route('communication.notices.index')->with('success', 'Notice draft saved.');
    }

    public function edit(Notice $notice): View
    {
        abort_unless($notice->status === Notice::STATUS_DRAFT, 403);

        return view('communication.notices.edit', compact('notice'));
    }

    public function update(Request $request, Notice $notice, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($notice->status === Notice::STATUS_DRAFT, 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'title_hi' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string'],
            'body_hi' => ['nullable', 'string'],
            'audience' => ['required', 'in:all,staff,parents,students'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $old = $notice->only(array_keys($data));
        $notice->update($data);

        $auditLogger->log('communication', 'notice.update', $notice, $old, $notice->fresh()->only(array_keys($old)));

        return redirect()->route('communication.notices.index')->with('success', 'Notice draft updated.');
    }

    public function publish(Notice $notice, NoticeService $notices): RedirectResponse
    {
        if ($notice->status === Notice::STATUS_PUBLISHED) {
            return back()->with('error', 'Notice already published.');
        }

        $notices->publish($notice);

        return back()->with('success', 'Notice published.');
    }
}
