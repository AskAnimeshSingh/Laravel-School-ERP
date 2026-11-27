<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Services\Staff\SalaryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class SalaryController extends Controller
{
    public function show(Staff $staff): View
    {
        $staff->load(['activeSalaryStructure', 'salaryRevisions' => fn ($q) => $q->latest()->limit(10)]);

        return view('staff.salary.show', compact('staff'));
    }

    public function updateStructure(Request $request, Staff $staff, SalaryService $salaryService): RedirectResponse
    {
        $data = $request->validate([
            'basic' => ['required', 'numeric', 'min:0'],
            'hra' => ['nullable', 'numeric', 'min:0'],
            'allowances' => ['nullable', 'numeric', 'min:0'],
            'deductions' => ['nullable', 'numeric', 'min:0'],
            'effective_from' => ['nullable', 'date'],
        ]);

        try {
            $salaryService->setStructure($staff, $data, $request->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Salary structure saved.');
    }

    public function requestRevision(Request $request, Staff $staff, SalaryService $salaryService): RedirectResponse
    {
        $data = $request->validate([
            'basic' => ['required', 'numeric', 'min:0'],
            'hra' => ['nullable', 'numeric', 'min:0'],
            'allowances' => ['nullable', 'numeric', 'min:0'],
            'deductions' => ['nullable', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $salaryService->requestRevision($staff, $data, $request->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Salary revision sent for management approval.');
    }
}
