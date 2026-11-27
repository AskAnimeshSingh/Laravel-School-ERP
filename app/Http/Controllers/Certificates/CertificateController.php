<?php

namespace App\Http\Controllers\Certificates;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Student;
use App\Services\Certificates\CertificateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        $query = Certificate::query()
            ->with(['student:id,admission_no,first_name,middle_name,last_name', 'issuer:id,name'])
            ->orderByDesc('issued_on')
            ->orderByDesc('id');

        if ($type = $request->string('type')->toString()) {
            $query->where('type', $type);
        }

        if ($studentId = $request->integer('student_id')) {
            $query->where('student_id', $studentId);
        }

        return view('certificates.index', [
            'certificates' => $query->paginate(20)->withQueryString(),
            'types' => Certificate::typeLabels(),
            'canIssue' => $request->user()->hasPermission('certificates.issue'),
            'canCancel' => $request->user()->hasPermission('certificates.cancel'),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->hasPermission('certificates.issue'), 403);

        return view('certificates.create', [
            'types' => Certificate::typeLabels(),
            'students' => Student::query()->active()->orderBy('first_name')->limit(500)->get(),
            'selectedStudentId' => $request->integer('student_id') ?: null,
            'selectedType' => $request->string('type')->toString() ?: null,
        ]);
    }

    public function store(Request $request, CertificateService $certificates): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('certificates.issue'), 403);

        $data = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'type' => ['required', 'in:tc,bonafide,id_card,admission_letter'],
            'purpose' => ['nullable', 'string', 'max:500'],
        ]);

        $student = Student::query()->findOrFail($data['student_id']);

        $certificate = $certificates->issue(
            $student,
            $data['type'],
            $request->user(),
            $data['purpose'] ?? null,
        );

        return redirect()
            ->route('certificates.show', $certificate)
            ->with('success', 'Certificate issued: '.$certificate->certificate_no);
    }

    public function show(Certificate $certificate): View
    {
        $certificate->load(['student.schoolClass', 'student.section', 'issuer']);

        return view('certificates.show', [
            'certificate' => $certificate,
            'typeLabel' => Certificate::typeLabels()[$certificate->type] ?? $certificate->type,
            'canDownload' => $this->canDownloadCertificate(request(), $certificate),
            'canCancel' => request()->user()->hasPermission('certificates.cancel') && ! $certificate->isCancelled(),
        ]);
    }

    public function download(Request $request, Certificate $certificate): StreamedResponse|Response
    {
        abort_unless($this->canDownloadCertificate($request, $certificate), 403);

        if (! $certificate->file_path || ! File::isFile(public_path($certificate->file_path))) {
            abort(404, 'Certificate file not found.');
        }

        $filename = str_replace(['/', '\\'], '-', $certificate->certificate_no).'.html';

        return response()->file(public_path($certificate->file_path), [
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function cancel(Request $request, Certificate $certificate, CertificateService $certificates): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('certificates.cancel'), 403);
        abort_if($certificate->isCancelled(), 422, 'Certificate already cancelled.');

        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'max:1000'],
        ]);

        $certificates->cancel($certificate, $request->user(), $data['cancel_reason']);

        return back()->with('success', 'Certificate cancelled.');
    }

    private function canDownloadCertificate(Request $request, Certificate $certificate): bool
    {
        $user = $request->user();

        if ($user->isManagement()) {
            return true;
        }

        if ($user->hasPermission('certificates.view') || $user->hasPermission('certificates.issue')) {
            return true;
        }

        return $certificate->issued_by === $user->id;
    }
}
