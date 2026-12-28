<?php

namespace App\Services\Staff;

use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\SalaryStructure;
use App\Models\Staff;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class PayrollService
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function run(int $year, int $month, User $actor): PayrollRun
    {
        if (! $actor->hasPermission('payroll.run') && ! $actor->isManagement()) {
            throw new RuntimeException('You cannot run payroll.');
        }

        if ($month < 1 || $month > 12) {
            throw new RuntimeException('Invalid month.');
        }

        $existing = PayrollRun::query()->where('year', $year)->where('month', $month)->first();

        if ($existing && $existing->status !== PayrollRun::STATUS_DRAFT) {
            throw new RuntimeException('Payroll for this month has already been processed.');
        }

        $periodEnd = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();
        if (Carbon::create($year, $month, 1)->isAfter(now('Asia/Kolkata'))) {
            throw new RuntimeException('Payroll cannot be run for a future month.');
        }

        // The structure in force at the end of the month being paid.
        $structures = SalaryStructure::query()
            ->whereDate('effective_from', '<=', $periodEnd)
            ->orderBy('effective_from')
            ->orderBy('id')
            ->get()
            ->keyBy('staff_id');

        // A scheduled revision becomes the current one once its date has passed.
        $structures
            ->filter(fn (SalaryStructure $s): bool => $s->status === SalaryStructure::STATUS_SCHEDULED && $s->effective_from->toDateString() <= now('Asia/Kolkata')->toDateString())
            ->each(function (SalaryStructure $s): void {
                SalaryStructure::query()->where('staff_id', $s->staff_id)->where('status', SalaryStructure::STATUS_ACTIVE)->update(['status' => SalaryStructure::STATUS_ARCHIVED]);
                $s->update(['status' => SalaryStructure::STATUS_ACTIVE]);
            });

        if ($structures->isEmpty()) {
            throw new RuntimeException('No salary is set for this month, so there is nothing to run.');
        }

        return DB::transaction(function () use ($year, $month, $actor, $existing, $structures): PayrollRun {
            $run = $existing ?? PayrollRun::query()->create([
                'year' => $year,
                'month' => $month,
                'status' => PayrollRun::STATUS_DRAFT,
            ]);

            if ($run->payslips()->exists()) {
                $run->payslips()->delete();
            }

            $staffList = Staff::query()->appointed()->whereIn('id', $structures->keys())->get();

            $totalGross = 0.0;
            $totalNet = 0.0;
            $count = 0;

            $relativeDir = "payslips/{$year}-{$month}";
            $absoluteDir = public_path('uploads/'.$relativeDir);
            File::ensureDirectoryExists($absoluteDir);

            foreach ($staffList as $staff) {
                $structure = $structures[$staff->id];

                $filename = $this->payslipFilename($staff);
                $htmlPath = $relativeDir.'/'.$filename;
                $this->writePayslipHtml($staff, $structure, $year, $month, $absoluteDir, $filename);

                Payslip::query()->updateOrCreate(
                    ['payroll_run_id' => $run->id, 'staff_id' => $staff->id],
                    [
                        'basic' => $structure->basic,
                        'hra' => $structure->hra,
                        'allowances' => $structure->allowances,
                        'deductions' => $structure->deductions,
                        'gross' => $structure->gross,
                        'net' => $structure->net,
                        'pdf_path' => 'uploads/'.$htmlPath,
                        'status' => Payslip::STATUS_GENERATED,
                    ],
                );

                $totalGross += (float) $structure->gross;
                $totalNet += (float) $structure->net;
                $count++;
            }

            $run->total_gross = round($totalGross, 2);
            $run->total_net = round($totalNet, 2);
            $run->staff_count = $count;
            $run->status = PayrollRun::STATUS_PROCESSED;
            $run->run_by = $actor->id;
            $run->processed_at = now();
            $run->save();

            $this->auditLogger->log('staff', 'payroll.run', $run, null, [
                'year' => $year,
                'month' => $month,
                'staff_count' => $count,
            ], null, $run->periodLabel());

            return $run->fresh(['payslips.staff']);
        });
    }

    private function payslipFilename(Staff $staff): string
    {
        return str_replace(['/', '\\'], '-', $staff->employee_code).'.html';
    }

    private function writePayslipHtml(Staff $staff, $structure, int $year, int $month, string $absoluteDir, string $filename): void
    {
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Payslip '.$staff->employee_code.'</title>'
            .'<style>body{font-family:sans-serif;padding:2rem}table{border-collapse:collapse;width:100%}'
            .'td,th{border:1px solid #ccc;padding:8px}</style></head><body>'
            .'<h1>Salary Payslip</h1>'
            .'<p><strong>Period:</strong> '.sprintf('%04d-%02d', $year, $month).'</p>'
            .'<p><strong>Employee:</strong> '.e($staff->fullName()).' ('.e($staff->employee_code).')</p>'
            .'<table><tr><th>Component</th><th>Amount</th></tr>'
            .'<tr><td>Basic</td><td>'.Money::format($structure->basic).'</td></tr>'
            .'<tr><td>HRA</td><td>'.Money::format($structure->hra).'</td></tr>'
            .'<tr><td>Allowances</td><td>'.Money::format($structure->allowances).'</td></tr>'
            .'<tr><td>Deductions</td><td>'.Money::format($structure->deductions).'</td></tr>'
            .'<tr><td><strong>Gross</strong></td><td><strong>'.Money::format($structure->gross).'</strong></td></tr>'
            .'<tr><td><strong>Net Pay</strong></td><td><strong>'.Money::format($structure->net).'</strong></td></tr>'
            .'</table></body></html>';

        File::put($absoluteDir.DIRECTORY_SEPARATOR.$filename, $html);
    }
}
