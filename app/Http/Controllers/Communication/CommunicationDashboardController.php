<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\MessageDispatch;
use App\Models\Notice;
use App\Services\Communication\CommunicationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommunicationDashboardController extends Controller
{
    public function index(Request $request, CommunicationService $communication): View
    {
        $user = $request->user();

        return view('communication.index', [
            'failedCount' => MessageDispatch::query()->where('status', MessageDispatch::STATUS_FAILED)->count(),
            'noticeCount' => Notice::query()->where('status', Notice::STATUS_PUBLISHED)->count(),
            'openComplaints' => Complaint::query()->whereIn('status', [Complaint::STATUS_OPEN, Complaint::STATUS_IN_PROGRESS])->count(),
            'whatsappStatus' => $communication->whatsappBridgeStatus(),
            'canTemplates' => $user->hasPermission('communication.templates') || $user->isManagement(),
            'canDispatches' => $user->hasPermission('communication.dispatch.view') || $user->isManagement(),
            'canNotices' => $user->hasPermission('communication.notice.manage') || $user->isManagement(),
            'canComplaints' => $user->hasPermission('communication.complaint.manage') || $user->hasPermission('communication.view'),
            'canAlerts' => $user->hasPermission('communication.alerts.manage') || $user->isManagement(),
        ]);
    }
}
