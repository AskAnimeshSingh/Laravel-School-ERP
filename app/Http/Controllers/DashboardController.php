<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DashboardWidget;
use App\Services\SettingsService;
use App\Services\SidebarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SidebarService $sidebarService, SettingsService $settings): View|RedirectResponse
    {
        $user = $request->user();

        $widgets = DashboardWidget::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (DashboardWidget $widget): bool => $widget->isVisibleTo($user))
            ->values();

        if ($user->hasRole('parent', 'student')) {
            return redirect()->route('portal.home');
        }

        // Only roles allowed to read the audit trail see who did what.
        $activity = $user->hasPermission('activity.view') || $user->hasPermission('audit.view')
            ? AuditLog::query()->with('user:id,name')->latest('created_at')->limit(12)->get()
            : collect();

        return view('dashboard.index', [
            'sidebar' => $sidebarService->forUser($user),
            'schoolName' => $settings->schoolName(),
            'schoolLogo' => $settings->logoUrl(),
            'widgets' => $widgets,
            'activity' => $activity,
            'now' => now('Asia/Kolkata'),
        ]);
    }
}
