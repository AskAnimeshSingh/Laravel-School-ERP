<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\ReportDefinition;
use App\Services\Reports\ReportCatalogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportsHubController extends Controller
{
    public function index(Request $request, ReportCatalogService $catalog): View
    {
        // Adds any report the catalogue has gained since it was last seeded.
        if (ReportDefinition::query()->count() < count($catalog->defaultDefinitions())) {
            $catalog->ensureDefaults();
        }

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
