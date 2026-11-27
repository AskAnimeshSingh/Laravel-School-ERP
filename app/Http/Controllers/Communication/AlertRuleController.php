<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Models\AlertRule;
use App\Services\Communication\AlertRuleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AlertRuleController extends Controller
{
    public function index(AlertRuleService $rules): View
    {
        $rules->ensureDefaults();

        return view('communication.alerts.index', [
            'rules' => $rules->listActive(),
        ]);
    }

    public function toggle(AlertRule $alertRule, AlertRuleService $rules): RedirectResponse
    {
        $rules->toggle($alertRule);

        return back()->with('success', 'Alert rule updated.');
    }
}
