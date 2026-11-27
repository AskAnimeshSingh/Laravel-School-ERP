<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('staff.index', [
            'canManage' => $user->hasPermission('staff.manage') || $user->isManagement(),
            'canAttendance' => $user->hasPermission('staff.attendance.mark') || $user->isManagement(),
            'canLeave' => $user->hasPermission('staff.leave.request') || $user->isManagement(),
            'canSalary' => $user->hasPermission('salary.manage') || $user->isManagement(),
            'canPayroll' => $user->hasPermission('payroll.run') || $user->isManagement(),
            'appointedCount' => Staff::query()->appointed()->count(),
        ]);
    }
}
