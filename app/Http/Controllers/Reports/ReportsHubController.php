<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\ReportCatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportsHubController extends Controller
{
    public function index(Request $request, ReportCatalogService $catalog): View
    {
        $reports = $catalog->listForUser($request->user());
        $grouped = $reports->groupBy('category');
        $labels = $catalog->categoryLabels();

        $canImport = $request->user()->hasPermission('imports.run');

        return view('reports.hub', [
            'grouped' => $grouped,
            'labels' => $labels,
            'canImport' => $canImport,
        ]);
    }
}
