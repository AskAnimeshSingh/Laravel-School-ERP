<?php

namespace App\Http\Controllers\Health;

use App\Http\Controllers\Controller;
use App\Models\BugReport;
use App\Services\PublicUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BugReportController extends Controller
{
    public function store(Request $request, PublicUploadService $uploads): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'steps' => ['nullable', 'string'],
            'severity' => ['nullable', 'in:low,normal,high,critical'],
            'screenshot' => ['nullable', 'image', 'max:5120'],
        ]);

        $screenshotPath = null;

        if ($request->hasFile('screenshot')) {
            $screenshotPath = $uploads->store($request->file('screenshot'), 'bugs');
        }

        BugReport::query()->create([
            'title' => $data['title'],
            'steps' => $data['steps'] ?? null,
            'severity' => $data['severity'] ?? 'normal',
            'status' => BugReport::STATUS_OPEN,
            'screenshot_path' => $screenshotPath,
            'reported_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Bug report submitted. IT will review it.');
    }
}
