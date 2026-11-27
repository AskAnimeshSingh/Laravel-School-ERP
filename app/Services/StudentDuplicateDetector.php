<?php

namespace App\Services;

use App\Models\Enquiry;
use App\Models\Student;
use Illuminate\Support\Collection;

class StudentDuplicateDetector
{
    /**
     * @return Collection<int, Student>
     */
    public function findStudents(?string $name, ?string $dob, ?string $mobile): Collection
    {
        if (! filled($name) && ! filled($dob) && ! filled($mobile)) {
            return collect();
        }

        return Student::query()
            ->with('guardians')
            ->when(filled($name), function ($q) use ($name): void {
                $q->where(function ($inner) use ($name): void {
                    $inner->where('first_name', 'like', '%'.$name.'%')
                        ->orWhere('last_name', 'like', '%'.$name.'%')
                        ->orWhere('middle_name', 'like', '%'.$name.'%');
                });
            })
            ->when(filled($dob), fn ($q) => $q->whereDate('date_of_birth', $dob))
            ->when(filled($mobile), function ($q) use ($mobile): void {
                $q->whereHas('guardians', fn ($g) => $g->where('mobile', $mobile));
            })
            ->limit(10)
            ->get();
    }

    /**
     * @return Collection<int, Enquiry>
     */
    public function findEnquiries(?string $name, ?string $dob, ?string $mobile, ?int $exceptId = null): Collection
    {
        return Enquiry::query()
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->when(filled($name), fn ($q) => $q->where('student_name', 'like', '%'.$name.'%'))
            ->when(filled($dob), fn ($q) => $q->whereDate('date_of_birth', $dob))
            ->when(filled($mobile), fn ($q) => $q->where('guardian_mobile', $mobile))
            ->whereNotIn('status', [Enquiry::STATUS_REJECTED, Enquiry::STATUS_ADMITTED])
            ->limit(10)
            ->get();
    }
}
