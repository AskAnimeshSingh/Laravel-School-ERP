<?php

namespace App\Http\Controllers\Students;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Enquiry;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Services\EnquiryApplicationService;
use App\Services\FeeEstimateService;
use App\Services\StudentDuplicateDetector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function index(Request $request): View
    {
        $enquiries = Enquiry::query()
            ->with(['schoolClass', 'academicSession', 'creator'])
            ->when($request->string('status')->toString(), fn ($q, $status) => $q->where('status', $status))
            ->when($request->string('workflow_stage')->toString(), fn ($q, $stage) => $q->where('workflow_stage', $stage))
            ->when($request->string('q')->toString(), function ($q, $term): void {
                $q->where(function ($inner) use ($term): void {
                    $inner->where('student_name', 'like', "%{$term}%")
                        ->orWhere('first_name', 'like', "%{$term}%")
                        ->orWhere('enquiry_no', 'like', "%{$term}%")
                        ->orWhere('guardian_mobile', 'like', "%{$term}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('enquiries.index', compact('enquiries'));
    }

    public function create(Request $request): View
    {
        $step = max(1, min(1, (int) $request->integer('step', 1)));

        return view('enquiries.create', [
            'step' => $step,
            'sessions' => AcademicSession::query()->orderByDesc('starts_on')->get(),
        ]);
    }

    public function store(Request $request, EnquiryApplicationService $applications): RedirectResponse
    {
        $data = $request->validate($applications->rulesForStep(1));

        $enquiry = $applications->createDraft($data, $request->user());

        return redirect()
            ->route('enquiries.application', ['enquiry' => $enquiry, 'step' => 2])
            ->with('success', 'Draft enquiry '.$enquiry->enquiry_no.' created. Continue the application.');
    }

    public function application(Request $request, Enquiry $enquiry, FeeEstimateService $estimates): View|RedirectResponse
    {
        if ($enquiry->application_step < 2 && $enquiry->workflow_stage === Enquiry::STAGE_ENQUIRY) {
            return redirect()->route('enquiries.application', ['enquiry' => $enquiry, 'step' => 2]);
        }

        $step = max(2, min(6, (int) $request->integer('step', max(2, (int) $enquiry->application_step))));

        $enquiry->load(['academicSession', 'schoolClass', 'section', 'documents']);

        $sections = Section::query()
            ->with('schoolClass')
            ->orderBy('academic_session_id')
            ->orderBy('school_class_id')
            ->orderBy('name')
            ->get();

        $duplicates = collect();
        if ($step === 6) {
            $detector = app(StudentDuplicateDetector::class);
            $duplicates = $detector
                ->findStudents($enquiry->displayStudentName(), $enquiry->date_of_birth?->format('Y-m-d'), $enquiry->guardian_mobile)
                ->merge($detector->findEnquiries($enquiry->displayStudentName(), $enquiry->date_of_birth?->format('Y-m-d'), $enquiry->guardian_mobile, $enquiry->id));
        }

        $estimate = null;
        if ($step === 4) {
            $classId = (int) old('school_class_id', $enquiry->school_class_id);
            $sessionId = (int) old('academic_session_id', $enquiry->academic_session_id);
            if ($classId && $sessionId) {
                $estimate = $estimates->forClassAndSession($classId, $sessionId);
            }
        }

        return view('enquiries.application', [
            'enquiry' => $enquiry,
            'step' => $step,
            'sessions' => AcademicSession::query()->orderByDesc('starts_on')->get(),
            'classes' => SchoolClass::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'sections' => $sections,
            'duplicates' => $duplicates,
            'estimate' => $estimate,
        ]);
    }

    public function saveApplicationStep(Request $request, Enquiry $enquiry, int $step, EnquiryApplicationService $applications): RedirectResponse
    {
        $step = max(2, min(6, $step));

        try {
            $applications->saveStep($enquiry, $step, $request, $request->user());
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        }

        if ($step === 6) {
            return redirect()
                ->route('enquiries.show', $enquiry)
                ->with('success', 'Application submitted for office review.');
        }

        return redirect()
            ->route('enquiries.application', ['enquiry' => $enquiry, 'step' => $step + 1])
            ->with('success', 'Step '.$step.' saved.');
    }

    public function show(Enquiry $enquiry): View
    {
        $enquiry->load([
            'schoolClass',
            'section',
            'academicSession',
            'creator',
            'reviewer',
            'officeChecker',
            'documentsVerifier',
            'student',
            'documents.uploader',
        ]);

        $sections = $enquiry->school_class_id
            ? Section::query()
                ->where('school_class_id', $enquiry->school_class_id)
                ->where('academic_session_id', $enquiry->academic_session_id)
                ->orderBy('name')
                ->get()
            : collect();

        $estimate = $enquiry->fee_estimate_snapshot;
        if (! $estimate && $enquiry->school_class_id && $enquiry->academic_session_id) {
            $estimate = app(FeeEstimateService::class)->forClassAndSession(
                (int) $enquiry->school_class_id,
                (int) $enquiry->academic_session_id,
            );
        }

        return view('enquiries.show', [
            'enquiry' => $enquiry,
            'sections' => $sections,
            'timeline' => $enquiry->workflowTimeline(),
            'estimate' => $estimate,
        ]);
    }

    public function officeCheck(Enquiry $enquiry, EnquiryApplicationService $applications): RedirectResponse
    {
        $applications->officeCheck($enquiry, request()->user());

        return back()->with('success', 'Office verification recorded.');
    }

    public function verifyDocuments(Enquiry $enquiry, EnquiryApplicationService $applications): RedirectResponse
    {
        $applications->verifyDocuments($enquiry, request()->user());

        return back()->with('success', 'Documents marked verified.');
    }

    public function principalReview(Enquiry $enquiry, EnquiryApplicationService $applications): RedirectResponse
    {
        $applications->moveToPrincipalReview($enquiry, request()->user());

        return back()->with('success', 'Moved to principal review.');
    }

    public function waitingList(Request $request, Enquiry $enquiry, EnquiryApplicationService $applications): RedirectResponse
    {
        $data = $request->validate(['decision_notes' => ['nullable', 'string', 'max:500']]);
        $applications->moveWaitingList($enquiry, $request->user(), $data['decision_notes'] ?? null);

        return back()->with('success', 'Application placed on waiting list.');
    }

    public function approve(Request $request, Enquiry $enquiry, EnquiryApplicationService $applications): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyPermission('admissions.approve') || $request->user()?->isManagement(), 403);

        $data = $request->validate(['decision_notes' => ['nullable', 'string', 'max:500']]);
        $applications->approve($enquiry, $request->user(), $data['decision_notes'] ?? null);

        return back()->with('success', 'Application approved. Ready for admission.');
    }

    public function reject(Request $request, Enquiry $enquiry, EnquiryApplicationService $applications): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyPermission('admissions.approve') || $request->user()?->isManagement(), 403);

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $applications->reject($enquiry, $request->user(), $data['rejection_reason']);

        return back()->with('success', 'Application rejected and kept in history.');
    }

    public function admitOverride(Request $request, Enquiry $enquiry, EnquiryApplicationService $applications): RedirectResponse
    {
        abort_unless($request->user()?->isManagement(), 403);

        $data = $request->validate([
            'section_id' => ['nullable', 'exists:sections,id'],
            'create_parent_login' => ['nullable', 'boolean'],
        ]);

        $student = $applications->admit($enquiry, $data, $request->user());

        return redirect()
            ->route('students.show', $student)
            ->with('success', 'Management override: admitted '.$student->admission_no);
    }
}
