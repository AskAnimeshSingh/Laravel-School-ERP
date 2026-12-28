<?php

namespace App\Http\Controllers;

use App\Models\Homework;
use App\Models\HomeworkAttachment;
use App\Models\Payslip;
use App\Models\Reimbursement;
use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use App\Services\AccessScope;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves files under public/uploads that must not be downloadable without a login.
 * The web server sends every /uploads request here except website and logo images.
 */
class PrivateFileController extends Controller
{
    public function __construct(private AccessScope $scope) {}

    public function show(Request $request, string $path): BinaryFileResponse
    {
        abort_if(str_contains($path, '..'), 404);

        $root = realpath(public_path('uploads'));
        $absolute = realpath(public_path('uploads/'.$path));
        abort_unless($root && $absolute && str_starts_with($absolute, $root.DIRECTORY_SEPARATOR) && is_file($absolute), 404);
        abort_unless($this->allowed($request->user(), $path), 403);

        return response()->file($absolute, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "sandbox; default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:",
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    private function allowed(User $user, string $path): bool
    {
        $parts = explode('/', $path);
        $folder = $parts[0];

        if (in_array($folder, ['website', 'school'], true) || $user->isManagement()) {
            return true;
        }

        $can = fn (string ...$permissions): bool => ! $user->hasRole('parent', 'student') && $user->hasAnyPermission(...$permissions);

        return match ($folder) {
            'students' => $this->studentFile($user, Student::query()->where('admission_no', $parts[1] ?? '')->first(), $can('students.view')),
            'enquiries' => $can('admissions.view', 'students.view'),
            'report-cards' => $this->studentFile($user, Student::query()->find((int) ($parts[2] ?? 0)), $can('exams.view')),
            'certificates' => $can('certificates.view'),
            'payslips' => $can('payroll.run', 'salary.manage')
                || Payslip::query()->where('pdf_path', 'uploads/'.$path)->whereHas('staff', fn ($q) => $q->where('user_id', $user->id))->exists(),
            'staff' => $can('staff.manage') || Staff::query()->whereKey((int) ($parts[1] ?? 0))->where('user_id', $user->id)->exists(),
            'reimbursements' => $can('accounts.expense.manage', 'approvals.act')
                || Reimbursement::query()->where('bill_path', 'uploads/'.$path)->where('claimant_id', $user->id)->exists(),
            'purchase-quotes' => $can('accounts.purchase.request', 'accounts.expense.manage', 'approvals.act'),
            'imports' => $can('imports.run'),
            'homeworks' => $this->homeworkFile($user, $path),
            'bugs' => $can('health.view'),
            default => false,
        };
    }

    private function studentFile(User $user, ?Student $student, bool $staffMayOpen): bool
    {
        if (! $student) {
            return $staffMayOpen && $this->scope->seesWholeSchool($user);
        }

        if ($user->hasRole('parent')) {
            return $this->scope->canSeeStudent($user, $student);
        }

        return $staffMayOpen && $this->scope->canSeeStudent($user, $student);
    }

    private function homeworkFile(User $user, string $path): bool
    {
        if (! $user->hasRole('parent', 'student')) {
            return true;
        }

        $homework = HomeworkAttachment::query()->where('path', 'uploads/'.$path)->first()?->homework;

        if (! $homework || $homework->status !== Homework::STATUS_PUBLISHED) {
            return false;
        }

        return Student::query()->whereIn('id', $this->scope->childIds($user))
            ->where('school_class_id', $homework->school_class_id)
            ->when($homework->section_id, fn ($q, $id) => $q->where('section_id', $id))
            ->exists();
    }
}
