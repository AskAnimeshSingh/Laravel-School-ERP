<?php

namespace App\Http\Controllers\Fees;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeeDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('fees.index', [
            'canCollect' => $user->hasPermission('fees.collect') || $user->isManagement(),
            'canStructure' => $user->hasPermission('fees.structure.prepare') || $user->isManagement(),
            'canWaiver' => $user->hasPermission('fees.waiver.request') || $user->isManagement(),
            'canReports' => $user->hasPermission('reports.financial') || $user->hasPermission('fees.ledger.view') || $user->isManagement(),
        ]);
    }
}
