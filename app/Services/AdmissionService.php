<?php

namespace App\Services;

use App\Models\Enquiry;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdmissionService
{
    public function __construct(
        private AdmissionNumberService $admissionNumbers,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function admitDirect(array $payload, User $actor): Student
    {
        return DB::transaction(function () use ($payload, $actor): Student {
            $sessionId = (int) $payload['academic_session_id'];
            $classId = (int) $payload['school_class_id'];
            $sectionId = isset($payload['section_id']) ? (int) $payload['section_id'] : null;

            if ($sectionId) {
                $section = Section::query()->findOrFail($sectionId);
                if ((int) $section->school_class_id !== $classId || (int) $section->academic_session_id !== $sessionId) {
                    throw new \InvalidArgumentException('Selected section does not match class/session.');
                }
            }

            $nameParts = $this->resolveNameParts($payload);
            $admissionNo = $this->admissionNumbers->next();

            $student = Student::query()->create([
                'admission_no' => $admissionNo,
                'first_name' => $nameParts['first_name'],
                'middle_name' => $nameParts['middle_name'],
                'last_name' => $nameParts['last_name'],
                'date_of_birth' => $payload['date_of_birth'] ?? null,
                'gender' => $payload['gender'] ?? null,
                'blood_group' => $payload['blood_group'] ?? null,
                'religion' => $payload['religion'] ?? null,
                'category' => $payload['category'] ?? null,
                'aadhaar_last4' => $payload['aadhaar_last4'] ?? null,
                'admission_date' => $payload['admission_date'] ?? now('Asia/Kolkata')->toDateString(),
                'academic_session_id' => $sessionId,
                'school_class_id' => $classId,
                'section_id' => $sectionId,
                'previous_school' => $payload['previous_school'] ?? null,
                'address_line' => $payload['address_line'] ?? $payload['address'] ?? null,
                'village_city' => $payload['village_city'] ?? null,
                'district' => $payload['district'] ?? null,
                'state' => $payload['state'] ?? null,
                'pincode' => $payload['pincode'] ?? null,
                'emergency_contact_name' => $payload['emergency_contact_name'] ?? null,
                'emergency_contact_mobile' => $payload['emergency_contact_mobile'] ?? null,
                'emergency_contact_relation' => $payload['emergency_contact_relation'] ?? null,
                'photo_path' => $payload['photo_path'] ?? null,
                'status' => 'active',
            ]);

            Enrollment::query()->create([
                'student_id' => $student->id,
                'academic_session_id' => $sessionId,
                'school_class_id' => $classId,
                'section_id' => $sectionId,
                'status' => 'active',
                'enrolled_on' => $student->admission_date,
            ]);

            $guardian = Guardian::query()->create([
                'name' => $payload['guardian_name'] ?? 'Guardian',
                'relation' => $payload['guardian_relation'] ?? 'father',
                'mobile' => $payload['guardian_mobile'] ?? null,
                'email' => $payload['guardian_email'] ?? null,
                'address' => $payload['address'] ?? null,
                'is_primary' => true,
            ]);

            $student->guardians()->attach($guardian->id, ['is_primary' => true]);

            if (! empty($payload['create_parent_login'])) {
                $this->linkParentUser($guardian, $actor);
            }

            $this->auditLogger->log('admissions', 'admit_direct', $student, null, [
                'admission_no' => $student->admission_no,
            ]);

            return $student->fresh(['schoolClass', 'section', 'guardians']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function admitFromEnquiry(Enquiry $enquiry, array $payload, User $actor): Student
    {
        if ($enquiry->student_id) {
            throw new \RuntimeException('This enquiry is already admitted.');
        }

        return DB::transaction(function () use ($enquiry, $payload, $actor): Student {
            $sessionId = (int) ($payload['academic_session_id'] ?? $enquiry->academic_session_id);
            $classId = (int) ($payload['school_class_id'] ?? $enquiry->school_class_id);
            $sectionId = isset($payload['section_id']) ? (int) $payload['section_id'] : null;

            if ($sectionId) {
                $section = Section::query()->findOrFail($sectionId);
                if ((int) $section->school_class_id !== $classId || (int) $section->academic_session_id !== $sessionId) {
                    throw new \InvalidArgumentException('Selected section does not match class/session.');
                }
            }

            $nameParts = $this->resolveNameParts($payload, $enquiry);
            $admissionNo = $this->admissionNumbers->next();

            $student = Student::query()->create([
                'admission_no' => $admissionNo,
                'first_name' => $nameParts['first_name'],
                'middle_name' => $nameParts['middle_name'],
                'last_name' => $nameParts['last_name'],
                'date_of_birth' => $payload['date_of_birth'] ?? $enquiry->date_of_birth,
                'gender' => $payload['gender'] ?? $enquiry->gender,
                'blood_group' => $payload['blood_group'] ?? $enquiry->blood_group,
                'religion' => $payload['religion'] ?? $enquiry->religion,
                'category' => $payload['category'] ?? $enquiry->category,
                'aadhaar_last4' => $payload['aadhaar_last4'] ?? $enquiry->aadhaar_last4,
                'admission_date' => $payload['admission_date'] ?? now('Asia/Kolkata')->toDateString(),
                'academic_session_id' => $sessionId,
                'school_class_id' => $classId,
                'section_id' => $sectionId,
                'previous_school' => $payload['previous_school'] ?? $enquiry->previous_school,
                'address_line' => $payload['address_line'] ?? $payload['address'] ?? $enquiry->address,
                'village_city' => $payload['village_city'] ?? $enquiry->village_city,
                'district' => $payload['district'] ?? $enquiry->district,
                'state' => $payload['state'] ?? $enquiry->state,
                'pincode' => $payload['pincode'] ?? $enquiry->pincode,
                'emergency_contact_name' => $payload['emergency_contact_name'] ?? $enquiry->emergency_contact_name,
                'emergency_contact_mobile' => $payload['emergency_contact_mobile'] ?? $enquiry->emergency_contact_mobile,
                'emergency_contact_relation' => $payload['emergency_contact_relation'] ?? $enquiry->emergency_contact_relation,
                'photo_path' => $payload['photo_path'] ?? $enquiry->photo_path,
                'status' => 'active',
            ]);

            Enrollment::query()->create([
                'student_id' => $student->id,
                'academic_session_id' => $sessionId,
                'school_class_id' => $classId,
                'section_id' => $sectionId,
                'status' => 'active',
                'enrolled_on' => $student->admission_date,
            ]);

            $guardian = Guardian::query()->create([
                'name' => $payload['guardian_name'] ?? $enquiry->guardian_name ?? 'Guardian',
                'relation' => $payload['guardian_relation'] ?? $enquiry->guardian_relation ?? 'father',
                'mobile' => $payload['guardian_mobile'] ?? $enquiry->guardian_mobile,
                'email' => $payload['guardian_email'] ?? $enquiry->guardian_email,
                'address' => $payload['address'] ?? $enquiry->address,
                'is_primary' => true,
            ]);

            $student->guardians()->attach($guardian->id, ['is_primary' => true]);

            if (! empty($payload['create_parent_login'])) {
                $this->linkParentUser($guardian, $actor);
            }

            $enquiry->forceFill([
                'status' => Enquiry::STATUS_ADMITTED,
                'workflow_stage' => Enquiry::STAGE_ADMITTED,
                'student_id' => $student->id,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'academic_session_id' => $sessionId,
                'school_class_id' => $classId,
                'section_id' => $sectionId,
            ])->save();

            $this->auditLogger->log('admissions', 'admit', $student, null, [
                'admission_no' => $student->admission_no,
                'enquiry_no' => $enquiry->enquiry_no,
            ]);

            return $student->fresh(['schoolClass', 'section', 'guardians']);
        });
    }

    public function linkParentUser(Guardian $guardian, User $actor): User
    {
        if ($guardian->user_id) {
            return $guardian->user()->firstOrFail();
        }

        $roleId = Role::query()->where('code', 'parent')->value('id');
        $email = $guardian->email ?: $this->syntheticParentEmail($guardian);

        $existing = User::query()->with('role')->where('email', $email)->first();
        if ($existing && $existing->role && ! $existing->hasRole('parent')) {
            $email = $this->syntheticParentEmail($guardian);
        }

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $guardian->name,
                'phone' => $guardian->mobile,
                'role_id' => $roleId,
                // Unusable until the office issues a temporary password from User management.
                'password' => Hash::make(Str::random(40)),
                'must_change_password' => true,
                'is_active' => true,
                'locale' => 'en',
                'email_verified_at' => now(),
            ],
        );

        if (! $user->role_id) {
            $user->forceFill(['role_id' => $roleId])->save();
        }

        $guardian->forceFill(['user_id' => $user->id])->save();

        $this->auditLogger->log('admissions', 'parent_user_linked', $guardian, null, [
            'user_id' => $user->id,
            'by' => $actor->id,
        ]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{first_name: string, middle_name: ?string, last_name: ?string}
     */
    private function resolveNameParts(array $payload, ?Enquiry $enquiry = null): array
    {
        if (! empty($payload['first_name'])) {
            return [
                'first_name' => (string) $payload['first_name'],
                'middle_name' => $payload['middle_name'] ?? null,
                'last_name' => $payload['last_name'] ?? null,
            ];
        }

        if ($enquiry && filled($enquiry->first_name)) {
            return [
                'first_name' => $enquiry->first_name,
                'middle_name' => $enquiry->middle_name,
                'last_name' => $enquiry->last_name,
            ];
        }

        return $this->splitName((string) ($payload['student_name'] ?? $enquiry?->displayStudentName() ?? 'Student'));
    }

    /**
     * @return array{first_name: string, middle_name: ?string, last_name: ?string}
     */
    private function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];
        $first = array_shift($parts) ?: 'Student';
        $last = count($parts) ? array_pop($parts) : null;
        $middle = count($parts) ? implode(' ', $parts) : null;

        return [
            'first_name' => $first,
            'middle_name' => $middle,
            'last_name' => $last,
        ];
    }

    private function syntheticParentEmail(Guardian $guardian): string
    {
        $mobile = preg_replace('/\D+/', '', (string) $guardian->mobile) ?: Str::lower(Str::random(8));

        return 'parent.'.$mobile.'@school.test';
    }
}
