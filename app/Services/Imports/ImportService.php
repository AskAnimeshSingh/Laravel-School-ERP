<?php

namespace App\Services\Imports;

use App\Models\AcademicSession;
use App\Models\Enquiry;
use App\Models\Enrollment;
use App\Models\FeeHead;
use App\Models\Guardian;
use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\AdmissionNumberService;
use App\Services\Staff\StaffService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class ImportService
{
    public const MODULE_STUDENTS = 'students';

    public const MODULE_ENQUIRIES = 'enquiries';

    public const MODULE_STAFF = 'staff';

    public const MODULE_FEE_HEADS = 'fee_heads';

    /**
     * @return list<string>
     */
    public function supportedModules(): array
    {
        return [
            self::MODULE_STUDENTS,
            self::MODULE_ENQUIRIES,
            self::MODULE_STAFF,
            self::MODULE_FEE_HEADS,
        ];
    }

    /**
     * @return list<string>
     */
    public function templateHeaders(string $module): array
    {
        return match ($module) {
            self::MODULE_STUDENTS => ['first_name', 'last_name', 'gender', 'school_class_code', 'section_name', 'guardian_name', 'guardian_mobile'],
            self::MODULE_ENQUIRIES => ['student_name', 'guardian_name', 'guardian_mobile', 'school_class_code'],
            self::MODULE_STAFF => ['first_name', 'last_name', 'designation', 'department', 'phone', 'email'],
            self::MODULE_FEE_HEADS => ['code', 'name_en', 'name_hi'],
            default => throw new RuntimeException('Unknown import module.'),
        };
    }

    public function upload(string $module, UploadedFile $file, User $user): ImportBatch
    {
        if (! in_array($module, $this->supportedModules(), true)) {
            throw new RuntimeException('Unsupported import module.');
        }

        $batch = ImportBatch::query()->create([
            'module' => $module,
            'source_name' => $file->getClientOriginalName(),
            'status' => ImportBatch::STATUS_UPLOADED,
            'is_dry_run' => true,
            'uploaded_by' => $user->id,
        ]);

        $relativeDir = 'uploads/imports/'.$batch->id;
        $absoluteDir = public_path($relativeDir);
        File::ensureDirectoryExists($absoluteDir);

        $filename = Str::uuid()->toString().'.csv';
        $file->move($absoluteDir, $filename);

        $batch->update([
            'file_path' => $relativeDir.'/'.$filename,
        ]);

        return $batch->fresh();
    }

    public function dryRun(ImportBatch $batch): ImportBatch
    {
        $rows = $this->parseCsv($batch);

        ImportRow::query()->where('import_batch_id', $batch->id)->delete();

        $valid = 0;
        $invalid = 0;

        foreach ($rows as $index => $payload) {
            $rowNumber = $index + 2;
            [$status, $error] = $this->validateRow($batch->module, $payload);

            if ($status === ImportRow::STATUS_VALID) {
                $valid++;
            } else {
                $invalid++;
            }

            ImportRow::query()->create([
                'import_batch_id' => $batch->id,
                'row_number' => $rowNumber,
                'payload' => $payload,
                'status' => $status,
                'error_message' => $error,
            ]);
        }

        $batch->update([
            'status' => ImportBatch::STATUS_DRY_RUN,
            'total_rows' => count($rows),
            'valid_rows' => $valid,
            'invalid_rows' => $invalid,
            'summary' => [
                'validated_at' => now()->toIso8601String(),
            ],
        ]);

        return $batch->fresh(['rows']);
    }

    public function commit(ImportBatch $batch, User $user): ImportBatch
    {
        if ($batch->status !== ImportBatch::STATUS_DRY_RUN) {
            throw new RuntimeException('Run dry-run validation before commit.');
        }

        $committed = 0;

        DB::transaction(function () use ($batch, $user, &$committed): void {
            $validRows = ImportRow::query()
                ->where('import_batch_id', $batch->id)
                ->where('status', ImportRow::STATUS_VALID)
                ->orderBy('row_number')
                ->get();

            foreach ($validRows as $row) {
                /** @var array<string, string> $payload */
                $payload = $row->payload ?? [];
                $this->commitRow($batch->module, $payload, $user);
                $row->update(['status' => ImportRow::STATUS_COMMITTED]);
                $committed++;
            }

            $batch->update([
                'status' => ImportBatch::STATUS_COMMITTED,
                'committed_rows' => $committed,
                'committed_at' => now(),
                'is_dry_run' => false,
            ]);
        });

        return $batch->fresh(['rows']);
    }

    /**
     * @return list<array<string, string>>
     */
    private function parseCsv(ImportBatch $batch): array
    {
        if (! $batch->file_path) {
            throw new RuntimeException('Import file is missing.');
        }

        $path = public_path($batch->file_path);

        if (! is_readable($path)) {
            throw new RuntimeException('Import file cannot be read.');
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('Failed to open import file.');
        }

        $headers = fgetcsv($handle);

        if ($headers === false || $headers === [null]) {
            fclose($handle);

            throw new RuntimeException('CSV file is empty.');
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $headers);
        $expected = $this->templateHeaders($batch->module);

        foreach ($expected as $column) {
            if (! in_array($column, $headers, true)) {
                fclose($handle);

                throw new RuntimeException("Missing column: {$column}");
            }
        }

        $rows = [];

        while (($data = fgetcsv($handle)) !== false) {
            if ($data === [null] || (count($data) === 1 && trim((string) $data[0]) === '')) {
                continue;
            }

            $assoc = [];

            foreach ($headers as $i => $header) {
                $assoc[$header] = trim((string) ($data[$i] ?? ''));
            }

            if ($this->rowIsEmpty($assoc)) {
                continue;
            }

            $rows[] = $assoc;
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @param  array<string, string>  $payload
     */
    private function rowIsEmpty(array $payload): bool
    {
        foreach ($payload as $value) {
            if ($value !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, string>  $payload
     * @return array{0: string, 1: ?string}
     */
    private function validateRow(string $module, array $payload): array
    {
        $errors = [];

        try {
            match ($module) {
                self::MODULE_STUDENTS => $this->validateStudentRow($payload, $errors),
                self::MODULE_ENQUIRIES => $this->validateEnquiryRow($payload, $errors),
                self::MODULE_STAFF => $this->validateStaffRow($payload, $errors),
                self::MODULE_FEE_HEADS => $this->validateFeeHeadRow($payload, $errors),
                default => $errors[] = 'Unknown module',
            };
        } catch (\Throwable $exception) {
            $errors[] = $exception->getMessage();
        }

        if ($errors !== []) {
            return [ImportRow::STATUS_INVALID, implode('; ', $errors)];
        }

        return [ImportRow::STATUS_VALID, null];
    }

    /**
     * @param  list<string>  $errors
     * @param  array<string, string>  $payload
     */
    private function validateStudentRow(array $payload, array &$errors): void
    {
        if ($payload['first_name'] === '') {
            $errors[] = 'first_name is required';
        }

        if ($payload['gender'] === '') {
            $errors[] = 'gender is required';
        }

        if ($payload['school_class_code'] === '') {
            $errors[] = 'school_class_code is required';
        } elseif (! SchoolClass::query()->where('code', $payload['school_class_code'])->exists()) {
            $errors[] = 'Unknown class code';
        }

        if ($payload['guardian_name'] === '' || $payload['guardian_mobile'] === '') {
            $errors[] = 'Guardian name and mobile required';
        }

        if ($payload['section_name'] !== '') {
            $class = SchoolClass::query()->where('code', $payload['school_class_code'])->first();

            if ($class) {
                $sessionId = (int) (AcademicSession::query()->current()->value('id') ?? 0);
                $exists = Section::query()
                    ->where('school_class_id', $class->id)
                    ->where('academic_session_id', $sessionId)
                    ->where('name', $payload['section_name'])
                    ->exists();

                if (! $exists) {
                    $errors[] = 'Section not found for class';
                }
            }
        }
    }

    /**
     * @param  list<string>  $errors
     * @param  array<string, string>  $payload
     */
    private function validateEnquiryRow(array $payload, array &$errors): void
    {
        foreach (['student_name', 'guardian_name', 'guardian_mobile', 'school_class_code'] as $field) {
            if (($payload[$field] ?? '') === '') {
                $errors[] = "{$field} is required";
            }
        }

        if (($payload['school_class_code'] ?? '') !== ''
            && ! SchoolClass::query()->where('code', $payload['school_class_code'])->exists()) {
            $errors[] = 'Unknown class code';
        }
    }

    /**
     * @param  list<string>  $errors
     * @param  array<string, string>  $payload
     */
    private function validateStaffRow(array $payload, array &$errors): void
    {
        foreach (['first_name', 'last_name', 'designation', 'department'] as $field) {
            if (($payload[$field] ?? '') === '') {
                $errors[] = "{$field} is required";
            }
        }

        if (($payload['email'] ?? '') !== '' && ! filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email';
        }
    }

    /**
     * @param  list<string>  $errors
     * @param  array<string, string>  $payload
     */
    private function validateFeeHeadRow(array $payload, array &$errors): void
    {
        foreach (['code', 'name_en', 'name_hi'] as $field) {
            if (($payload[$field] ?? '') === '') {
                $errors[] = "{$field} is required";
            }
        }

        if (FeeHead::query()->where('code', $payload['code'] ?? '')->exists()) {
            $errors[] = 'Fee head code already exists';
        }
    }

    /**
     * @param  array<string, string>  $payload
     */
    private function commitRow(string $module, array $payload, User $user): void
    {
        match ($module) {
            self::MODULE_STUDENTS => $this->commitStudent($payload, $user),
            self::MODULE_ENQUIRIES => $this->commitEnquiry($payload, $user),
            self::MODULE_STAFF => $this->commitStaff($payload, $user),
            self::MODULE_FEE_HEADS => $this->commitFeeHead($payload),
            default => throw new RuntimeException('Unknown module.'),
        };
    }

    /**
     * @param  array<string, string>  $payload
     */
    private function commitStudent(array $payload, User $user): void
    {
        $session = AcademicSession::query()->current()->firstOrFail();
        $class = SchoolClass::query()->where('code', $payload['school_class_code'])->firstOrFail();

        $sectionId = null;

        if ($payload['section_name'] !== '') {
            $sectionId = Section::query()
                ->where('school_class_id', $class->id)
                ->where('academic_session_id', $session->id)
                ->where('name', $payload['section_name'])
                ->value('id');
        }

        $admissionNumbers = app(AdmissionNumberService::class);

        $student = Student::query()->create([
            'admission_no' => $admissionNumbers->next($session),
            'first_name' => $payload['first_name'],
            'last_name' => $payload['last_name'] ?: null,
            'gender' => $payload['gender'],
            'admission_date' => now('Asia/Kolkata')->toDateString(),
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'section_id' => $sectionId,
            'status' => 'active',
        ]);

        Enrollment::query()->create([
            'student_id' => $student->id,
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'section_id' => $sectionId,
            'status' => 'active',
            'enrolled_on' => $student->admission_date,
        ]);

        $guardian = Guardian::query()->create([
            'name' => $payload['guardian_name'],
            'relation' => 'father',
            'mobile' => $payload['guardian_mobile'],
            'is_primary' => true,
        ]);

        $student->guardians()->attach($guardian->id, ['is_primary' => true]);
    }

    /**
     * @param  array<string, string>  $payload
     */
    private function commitEnquiry(array $payload, User $user): void
    {
        $session = AcademicSession::query()->current()->firstOrFail();
        $class = SchoolClass::query()->where('code', $payload['school_class_code'])->firstOrFail();
        $prefix = 'ENQ'.now('Asia/Kolkata')->format('ymd').'-';
        $count = Enquiry::query()->whereDate('created_at', now('Asia/Kolkata')->toDateString())->count() + 1;

        Enquiry::query()->create([
            'enquiry_no' => $prefix.str_pad((string) $count, 3, '0', STR_PAD_LEFT),
            'student_name' => $payload['student_name'],
            'academic_session_id' => $session->id,
            'school_class_id' => $class->id,
            'guardian_name' => $payload['guardian_name'],
            'guardian_mobile' => $payload['guardian_mobile'],
            'guardian_relation' => 'father',
            'status' => Enquiry::STATUS_NEW,
            'created_by' => $user->id,
        ]);
    }

    /**
     * @param  array<string, string>  $payload
     */
    private function commitStaff(array $payload, User $user): void
    {
        app(StaffService::class)->createDraft([
            'first_name' => $payload['first_name'],
            'last_name' => $payload['last_name'],
            'designation' => $payload['designation'],
            'department' => $payload['department'],
            'phone' => $payload['phone'] ?: null,
            'email' => $payload['email'] ?: null,
        ], $user);
    }

    /**
     * @param  array<string, string>  $payload
     */
    private function commitFeeHead(array $payload): void
    {
        FeeHead::query()->create([
            'code' => strtoupper($payload['code']),
            'name_en' => $payload['name_en'],
            'name_hi' => $payload['name_hi'],
            'is_active' => true,
            'sort_order' => (int) (FeeHead::query()->max('sort_order') ?? 0) + 10,
        ]);
    }
}
