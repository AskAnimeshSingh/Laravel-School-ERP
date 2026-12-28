<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\FeePayment;
use App\Models\Homework;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentCorrectionRequest;
use App\Models\StudentLeave;
use App\Models\TimetableSlot;
use App\Services\AccessScope;
use App\Services\AuditLogger;
use App\Services\FeeLedgerService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Everything a parent sees. Every record is looked up through their linked children. */
class PortalController extends Controller
{
    /** Details a parent may ask the school to change. */
    public const CORRECTABLE = [
        'first_name' => 'First name',
        'last_name' => 'Last name',
        'date_of_birth' => 'Date of birth',
        'address_line' => 'Address',
        'village_city' => 'Village / city',
        'emergency_contact_name' => 'Emergency contact name',
        'emergency_contact_mobile' => 'Emergency contact mobile',
    ];

    public function __construct(private AccessScope $scope) {}

    public function home(Request $request, FeeLedgerService $ledger): View
    {
        [$children, $child] = $this->child($request);
        $data = [];

        if ($child) {
            $month = StudentAttendance::query()->where('student_id', $child->id)
                ->whereDate('attendance_date', '>=', now('Asia/Kolkata')->startOfMonth()->toDateString())->get();
            $data = [
                'present' => $month->whereIn('status', ['present', 'late'])->count(),
                'marked' => $month->count(),
                'outstanding' => $ledger->studentLedger($child, $this->sessionId($request))['formatted']['outstanding'],
                'homework' => $this->homeworkFor($child)->take(3),
            ];
        }

        return view('portal.home', compact('children', 'child') + $data);
    }

    public function attendance(Request $request): View
    {
        [$children, $child] = $this->child($request);

        $rows = $child
            ? StudentAttendance::query()->where('student_id', $child->id)->where('academic_session_id', $this->sessionId($request))->orderByDesc('attendance_date')->get()
            : collect();

        return view('portal.attendance', compact('children', 'child', 'rows'));
    }

    public function fees(Request $request, FeeLedgerService $ledger): View
    {
        [$children, $child] = $this->child($request);
        $data = $child ? $ledger->studentLedger($child, $this->sessionId($request)) : null;

        return view('portal.fees', ['children' => $children, 'child' => $child, 'ledger' => $data]);
    }

    public function receipt(Request $request, FeePayment $payment, SettingsService $settings): View
    {
        abort_unless($this->scope->canSeeStudent($request->user(), (int) $payment->student_id) && $payment->receipt, 404);

        $payment->load(['receipt', 'student.schoolClass', 'student.section', 'allocations.feeInvoice.feeInstalment', 'recorder', 'academicSession']);

        return view('fees.receipt', ['payment' => $payment, 'schoolName' => $settings->schoolName()]);
    }

    public function results(Request $request): View
    {
        [$children, $child] = $this->child($request);

        $cards = $child
            ? ReportCard::query()->with('examination')->where('student_id', $child->id)->where('status', ReportCard::STATUS_PUBLISHED)->latest('published_at')->get()
            : collect();

        return view('portal.results', compact('children', 'child', 'cards'));
    }

    public function homework(Request $request): View
    {
        [$children, $child] = $this->child($request);
        $homeworks = $child ? $this->homeworkFor($child) : collect();

        return view('portal.homework', compact('children', 'child', 'homeworks'));
    }

    public function timetable(Request $request): View
    {
        [$children, $child] = $this->child($request);

        $slots = $child?->section_id
            ? TimetableSlot::query()->with(['subject', 'teacher'])->where('section_id', $child->section_id)->where('status', TimetableSlot::STATUS_PUBLISHED)->orderBy('day_of_week')->orderBy('period_number')->get()
            : collect();

        return view('portal.timetable', compact('children', 'child', 'slots'));
    }

    public function requests(Request $request): View
    {
        [$children, $child] = $this->child($request);

        return view('portal.requests', [
            'children' => $children,
            'child' => $child,
            'leaves' => $child ? StudentLeave::query()->where('student_id', $child->id)->latest()->get() : collect(),
            'corrections' => $child ? StudentCorrectionRequest::query()->where('student_id', $child->id)->latest()->get() : collect(),
            'fields' => self::CORRECTABLE,
        ]);
    }

    public function storeLeave(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'starts_on' => ['required', 'date', 'after_or_equal:today'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        abort_unless(in_array((int) $data['student_id'], $this->scope->childIds($request->user()), true), 403);

        $leave = StudentLeave::query()->create($data + ['status' => StudentLeave::PENDING, 'requested_by' => $request->user()->id]);
        $auditLogger->log('portal', 'leave.request', $leave);

        return back()->with('success', __('Leave request sent to the school.'));
    }

    public function storeCorrection(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'field_key' => ['required', 'in:'.implode(',', array_keys(self::CORRECTABLE))],
            'new_value' => ['required', 'string', 'max:255', ...($request->input('field_key') === 'date_of_birth' ? ['date', 'before:today'] : [])],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        abort_unless(in_array((int) $data['student_id'], $this->scope->childIds($request->user()), true), 403);

        $student = Student::query()->findOrFail($data['student_id']);
        $old = $student->getAttribute($data['field_key']);

        $correction = StudentCorrectionRequest::query()->create([
            'student_id' => $student->id,
            'field_key' => $data['field_key'],
            'old_value' => (string) ($old instanceof \DateTimeInterface ? $old->format('Y-m-d') : $old),
            'new_value' => $data['new_value'],
            'reason' => $data['reason'],
            'status' => StudentCorrectionRequest::STATUS_PENDING,
            'requires_management' => in_array($data['field_key'], config('students.management_sensitive_fields', []), true),
            'requested_by' => $request->user()->id,
        ]);
        $auditLogger->log('portal', 'correction.request', $correction);

        return back()->with('success', __('Request sent. The school will verify it before anything changes.'));
    }

    /**
     * @return array{0: Collection<int, Student>, 1: ?Student}
     */
    private function child(Request $request): array
    {
        $children = Student::query()->with(['schoolClass', 'section'])
            ->whereIn('id', $this->scope->childIds($request->user()))
            ->orderBy('first_name')->get();

        $wanted = $request->integer('child') ?: (int) $request->session()->get('portal_child');
        abort_if($request->integer('child') && ! $children->contains('id', $request->integer('child')), 403);

        $child = $children->firstWhere('id', $wanted) ?? $children->first();
        if ($child) {
            $request->session()->put('portal_child', $child->id);
        }

        return [$children, $child];
    }

    /**
     * @return Collection<int, Homework>
     */
    private function homeworkFor(Student $child): Collection
    {
        return Homework::query()
            ->with(['subject', 'attachments'])
            ->where('academic_session_id', $child->academic_session_id)
            ->where('school_class_id', $child->school_class_id)
            ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $child->section_id))
            ->where('status', Homework::STATUS_PUBLISHED)
            ->orderByDesc('due_on')
            ->get();
    }

    private function sessionId(Request $request): int
    {
        return (int) ($request->session()->get('academic_session_id') ?? AcademicSession::query()->current()->value('id'));
    }
}
