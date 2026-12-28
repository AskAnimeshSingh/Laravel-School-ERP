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

        // A full name is compared with the joined name parts, so "Asha Devi Verma" is found.
        $wanted = $this->normalise((string) $name);

        return Student::query()
            ->with('guardians')
            ->when(filled($dob), fn ($q) => $q->whereDate('date_of_birth', $dob))
            ->when(filled($mobile), fn ($q) => $q->whereHas('guardians', fn ($g) => $g->where('mobile', $mobile)))
            ->when(blank($dob) && blank($mobile), fn ($q) => $q->where('first_name', 'like', strtok((string) $name, ' ').'%'))
            ->limit(100)
            ->get()
            ->filter(function (Student $student) use ($wanted): bool {
                $full = $this->normalise($student->fullName());

                return $wanted === '' || str_contains($full, $wanted) || str_contains($wanted, $full)
                    || $this->normalise($student->first_name.' '.$student->last_name) === $wanted;
            })
            ->take(10)
            ->values();
    }

    private function normalise(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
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
