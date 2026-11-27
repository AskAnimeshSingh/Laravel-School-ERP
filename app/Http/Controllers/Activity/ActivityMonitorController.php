<?php

namespace App\Http\Controllers\Activity;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityMonitorController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::query()
            ->with('user:id,name')
            ->orderByDesc('created_at');

        if ($module = $request->string('module')->toString()) {
            $query->where('module', $module);
        }

        if ($userId = $request->integer('user_id')) {
            $query->where('user_id', $userId);
        }

        if ($from = $request->date('from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->date('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        $modules = AuditLog::query()->distinct()->orderBy('module')->pluck('module');

        return view('activity.index', [
            'logs' => $query->paginate(30)->withQueryString(),
            'modules' => $modules,
            'users' => User::query()->orderBy('name')->limit(200)->get(['id', 'name']),
            'filters' => $request->only(['module', 'user_id', 'from', 'to']),
        ]);
    }
}
