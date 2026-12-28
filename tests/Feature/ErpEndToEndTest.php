<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\ApprovalRequest;
use App\Models\DashboardWidget;
use App\Models\Enquiry;
use App\Models\Examination;
use App\Models\ExamSubject;
use App\Models\FeeAdjustment;
use App\Models\FeeHead;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\FeePlan;
use App\Models\Homework;
use App\Models\Refund;
use App\Models\ReportCard;
use App\Models\ReportDefinition;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentFeeAccount;
use App\Models\StudentLeave;
use App\Models\Subject;
use App\Models\User;
use App\Services\Reports\ReportCatalogService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * One family's year, driven through the real routes by the real roles:
 * enquiry, admission, fees, waiver, refund, attendance, homework, exam and portal.
 */
class ErpEndToEndTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, User> */
    private array $users = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        foreach (['management_1', 'management_2', 'principal', 'it', 'accountant', 'office', 'teacher'] as $role) {
            $this->users[$role] = User::factory()->role($role)->create();
        }
    }

    public function test_lead_to_admission_to_fees_to_results(): void
    {
        $session = AcademicSession::query()->current()->firstOrFail();
        $section = Section::query()->where('academic_session_id', $session->id)->firstOrFail();
        $classId = (int) $section->school_class_id;

        // --- Fee plan: accounts prepares, management approves. ---
        $head = FeeHead::query()->where('code', 'TUITION')->firstOrFail();
        FeePlan::query()->where('school_class_id', $classId)->update(['status' => FeePlan::STATUS_ARCHIVED]);
        $this->act('accountant')->post(route('fees.plans.store'), [
            'academic_session_id' => $session->id,
            'school_class_id' => $classId,
            'name' => 'E2E plan',
            'late_fee_type' => 'none',
            'amounts' => [$head->id => 6000],
        ])->assertSessionHasNoErrors();
        $plan = FeePlan::query()->where('name', 'E2E plan')->firstOrFail();
        $this->act('accountant')->post(route('fees.plans.submit', $plan))->assertSessionMissing('error');
        $publish = ApprovalRequest::query()->where('type', ApprovalRequest::TYPE_FEE_STRUCTURE_PUBLISH)->latest('id')->firstOrFail();
        $this->act('accountant')->post(route('approvals.approve', $publish))->assertSessionHas('error');
        $this->act('management_1')->post(route('approvals.approve', $publish))->assertSessionMissing('error');
        $this->assertSame(FeePlan::STATUS_PUBLISHED, $plan->fresh()->status);

        // --- Lead to admission. ---
        $this->act('office')->post(route('enquiries.store'), ['source' => 'walk-in', 'academic_session_id' => $session->id])->assertSessionHasNoErrors();
        $enquiry = Enquiry::query()->latest('id')->firstOrFail();
        $step = fn (int $n, array $data) => $this->act('office')->post(route('enquiries.application.step', [$enquiry, $n]), $data)->assertSessionHasNoErrors();
        $step(2, ['first_name' => 'Kavya', 'last_name' => 'Tripathi', 'date_of_birth' => '2017-06-10', 'gender' => 'female']);
        $step(3, ['guardian_name' => 'Ramesh Tripathi', 'guardian_mobile' => '9800011111', 'guardian_relation' => 'father', 'emergency_contact_name' => 'Sita', 'emergency_contact_mobile' => '9800022222', 'emergency_contact_relation' => 'mother']);
        $step(4, ['academic_session_id' => $session->id, 'school_class_id' => $classId, 'section_id' => $section->id, 'address' => 'Ramnagar']);
        $step(5, ['birth_certificate' => UploadedFile::fake()->create('birth.pdf', 40, 'application/pdf')]);
        $step(6, ['confirm_submit' => '1', 'force_create' => '1']);

        $this->act('principal')->post(route('enquiries.approve', $enquiry->fresh()))->assertStatus(422);
        $this->act('office')->post(route('enquiries.office-check', $enquiry))->assertRedirect();
        $this->act('office')->post(route('enquiries.verify-documents', $enquiry))->assertRedirect();
        $this->act('principal')->post(route('enquiries.approve', $enquiry->fresh()))->assertRedirect();
        $this->act('principal')->post(route('admissions.store', $enquiry->fresh()), [])->assertSessionHasNoErrors();

        $student = Student::query()->where('first_name', 'Kavya')->firstOrFail();
        $this->assertNotEmpty($student->admission_no);
        $this->assertSame(1, $student->enrollments()->count());
        $account = StudentFeeAccount::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertEquals(6000, FeeInvoice::query()->where('student_id', $student->id)->sum('outstanding_amount'));

        // --- Parent sign-in and isolation. ---
        $guardian = $student->guardians()->firstOrFail();
        $password = $this->act('office')->post(route('students.guardians.login', [$student, $guardian]))->assertSessionHas('temporary_password');
        $parent = $guardian->fresh()->user;
        $this->assertTrue($parent->must_change_password);
        $this->actingAs($parent)->get(route('portal.home'))->assertRedirect(route('password.edit'));
        $parent->forceFill(['must_change_password' => false])->save();

        $stranger = Student::factory()->create(['section_id' => null]);
        foreach (['portal.home', 'portal.attendance', 'portal.fees', 'portal.results', 'portal.homework', 'portal.timetable', 'portal.requests', 'communication.notices.index', 'communication.complaints.index', 'communication.complaints.create', 'notifications.index'] as $name) {
            $this->actingAs($parent)->get(route($name))->assertOk();
        }
        $this->actingAs($parent)->get(route('portal.fees', ['child' => $stranger->id]))->assertForbidden();
        foreach ([route('students.index'), route('students.show', $stranger), route('fees.ledger.show', $stranger), route('fees.reports.export'), route('attendance.reports'), route('dashboard').'/../search?q=a'] as $url) {
            $this->assertContains($this->actingAs($parent)->get($url)->status(), [403, 404]);
        }
        $this->actingAs($parent)->getJson(route('api.widgets.show', 'kpi.dues'))->assertForbidden();

        // --- Collect, receipt, reversal control, day close. ---
        $this->act('accountant')->post(route('fees.collect.store'), ['student_fee_account_id' => $account->id, 'amount' => 3000, 'mode' => 'cash', 'paid_on' => now('Asia/Kolkata')->toDateString()])->assertSessionMissing('error');
        $payment = FeePayment::query()->where('student_id', $student->id)->firstOrFail();
        $this->act('accountant')->get(route('fees.payments.receipt', $payment))->assertOk()->assertSee($payment->receipt->receipt_no);
        $this->actingAs($parent)->get(route('portal.receipt', $payment))->assertOk();
        $this->act('accountant')->post(route('fees.payments.reverse', $payment), ['reason' => 'test'])->assertSessionHas('success');
        $this->assertTrue($payment->fresh()->isPosted(), 'Accounts alone must not reverse a receipt.');
        $reversal = ApprovalRequest::query()->where('type', ApprovalRequest::TYPE_PAYMENT_REVERSAL)->firstOrFail();
        $this->act('management_1')->post(route('approvals.reject', $reversal), ['note' => 'No'])->assertSessionMissing('error');

        // --- Waiver: rejected leaves dues alone; approved shows separately. ---
        $this->act('accountant')->post(route('fees.waivers.store'), ['student_fee_account_id' => $account->id, 'amount' => 500, 'reason' => 'Sibling'])->assertSessionMissing('error');
        $waiver = FeeAdjustment::query()->where('student_id', $student->id)->latest('id')->firstOrFail();
        $approval = $waiver->approvalRequest;
        $this->act('principal')->post(route('fees.waivers.recommend', $approval))->assertSessionMissing('error');
        $this->act('principal')->post(route('approvals.approve', $approval))->assertSessionHas('error');
        $this->act('management_2')->post(route('approvals.approve', $approval))->assertSessionMissing('error');
        $this->assertEquals(500, FeeInvoice::query()->where('student_id', $student->id)->sum('waived_amount'));
        $this->assertEquals(2500, FeeInvoice::query()->where('student_id', $student->id)->sum('outstanding_amount'));

        // --- Refund: capped, executed once, dues restored. ---
        $refund = ['fee_payment_id' => $payment->id, 'amount' => 1000, 'type' => 'other', 'reason' => 'Paid extra'];
        $this->act('accountant')->post(route('accounts.refunds.store'), $refund)->assertSessionMissing('error');
        $row = Refund::query()->latest('id')->firstOrFail();
        $this->act('accountant')->post(route('approvals.approve', $row->approvalRequest))->assertSessionHas('error');
        $this->act('management_1')->post(route('approvals.approve', $row->approvalRequest))->assertSessionMissing('error');
        $this->act('accountant')->post(route('accounts.refunds.execute', $row), ['execution_reference' => 'CASH-1', 'reference' => 'CASH-1']);
        $this->assertSame(Refund::STATUS_EXECUTED, $row->fresh()->status);
        $this->assertEquals(3500, FeeInvoice::query()->where('student_id', $student->id)->sum('outstanding_amount'));
        $this->act('accountant')->post(route('accounts.refunds.store'), ['amount' => 2500] + $refund)->assertSessionHas('error');
        $this->act('management_1')->post(route('fees.payments.reverse', $payment), ['reason' => 'x'])->assertSessionHas('error');

        $this->act('accountant')->post(route('fees.closing.store'), [])->assertSessionMissing('error');
        $this->act('accountant')->post(route('fees.collect.store'), ['student_fee_account_id' => $account->id, 'amount' => 10, 'mode' => 'cash', 'paid_on' => now('Asia/Kolkata')->toDateString()])->assertSessionHas('error');

        // --- Teacher allocation, attendance, homework. ---
        $teacher = $this->users['teacher'];
        $this->act('teacher')->get(route('students.show', $student))->assertForbidden();
        $this->act('principal')->post(route('classes.allocations.store'), ['section_id' => $section->id, 'user_id' => $teacher->id, 'is_class_teacher' => 1])->assertSessionMissing('error');
        $this->act('teacher')->get(route('students.show', $student))->assertOk();
        $this->act('teacher')->get(route('fees.ledger.show', $student))->assertForbidden();

        $this->actingAs($parent)->post(route('portal.leave.store'), ['student_id' => $student->id, 'starts_on' => now()->addDay()->toDateString(), 'ends_on' => now()->addDay()->toDateString(), 'reason' => 'Family function'])->assertSessionHasNoErrors();
        $this->act('teacher')->post(route('attendance.leaves.decide', StudentLeave::query()->firstOrFail()), ['decision' => 'approved'])->assertSessionMissing('error');

        $this->act('teacher')->post(route('attendance.store'), ['section_id' => $section->id, 'date' => now('Asia/Kolkata')->toDateString(), 'rows' => [['student_id' => $student->id, 'status' => 'absent']]])->assertSessionMissing('error');
        $this->act('teacher')->post(route('attendance.store'), ['section_id' => $section->id, 'date' => now('Asia/Kolkata')->toDateString(), 'rows' => [['student_id' => $stranger->id, 'status' => 'absent']]])->assertSessionHas('error');
        $this->assertSame('absent', StudentAttendance::query()->where('student_id', $student->id)->value('status'));
        $this->assertGreaterThan(0, $parent->notifications()->count(), 'The parent is told about the absence.');

        $subject = Subject::query()->firstOrFail();
        $this->act('teacher')->post(route('homework.store'), ['school_class_id' => $classId, 'section_id' => $section->id, 'subject_id' => $subject->id, 'title' => 'Read chapter 1', 'due_on' => now()->addDays(2)->toDateString()])->assertSessionHasNoErrors();
        $homework = Homework::query()->latest('id')->firstOrFail();
        $this->act('teacher')->post(route('homework.publish', $homework))->assertSessionMissing('error');
        $this->actingAs($parent)->get(route('portal.homework'))->assertSee('Read chapter 1');

        // --- Exam: marks checked, approved by principal, published, corrected. ---
        $this->act('principal')->post(route('exams.store'), ['name' => 'Half yearly'])->assertSessionHasNoErrors();
        $exam = Examination::query()->where('name', 'Half yearly')->firstOrFail();
        $this->act('principal')->post(route('exams.subjects.store', $exam), ['subject_id' => $subject->id, 'school_class_id' => $classId, 'max_marks' => 50, 'pass_marks' => 17])->assertSessionMissing('error');
        $paper = ExamSubject::query()->where('examination_id', $exam->id)->firstOrFail();
        $marks = fn (int $value) => ['section_id' => $section->id, 'marks' => [$student->id => ['marks_obtained' => $value]]];
        $this->act('teacher')->post(route('exams.marks.store', $paper), $marks(999))->assertSessionHas('error');
        $this->app['session']->forget('error');
        $this->act('teacher')->post(route('exams.marks.store', $paper), $marks(41))->assertSessionMissing('error');
        $this->act('principal')->post(route('exams.publish', $exam))->assertSessionHas('error');
        $this->act('teacher')->post(route('exams.marks.submit', $paper), ['section_id' => $section->id])->assertSessionMissing('error');
        $this->act('teacher')->post(route('exams.marks.approve', $paper))->assertForbidden();
        $this->act('principal')->post(route('exams.marks.approve', $paper))->assertSessionMissing('error');
        $this->act('principal')->post(route('exams.publish', $exam))->assertSessionMissing('error');
        $card = ReportCard::query()->where('student_id', $student->id)->firstOrFail();
        $this->actingAs($parent)->get(route('portal.results'))->assertSee('Half yearly');
        $this->actingAs($parent)->get('/'.$card->pdf_path)->assertOk();
        $this->actingAs(User::factory()->role('parent')->create())->get('/'.$card->pdf_path)->assertForbidden();

        // --- Staff onboarding with a sign-in. ---
        $this->act('office')->post(route('staff.profiles.store'), ['first_name' => 'Zoravar', 'designation' => 'Teacher'])->assertSessionHasNoErrors();
        $staff = Staff::query()->where('first_name', 'Zoravar')->firstOrFail();
        $this->act('office')->post(route('staff.profiles.submit', $staff));
        $this->act('principal')->post(route('staff.profiles.verify', $staff));
        $this->act('management_1')->post(route('staff.profiles.approve', $staff))->assertRedirect();
        $this->assertSame('appointed', $staff->fresh()->status);
        $this->act('it')->post(route('staff.profiles.login', $staff), ['email' => 'meena@school.test', 'role' => 'teacher'])->assertSessionHas('temporary_password');
        $this->assertNotNull($staff->fresh()->user_id);

        // --- Every report builds, in both formats. ---
        app(ReportCatalogService::class)->ensureDefaults();
        foreach (ReportDefinition::query()->pluck('key') as $key) {
            $this->act('management_1')->get(route('reports.export', $key))->assertOk();
            $this->act('management_1')->get(route('reports.export', [$key, 'format' => 'print']))->assertOk();
        }

        $this->assertNotNull(DashboardWidget::query()->first());

        $this->assertDetailScreensOpen(['student' => $student->id, 'exam' => $exam->id, 'examSubject' => $paper->id, 'staff' => $staff->id, 'refund' => $row->id, 'payment' => $payment->id, 'plan' => $plan->id, 'reportCard' => $card->id, 'homework' => $homework->id, 'enquiry' => $enquiry->id, 'approvalRequest' => $approval->id], $section->id);
    }

    public function test_every_screen_opens_for_management_and_no_screen_errors_for_other_roles(): void
    {
        $skip = ['logout', 'login', 'files.show', 'reports.export', 'imports.templates', 'exams.report-cards.download', 'certificates.download', 'staff.payroll.payslip.download', 'sw.js'];
        $failures = [];

        foreach (app('router')->getRoutes() as $route) {
            $name = (string) $route->getName();
            if (! in_array('GET', $route->methods(), true) || $route->parameterNames() !== [] || $name === '' || in_array($name, $skip, true) || str_starts_with($name, 'website.') || str_starts_with($name, 'storage.')) {
                continue;
            }

            foreach ($this->users as $role => $user) {
                $status = $this->actingAs($user)->get('/'.ltrim($route->uri(), '/'))->baseResponse->getStatusCode();
                $allowed = $role === 'management_1' ? [200, 302] : [200, 302, 403, 404];
                // Screens that need a query string answer with a validation redirect.
                if (! in_array($status, $allowed, true) && ! ($name === 'attendance.mark' && in_array($status, [302, 422], true))) {
                    $failures[] = "{$role} {$name} {$status}";
                }
            }
        }

        $this->assertSame([], $failures);
    }

    /**
     * Opens every detail and edit screen with a real record, so a broken view cannot hide.
     *
     * @param  array<string, int>  $ids
     */
    private function assertDetailScreensOpen(array $ids, int $sectionId): void
    {
        $post = fn (string $name, array $data) => $this->act('management_1')->post(route($name), $data)->assertSessionHasNoErrors();
        $post('communication.notices.store', ['title' => 'Holiday', 'body' => 'School closed', 'audience' => 'all']);
        $post('communication.complaints.store', ['subject' => 'Water', 'body' => 'Cooler broken']);
        $post('holidays.store', ['name_en' => 'Diwali', 'name' => 'Diwali', 'title' => 'Diwali', 'holiday_date' => now()->addMonth()->toDateString(), 'date' => now()->addMonth()->toDateString(), 'starts_on' => now()->addMonth()->toDateString(), 'type' => 'school', 'holiday_type' => 'school']);
        $post('accounts.purchases.store', ['title' => 'Chairs', 'estimated_amount' => 500, 'quote_amount' => 500, 'vendor_name' => 'Sharma Traders']);
        $post('certificates.store', ['type' => 'bonafide', 'student_id' => $ids['student'], 'purpose' => 'Bank account']);
        $post('staff.payroll.run', ['year' => now()->year, 'month' => now()->month]);

        $failures = [];
        foreach (app('router')->getRoutes() as $route) {
            $name = (string) $route->getName();
            if (! in_array('GET', $route->methods(), true) || $route->parameterNames() === [] || str_starts_with($name, 'website.') || str_starts_with($name, 'storage.') || in_array($name, ['files.show', 'reports.export'], true) || str_starts_with($route->uri(), 'admin/website')) {
                continue;
            }

            $parameters = [];
            foreach ($route->signatureParameters(['subClass' => Model::class]) as $parameter) {
                $class = $parameter->getType()->getName();
                $key = $parameter->getName();
                $id = $ids[$key] ?? $class::query()->value((new $class)->getKeyName());
                if ($id === null) {
                    continue 2;
                }
                $parameters[$key] = $id;
            }
            if (count($parameters) !== count($route->parameterNames())) {
                continue;
            }

            $url = '/'.$route->uri();
            foreach ($route->parameterNames() as $parameterName) {
                $url = str_replace(['{'.$parameterName.'}', '{'.$parameterName.'?}'], (string) ($parameters[$parameterName] ?? array_shift($parameters)), $url);
            }
            if ($name === 'exams.marks.edit') {
                $url .= '?section_id='.$sectionId;
            }

            $status = $this->act('management_1')->get($url)->baseResponse->getStatusCode();
            if ($status >= 500) {
                $failures[] = "{$name} {$url} {$status}";
            }
        }

        $this->assertSame([], $failures);
    }

    private function act(string $role): self
    {
        return $this->actingAs($this->users[$role]);
    }
}
