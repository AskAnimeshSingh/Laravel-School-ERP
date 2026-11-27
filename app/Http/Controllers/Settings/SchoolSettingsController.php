<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\SidebarItem;
use App\Services\AuditLogger;
use App\Services\PublicUploadService;
use App\Services\SettingsService;
use App\Services\SidebarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchoolSettingsController extends Controller
{
    public function edit(Request $request, SettingsService $settings, SidebarService $sidebarService): View
    {
        return view('settings.edit', [
            'sidebar' => $sidebarService->forUser($request->user()),
            'schoolName' => $settings->schoolName(),
            'schoolLogo' => $settings->logoUrl(),
            'identity' => $settings->getGroup('identity'),
            'smtp' => $settings->getGroup('smtp'),
            'sidebarItems' => SidebarItem::query()->whereNull('parent_id')->orderBy('sort_order')->with('children')->get(),
        ]);
    }

    public function updateIdentity(
        Request $request,
        SettingsService $settings,
        PublicUploadService $uploads,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:180'],
            'name_hi' => ['nullable', 'string', 'max:180'],
            'short_name' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        $old = $settings->getGroup('identity');

        if ($request->hasFile('logo')) {
            $path = $uploads->store($request->file('logo'), 'school/logo');
            if (! empty($old['logo_path'])) {
                $uploads->delete($old['logo_path']);
            }
            $data['logo_path'] = $path;
        }

        unset($data['logo']);
        $settings->setMany('identity', $data);

        $auditLogger->log('settings', 'identity.update', null, $old, $settings->getGroup('identity'));

        return back()->with('success', 'School identity updated.');
    }

    public function updateSmtp(Request $request, SettingsService $settings, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'host' => ['nullable', 'string', 'max:120'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['nullable', 'string', 'max:20'],
            'username' => ['nullable', 'string', 'max:120'],
            'password' => ['nullable', 'string', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:120'],
            'from_address' => ['nullable', 'email', 'max:120'],
        ]);

        $old = $settings->getGroup('smtp');
        $password = $data['password'] ?? null;
        unset($data['password']);

        $settings->setMany('smtp', $data);

        if (filled($password)) {
            $settings->set('smtp', 'password', $password, true);
        }

        $auditLogger->log('settings', 'smtp.update', null, array_diff_key($old, ['password' => true]), array_diff_key($settings->getGroup('smtp'), ['password' => true]));

        return back()->with('success', 'SMTP settings saved.');
    }

    public function updateSidebar(Request $request, SidebarService $sidebarService, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.id' => ['required', 'integer', 'exists:sidebar_items,id'],
            'items.*.label_en' => ['required', 'string', 'max:80'],
            'items.*.label_hi' => ['nullable', 'string', 'max:80'],
            'items.*.sort_order' => ['required', 'integer', 'min:0'],
            'items.*.is_active' => ['nullable', 'boolean'],
        ]);

        foreach ($data['items'] as $row) {
            SidebarItem::query()->whereKey($row['id'])->update([
                'label_en' => $row['label_en'],
                'label_hi' => $row['label_hi'] ?? null,
                'sort_order' => $row['sort_order'],
                'is_active' => (bool) ($row['is_active'] ?? false),
            ]);
        }

        $sidebarService->bumpCache();
        $auditLogger->log('settings', 'sidebar.update');

        return back()->with('success', 'Sidebar labels updated.');
    }
}
