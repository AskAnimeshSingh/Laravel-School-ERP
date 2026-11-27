<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Services\Communication\ComplaintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function index(Request $request, ComplaintService $complaints): View
    {
        $canManage = $request->user()->hasPermission('communication.complaint.manage') || $request->user()->isManagement();

        return view('communication.complaints.index', [
            'complaints' => $complaints->listForUser($request->user(), $canManage),
            'canManage' => $canManage,
        ]);
    }

    public function create(): View
    {
        return view('communication.complaints.create');
    }

    public function store(Request $request, ComplaintService $complaints): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string'],
            'category' => ['nullable', 'string', 'max:40'],
            'student_id' => ['nullable', 'exists:students,id'],
        ]);

        $complaint = $complaints->open($data, $request->user());

        return redirect()->route('communication.complaints.show', $complaint)->with('success', 'Complaint submitted.');
    }

    public function show(Request $request, Complaint $complaint, ComplaintService $complaints): View
    {
        $canManage = $request->user()->hasPermission('communication.complaint.manage') || $request->user()->isManagement();

        abort_unless($canManage || $complaint->raised_by === $request->user()->id, 403);

        $complaint->load(['messages.user', 'raiser', 'student']);

        return view('communication.complaints.show', [
            'complaint' => $complaint,
            'canManage' => $canManage,
        ]);
    }

    public function reply(Request $request, Complaint $complaint, ComplaintService $complaints): RedirectResponse
    {
        $canManage = $request->user()->hasPermission('communication.complaint.manage') || $request->user()->isManagement();

        abort_unless($canManage || $complaint->raised_by === $request->user()->id, 403);

        $data = $request->validate([
            'body' => ['required', 'string'],
            'is_internal' => ['sometimes', 'boolean'],
        ]);

        $complaints->addMessage(
            $complaint,
            $request->user(),
            $data['body'],
            $canManage && $request->boolean('is_internal'),
        );

        return back()->with('success', 'Reply added.');
    }

    public function resolve(Request $request, Complaint $complaint, ComplaintService $complaints): RedirectResponse
    {
        $data = $request->validate([
            'resolution_notes' => ['nullable', 'string'],
        ]);

        $complaints->resolve($complaint, $request->user(), $data['resolution_notes'] ?? null);

        return back()->with('success', 'Complaint resolved.');
    }
}
