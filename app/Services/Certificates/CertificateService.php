<?php

namespace App\Services\Certificates;

use App\Models\AcademicSession;
use App\Models\Certificate;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SettingsService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CertificateService
{
    /**
     * @var array<string, string>
     */
    private const TYPE_PREFIXES = [
        Certificate::TYPE_TC => 'TC',
        Certificate::TYPE_BONAFIDE => 'BNF',
        Certificate::TYPE_ID_CARD => 'IDC',
        Certificate::TYPE_ADMISSION_LETTER => 'ADM',
    ];

    public function __construct(
        private SettingsService $settings,
        private AuditLogger $auditLogger,
    ) {}

    public function nextNumber(string $type): string
    {
        $prefix = self::TYPE_PREFIXES[$type] ?? strtoupper(substr($type, 0, 3));
        $session = $this->currentSession();
        $sessionName = $session?->name ?? now()->format('Y');
        $pattern = $prefix.'/'.$sessionName.'/%';

        $last = Certificate::query()
            ->where('type', $type)
            ->where('certificate_no', 'like', $pattern)
            ->orderByDesc('id')
            ->value('certificate_no');

        $nextSeq = 1;

        if ($last && preg_match('/\/(\d+)$/', $last, $matches)) {
            $nextSeq = (int) $matches[1] + 1;
        }

        return sprintf('%s/%s/%05d', $prefix, $sessionName, $nextSeq);
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    public function issue(
        Student $student,
        string $type,
        User $actor,
        ?string $purpose = null,
        ?array $payload = null,
    ): Certificate {
        $certificateNo = $this->nextNumber($type);
        $session = $this->currentSession();

        $certificate = Certificate::query()->create([
            'type' => $type,
            'certificate_no' => $certificateNo,
            'student_id' => $student->id,
            'academic_session_id' => $session?->id ?? $student->academic_session_id,
            'status' => Certificate::STATUS_ISSUED,
            'issued_on' => now()->toDateString(),
            'purpose' => $purpose,
            'payload' => $payload,
            'verify_token' => Str::random(40),
            'issued_by' => $actor->id,
        ]);

        $certificate->load(['student.schoolClass', 'student.section', 'academicSession']);
        $filePath = $this->renderAndStoreHtml($certificate);
        $certificate->update(['file_path' => $filePath]);

        $this->auditLogger->log('certificates', 'certificate.issue', $certificate);

        return $certificate->fresh(['student', 'issuer']);
    }

    public function cancel(Certificate $certificate, User $actor, string $reason): Certificate
    {
        $old = $certificate->only(['status', 'cancelled_at', 'cancel_reason']);

        $certificate->update([
            'status' => Certificate::STATUS_CANCELLED,
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
        ]);

        $this->auditLogger->log(
            'certificates',
            'certificate.cancel',
            $certificate,
            $old,
            $certificate->only(['status', 'cancelled_at', 'cancel_reason']),
            $reason,
        );

        return $certificate->fresh();
    }

    private function renderAndStoreHtml(Certificate $certificate): string
    {
        $template = 'certificates.templates.'.$certificate->type;
        if (! view()->exists($template)) {
            $template = 'certificates.templates.bonafide';
        }

        $verifyUrl = route('certificates.verify', ['token' => $certificate->verify_token], absolute: true);

        $html = view($template, [
            'certificate' => $certificate,
            'student' => $certificate->student,
            'schoolName' => $this->settings->schoolName(),
            'schoolNameHi' => $this->settings->schoolNameHi(),
            'verifyUrl' => $verifyUrl,
            'typeLabel' => Certificate::typeLabels()[$certificate->type] ?? $certificate->type,
        ])->render();

        $safeNo = str_replace(['/', '\\'], '-', $certificate->certificate_no);
        $relativeDir = 'uploads/certificates/'.$certificate->type;
        $relativePath = $relativeDir.'/'.$safeNo.'.html';

        $absoluteDir = public_path($relativeDir);
        File::ensureDirectoryExists($absoluteDir);
        File::put(public_path($relativePath), $html);

        return $relativePath;
    }

    private function currentSession(): ?AcademicSession
    {
        $bound = app()->bound('currentAcademicSession') ? app('currentAcademicSession') : null;

        return $bound instanceof AcademicSession
            ? $bound
            : AcademicSession::query()->current()->first();
    }
}
