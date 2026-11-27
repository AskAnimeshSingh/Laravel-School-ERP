<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class AdmissionNumberService
{
    public function next(?AcademicSession $session = null): string
    {
        $session ??= AcademicSession::query()->current()->first();
        $year = $session ? substr((string) $session->starts_on->year, -2).substr((string) $session->ends_on->year, -2) : now('Asia/Kolkata')->format('y').now('Asia/Kolkata')->addYear()->format('y');
        $prefix = 'ADM'.$year.'-';

        return DB::transaction(function () use ($prefix): string {
            $latest = Student::query()
                ->where('admission_no', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('admission_no')
                ->value('admission_no');

            $sequence = 1;

            if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
                $sequence = ((int) $matches[1]) + 1;
            }

            return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
        });
    }
}
