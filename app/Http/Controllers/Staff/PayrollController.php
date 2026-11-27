<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Services\Staff\PayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PayrollController extends Controller
{
    public function index(): View
    {
        $runs = PayrollRun::query()->latest('year')->latest('month')->paginate(20);

        return view('staff.payroll.index', compact('runs'));
    }

    public function run(Request $request, PayrollService $payrollService): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        try {
            $run = $payrollService->run((int) $data['year'], (int) $data['month'], $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('staff.payroll.show', $run)->with('success', 'Payroll processed.');
    }

    public function show(PayrollRun $payrollRun): View
    {
        $payrollRun->load(['payslips.staff', 'runner']);

        return view('staff.payroll.show', ['run' => $payrollRun]);
    }

    public function download(Payslip $payslip): BinaryFileResponse
    {
        $path = $payslip->pdf_path;

        if (! $path || ! File::exists(public_path($path))) {
            abort(404);
        }

        return response()->download(public_path($path), basename($path));
    }
}
