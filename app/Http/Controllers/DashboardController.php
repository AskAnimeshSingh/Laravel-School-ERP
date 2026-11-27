<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DashboardWidget;
use App\Services\SettingsService;
use App\Services\SidebarService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SidebarService $sidebarService, SettingsService $settings): View
    {
        $user = $request->user();

        $widgets = DashboardWidget::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->filter(function (DashboardWidget $widget) use ($user): bool {
                if ($widget->permission_key && ! $user->hasPermission($widget->permission_key)) {
                    return false;
                }

                $roles = $widget->default_roles ?? [];

                if ($roles === [] || $user->isManagement()) {
                    return true;
                }

                return $user->role && in_array($user->role->code, $roles, true);
            })
            ->values();

        $activity = AuditLog::query()
            ->with('user:id,name')
            ->latest('created_at')
            ->limit(12)
            ->get();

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
