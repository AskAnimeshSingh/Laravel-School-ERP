<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Models\NotificationTemplate;
use App\Services\Communication\NotificationTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationTemplateController extends Controller
{
    public function index(NotificationTemplateService $templates): View
    {
        $templates->ensureDefaults();

        return view('communication.templates.index', [
            'templates' => NotificationTemplate::query()->orderBy('event_key')->orderBy('channel')->get(),
        ]);
    }

    public function edit(NotificationTemplate $template): View
    {
        return view('communication.templates.edit', ['template' => $template]);
    }

    public function update(Request $request, NotificationTemplate $template): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $template->update([
            'subject' => $data['subject'] ?? null,
            'body' => $data['body'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('communication.templates.index')->with('success', 'Template updated.');
    }
}
