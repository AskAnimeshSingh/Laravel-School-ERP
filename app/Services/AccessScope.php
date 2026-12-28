<?php

namespace App\Services;

use App\Models\Guardian;
use App\Models\Student;
use App\Models\TeacherAllocation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which records a user may see, on top of which screens they may open.
 * Teachers are limited to their allocated sections, parents to their own children.
 */
class AccessScope
{
    public function seesWholeSchool(User $user): bool
    {
        return ! $user->hasRole('teacher', 'parent', 'student');
    }

    /**
     * @return list<int>
     */
    public function sectionIds(User $user): array
    {
        return TeacherAllocation::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->pluck('section_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * @return list<int>
     */
    public function childIds(User $user): array
    {
        return Guardian::query()
            ->where('user_id', $user->id)
            ->join('student_guardian', 'student_guardian.guardian_id', '=', 'guardians.id')
            ->pluck('student_guardian.student_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  Builder<Student>  $query
     * @return Builder<Student>
     */
    public function students(Builder $query, User $user): Builder
    {
        if ($this->seesWholeSchool($user)) {
            return $query;
        }

        if ($user->hasRole('teacher')) {
            return $query->whereIn('section_id', $this->sectionIds($user));
        }

        return $query->whereIn('students.id', $this->childIds($user));
    }

    public function canSeeStudent(User $user, Student|int $student): bool
    {
        if ($this->seesWholeSchool($user)) {
            return true;
        }

        $id = $student instanceof Student ? $student->id : $student;

        return $this->students(Student::query(), $user)->whereKey($id)->exists();
    }
}
