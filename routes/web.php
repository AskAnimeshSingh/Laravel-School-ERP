<?php

use App\Http\Controllers\Academic\AcademicSessionController;
use App\Http\Controllers\Academic\ClassController;
use App\Http\Controllers\Academic\HomeworkController;
use App\Http\Controllers\Academic\SectionController;
use App\Http\Controllers\Academic\SubjectController;
use App\Http\Controllers\Academic\TeacherAllocationController;
use App\Http\Controllers\Academic\TimetableController;
use App\Http\Controllers\Accounts\AccountsDashboardController;
use App\Http\Controllers\Accounts\ExpenseController;
use App\Http\Controllers\Accounts\PurchaseRequestController;
use App\Http\Controllers\Accounts\RefundController;
use App\Http\Controllers\Accounts\ReimbursementController;
use App\Http\Controllers\Accounts\VendorController;
use App\Http\Controllers\Activity\ActivityMonitorController;
use App\Http\Controllers\Api\DashboardWidgetController;
use App\Http\Controllers\Api\GlobalSearchController;
use App\Http\Controllers\Approvals\ApprovalController;
use App\Http\Controllers\Attendance\AttendanceController;
use App\Http\Controllers\Attendance\AttendanceCorrectionController;
use App\Http\Controllers\Attendance\AttendanceReportController;
use App\Http\Controllers\Attendance\StudentLeaveController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Certificates\CertificateController;
use App\Http\Controllers\Certificates\CertificateVerifyController;
use App\Http\Controllers\Communication\AlertRuleController;
use App\Http\Controllers\Communication\CommunicationDashboardController;
use App\Http\Controllers\Communication\ComplaintController;
use App\Http\Controllers\Communication\MessageDispatchController;
use App\Http\Controllers\Communication\NoticeController;
use App\Http\Controllers\Communication\NotificationInboxController;
use App\Http\Controllers\Communication\NotificationTemplateController;
use App\Http\Controllers\Communication\WhatsAppBridgeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Exams\ExamController;
use App\Http\Controllers\Exams\MarksController;
use App\Http\Controllers\Exams\ReportCardController;
use App\Http\Controllers\Fees\FeeCollectController;
use App\Http\Controllers\Fees\FeeDashboardController;
use App\Http\Controllers\Fees\FeeEstimateController;
use App\Http\Controllers\Fees\FeeHeadController;
use App\Http\Controllers\Fees\FeeLedgerController;
use App\Http\Controllers\Fees\FeePlanController;
use App\Http\Controllers\Fees\FeeReportController;
use App\Http\Controllers\Fees\FeeWaiverController;
use App\Http\Controllers\Health\BugReportController;
use App\Http\Controllers\Health\HealthMonitorController;
use App\Http\Controllers\Holidays\HolidayController;
use App\Http\Controllers\Imports\ImportCenterController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\Pwa\ManifestController;
use App\Http\Controllers\Reports\AnalyticsController;
use App\Http\Controllers\Reports\ReportExportController;
use App\Http\Controllers\Reports\ReportsHubController;
use App\Http\Controllers\SessionSwitchController;
use App\Http\Controllers\Settings\SchoolSettingsController;
use App\Http\Controllers\Staff\LeaveController;
use App\Http\Controllers\Staff\PayrollController;
use App\Http\Controllers\Staff\SalaryController;
use App\Http\Controllers\Staff\StaffAttendanceController;
use App\Http\Controllers\Staff\StaffDashboardController;
use App\Http\Controllers\Staff\StaffProfileController;
use App\Http\Controllers\Students\AdmissionController;
use App\Http\Controllers\Students\EnquiryController;
use App\Http\Controllers\Students\StudentController;
use App\Http\Controllers\Users\RoleController;
use App\Http\Controllers\Users\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/verify/certificate/{token}', CertificateVerifyController::class)->name('certificates.verify');
Route::get('/manifest.webmanifest', ManifestController::class)->name('manifest');
Route::get('/sw.js', function () {
    return response()->file(public_path('sw.js'), ['Content-Type' => 'application/javascript']);
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::prefix('portal')->name('portal.')->group(function (): void {
        Route::get('/', [PortalController::class, 'home'])->name('home');
        Route::get('/attendance', [PortalController::class, 'attendance'])->name('attendance');
        Route::get('/fees', [PortalController::class, 'fees'])->name('fees');
        Route::get('/receipts/{payment}', [PortalController::class, 'receipt'])->name('receipt');
        Route::get('/results', [PortalController::class, 'results'])->name('results');
        Route::get('/homework', [PortalController::class, 'homework'])->name('homework');
        Route::get('/timetable', [PortalController::class, 'timetable'])->name('timetable');
        Route::get('/requests', [PortalController::class, 'requests'])->name('requests');
        Route::post('/leave', [PortalController::class, 'storeLeave'])->middleware('throttle:20,1')->name('leave.store');
        Route::post('/corrections', [PortalController::class, 'storeCorrection'])->middleware('throttle:20,1')->name('corrections.store');
    });

    Route::post('/locale', LocaleController::class)->name('locale.switch');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
    Route::get('/uploads/{path}', [PrivateFileController::class, 'show'])->where('path', '.*')->name('files.show');

    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::post('/session/switch', SessionSwitchController::class)->name('session.switch');
    Route::get('/search', GlobalSearchController::class)->name('search');
    Route::get('/api/widgets/{key}', [DashboardWidgetController::class, 'show'])
        ->where('key', '[A-Za-z0-9._-]+')
        ->name('api.widgets.show');

    Route::middleware('permission:settings.identity|settings.smtp|settings.sidebar')->prefix('settings')->name('settings.')->group(function (): void {
        Route::get('/', [SchoolSettingsController::class, 'edit'])->name('edit');
        Route::post('/identity', [SchoolSettingsController::class, 'updateIdentity'])->middleware('permission:settings.identity')->name('identity');
        Route::post('/smtp', [SchoolSettingsController::class, 'updateSmtp'])->middleware('permission:settings.smtp')->name('smtp');
        Route::post('/sidebar', [SchoolSettingsController::class, 'updateSidebar'])->middleware('permission:settings.sidebar')->name('sidebar');
    });

    Route::middleware('permission:classes.view|classes.manage')->prefix('academic')->group(function (): void {
        Route::get('/sessions', [AcademicSessionController::class, 'index'])->name('academic.sessions.index');
        Route::post('/sessions', [AcademicSessionController::class, 'store'])->middleware('permission:classes.manage')->name('academic.sessions.store');
        Route::post('/sessions/{session}/current', [AcademicSessionController::class, 'makeCurrent'])->middleware('permission:classes.manage')->name('academic.sessions.current');
        Route::post('/sessions/{session}/close', [AcademicSessionController::class, 'close'])->middleware('permission:classes.manage')->name('academic.sessions.close');
        Route::post('/sessions/{session}/reopen', [AcademicSessionController::class, 'reopen'])->middleware('permission:classes.manage')->name('academic.sessions.reopen');

        Route::get('/classes/allocations', [TeacherAllocationController::class, 'index'])->middleware('permission:classes.view')->name('classes.allocations.index');
        Route::post('/classes/allocations', [TeacherAllocationController::class, 'store'])->middleware('permission:classes.manage')->name('classes.allocations.store');
        Route::delete('/classes/allocations/{allocation}', [TeacherAllocationController::class, 'destroy'])->middleware('permission:classes.manage')->name('classes.allocations.destroy');
        Route::get('/classes', [ClassController::class, 'index'])->name('classes.index');
        Route::post('/classes', [ClassController::class, 'store'])->middleware('permission:classes.manage')->name('classes.store');
        Route::put('/classes/{schoolClass}', [ClassController::class, 'update'])->middleware('permission:classes.manage')->name('classes.update');
        Route::post('/sections', [SectionController::class, 'store'])->middleware('permission:classes.manage')->name('sections.store');
        Route::put('/sections/{section}', [SectionController::class, 'update'])->middleware('permission:classes.manage')->name('sections.update');
        Route::post('/subjects', [SubjectController::class, 'store'])->middleware('permission:classes.manage')->name('subjects.store');
        Route::put('/subjects/{subject}', [SubjectController::class, 'update'])->middleware('permission:classes.manage')->name('subjects.update');
    });

    Route::middleware('permission:students.view|admissions.view')->group(function (): void {
        Route::get('/students', [StudentController::class, 'index'])->name('students.index');
        Route::get('/students/create', [StudentController::class, 'create'])->middleware('permission:students.create|admissions.approve')->name('students.create');
        Route::post('/students', [StudentController::class, 'store'])->middleware('permission:students.create|admissions.approve')->name('students.store');
        Route::get('/students/export', [StudentController::class, 'export'])->middleware('permission:students.view')->name('students.export');
        Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');
        Route::get('/students/{student}/edit', [StudentController::class, 'edit'])->middleware('permission:students.update')->name('students.edit');
        Route::put('/students/{student}', [StudentController::class, 'update'])->middleware('permission:students.update')->name('students.update');
        Route::post('/students/{student}/archive', [StudentController::class, 'archive'])->middleware('permission:students.archive')->name('students.archive');
        Route::post('/students/{student}/documents', [StudentController::class, 'uploadDocument'])->middleware('permission:students.update')->name('students.documents.store');
        Route::post('/students/{student}/guardians/{guardian}/login', [StudentController::class, 'guardianLogin'])->middleware('permission:students.update')->name('students.guardians.login');
        Route::get('/students-corrections', [StudentController::class, 'corrections'])->middleware('permission:students.update|admissions.approve')->name('students.corrections.index');
        Route::post('/students/{student}/corrections/{correction}/reject', [StudentController::class, 'rejectCorrection'])->middleware('permission:admissions.approve')->name('students.corrections.reject');
        Route::post('/students/{student}/corrections', [StudentController::class, 'requestCorrection'])->middleware('permission:students.update')->name('students.corrections.store');
        Route::post('/students/{student}/corrections/{correction}/approve', [StudentController::class, 'approveCorrection'])->middleware('permission:admissions.approve')->name('students.corrections.approve');
        Route::post('/students/{student}/promote', [StudentController::class, 'promote'])->middleware('permission:students.update')->name('students.promote');
        Route::post('/students/{student}/inactive', [StudentController::class, 'markInactive'])->middleware('permission:students.update')->name('students.inactive');
        Route::post('/students/{student}/withdraw', [StudentController::class, 'withdraw'])->middleware('permission:students.update')->name('students.withdraw');

        Route::get('/enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
        Route::get('/enquiries/create', [EnquiryController::class, 'create'])->middleware('permission:admissions.create|students.create')->name('enquiries.create');
        Route::post('/enquiries', [EnquiryController::class, 'store'])->middleware('permission:admissions.create|students.create')->name('enquiries.store');
        Route::get('/enquiries/{enquiry}/application', [EnquiryController::class, 'application'])->middleware('permission:admissions.create|students.create')->name('enquiries.application');
        Route::post('/enquiries/{enquiry}/application/step/{step}', [EnquiryController::class, 'saveApplicationStep'])->whereNumber('step')->middleware('permission:admissions.create|students.create')->name('enquiries.application.step');
        Route::get('/enquiries/{enquiry}', [EnquiryController::class, 'show'])->name('enquiries.show');
        Route::post('/enquiries/{enquiry}/office-check', [EnquiryController::class, 'officeCheck'])->middleware('permission:admissions.create|admissions.approve')->name('enquiries.office-check');
        Route::post('/enquiries/{enquiry}/verify-documents', [EnquiryController::class, 'verifyDocuments'])->middleware('permission:admissions.create|admissions.approve')->name('enquiries.verify-documents');
        Route::post('/enquiries/{enquiry}/principal-review', [EnquiryController::class, 'principalReview'])->middleware('permission:admissions.approve')->name('enquiries.principal-review');
        Route::post('/enquiries/{enquiry}/waiting-list', [EnquiryController::class, 'waitingList'])->middleware('permission:admissions.approve')->name('enquiries.waiting-list');
        Route::post('/enquiries/{enquiry}/approve', [EnquiryController::class, 'approve'])->middleware('permission:admissions.approve')->name('enquiries.approve');
        Route::post('/enquiries/{enquiry}/reject', [EnquiryController::class, 'reject'])->middleware('permission:admissions.approve')->name('enquiries.reject');
        Route::post('/enquiries/{enquiry}/admit-override', [EnquiryController::class, 'admitOverride'])->middleware('permission:admissions.approve')->name('enquiries.admit-override');
        Route::post('/enquiries/{enquiry}/admit', [AdmissionController::class, 'store'])->middleware('permission:admissions.approve|students.create')->name('admissions.store');
    });

    Route::middleware('permission:attendance.view|attendance.mark')->prefix('attendance')->group(function (): void {
        Route::get('/', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/mark', [AttendanceController::class, 'markForm'])->middleware('permission:attendance.mark')->name('attendance.mark');
        Route::post('/mark', [AttendanceController::class, 'store'])->middleware('permission:attendance.mark')->name('attendance.store');
        Route::get('/attendance/student-leave', [StudentLeaveController::class, 'index'])->middleware('permission:attendance.view')->name('attendance.leaves.index');
        Route::post('/attendance/student-leave/{leave}', [StudentLeaveController::class, 'decide'])->middleware('permission:attendance.mark')->name('attendance.leaves.decide');
        Route::get('/reports', [AttendanceReportController::class, 'index'])->name('attendance.reports');
        Route::get('/corrections', [AttendanceCorrectionController::class, 'index'])->name('attendance.corrections.index');
        Route::post('/corrections/{attendance}', [AttendanceCorrectionController::class, 'store'])->middleware('permission:attendance.correct.request|attendance.mark')->name('attendance.corrections.store');
        Route::post('/corrections/{correction}/approve', [AttendanceCorrectionController::class, 'approve'])->middleware('permission:attendance.correct.approve')->name('attendance.corrections.approve');
        Route::post('/corrections/{correction}/reject', [AttendanceCorrectionController::class, 'reject'])->middleware('permission:attendance.correct.approve')->name('attendance.corrections.reject');
    });

    Route::middleware('permission:fees.ledger.view|fees.collect|fees.structure.prepare|admissions.view|admissions.create|students.view|students.create')->prefix('fees')->name('fees.')->group(function (): void {
        Route::get('/', [FeeDashboardController::class, 'index'])->middleware('permission:fees.ledger.view|fees.collect|fees.structure.prepare')->name('index');

        Route::get('/heads', [FeeHeadController::class, 'index'])->middleware('permission:fees.structure.prepare|fees.ledger.view')->name('heads.index');
        Route::post('/heads', [FeeHeadController::class, 'store'])->middleware('permission:fees.structure.prepare')->name('heads.store');
        Route::get('/heads/{head}/edit', [FeeHeadController::class, 'edit'])->middleware('permission:fees.structure.prepare')->name('heads.edit');
        Route::put('/heads/{head}', [FeeHeadController::class, 'update'])->middleware('permission:fees.structure.prepare')->name('heads.update');

        Route::get('/estimate', [FeeEstimateController::class, 'index'])->name('estimate');
        Route::get('/estimate/json', [FeeEstimateController::class, 'show'])->name('estimate.json');

        Route::get('/plans', [FeePlanController::class, 'index'])->name('plans.index');
        Route::get('/plans/create', [FeePlanController::class, 'create'])->middleware('permission:fees.structure.prepare')->name('plans.create');
        Route::post('/plans', [FeePlanController::class, 'store'])->middleware('permission:fees.structure.prepare')->name('plans.store');
        Route::get('/plans/{plan}/edit', [FeePlanController::class, 'edit'])->middleware('permission:fees.structure.prepare')->name('plans.edit');
        Route::put('/plans/{plan}', [FeePlanController::class, 'update'])->middleware('permission:fees.structure.prepare')->name('plans.update');
        Route::post('/plans/{plan}/submit', [FeePlanController::class, 'submit'])->middleware('permission:fees.structure.prepare')->name('plans.submit');
        Route::delete('/plans/{plan}', [FeePlanController::class, 'destroy'])->middleware('permission:fees.structure.prepare')->name('plans.destroy');
        Route::post('/plans/{plan}/archive', [FeePlanController::class, 'archive'])->middleware('permission:fees.structure.prepare|fees.structure.approve')->name('plans.archive');

        Route::get('/collect', [FeeCollectController::class, 'create'])->middleware('permission:fees.collect')->name('collect.create');
        Route::post('/collect', [FeeCollectController::class, 'store'])->middleware('permission:fees.collect')->name('collect.store');
        Route::post('/payments/{payment}/reverse', [FeeCollectController::class, 'reverse'])->middleware('permission:fees.collect')->name('payments.reverse');
        Route::get('/payments/{payment}/receipt', [FeeCollectController::class, 'receipt'])->middleware('permission:fees.collect|fees.ledger.view')->name('payments.receipt');
        Route::post('/waivers/{adjustment}/cancel', [FeeWaiverController::class, 'cancel'])->middleware('permission:fees.waiver.approve')->name('waivers.cancel');

        Route::get('/ledger/students/{student}', [FeeLedgerController::class, 'show'])->name('ledger.show');

        Route::middleware('permission:reports.financial|fees.ledger.view')->group(function (): void {
            Route::get('/reports', [FeeReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/defaulters', [FeeReportController::class, 'defaulters'])->name('reports.defaulters');
            Route::get('/reports/export', [FeeReportController::class, 'export'])->name('reports.export');
            Route::post('/closing', [FeeReportController::class, 'closeDay'])->middleware('permission:fees.collect')->name('closing.store');
        });

        Route::get('/waivers', [FeeWaiverController::class, 'index'])->middleware('permission:fees.waiver.request|fees.waiver.verify|fees.waiver.recommend|fees.waiver.approve')->name('waivers.index');
        Route::get('/waivers/create', [FeeWaiverController::class, 'create'])->middleware('permission:fees.waiver.request')->name('waivers.create');
        Route::post('/waivers', [FeeWaiverController::class, 'store'])->middleware('permission:fees.waiver.request')->name('waivers.store');
        Route::post('/waivers/approvals/{approvalRequest}/verify', [FeeWaiverController::class, 'verify'])->middleware('permission:fees.waiver.verify')->name('waivers.verify');
        Route::post('/waivers/approvals/{approvalRequest}/recommend', [FeeWaiverController::class, 'recommend'])->middleware('permission:fees.waiver.recommend')->name('waivers.recommend');
        Route::post('/waivers/approvals/{approvalRequest}/approve', [FeeWaiverController::class, 'approve'])->middleware('permission:fees.waiver.approve')->name('waivers.approve');
        Route::post('/waivers/approvals/{approvalRequest}/reject', [FeeWaiverController::class, 'reject'])->middleware('permission:fees.waiver.verify|fees.waiver.recommend|fees.waiver.approve')->name('waivers.reject');
    });

    Route::middleware('permission:approvals.act')->prefix('approvals')->name('approvals.')->group(function (): void {
        Route::get('/', [ApprovalController::class, 'index'])->name('index');
        Route::get('/{approvalRequest}', [ApprovalController::class, 'show'])->name('show');
        Route::post('/{approvalRequest}/approve', [ApprovalController::class, 'approve'])->name('approve');
        Route::post('/{approvalRequest}/execute', [ApprovalController::class, 'execute'])->name('execute');
        Route::post('/{approvalRequest}/reject', [ApprovalController::class, 'reject'])->name('reject');
        Route::post('/{approvalRequest}/return', [ApprovalController::class, 'returnForCorrection'])->name('return');
        Route::post('/{approvalRequest}/resubmit', [ApprovalController::class, 'resubmit'])->name('resubmit');
        Route::post('/{approvalRequest}/cancel', [ApprovalController::class, 'cancel'])->name('cancel');
    });

    Route::middleware('permission:accounts.view|fees.refund.request|fees.collect|accounts.reimburse.request|accounts.reimburse.approve|accounts.purchase.request|accounts.expense.manage')->prefix('accounts')->name('accounts.')->group(function (): void {
        Route::get('/', [AccountsDashboardController::class, 'index'])->middleware('permission:accounts.view')->name('index');

        Route::middleware('permission:fees.refund.request|fees.collect')->group(function (): void {
            Route::get('/refunds', [RefundController::class, 'index'])->name('refunds.index');
            Route::get('/refunds/create', [RefundController::class, 'create'])->middleware('permission:fees.refund.request')->name('refunds.create');
            Route::post('/refunds', [RefundController::class, 'store'])->middleware('permission:fees.refund.request')->name('refunds.store');
            Route::get('/refunds/{refund}', [RefundController::class, 'show'])->name('refunds.show');
            Route::post('/refunds/{refund}/execute', [RefundController::class, 'execute'])->middleware('permission:fees.refund.execute')->name('refunds.execute');
        });

        Route::middleware('permission:accounts.reimburse.request|accounts.reimburse.approve|accounts.expense.manage')->group(function (): void {
            Route::get('/reimbursements', [ReimbursementController::class, 'index'])->name('reimbursements.index');
            Route::get('/reimbursements/create', [ReimbursementController::class, 'create'])->middleware('permission:accounts.reimburse.request')->name('reimbursements.create');
            Route::post('/reimbursements', [ReimbursementController::class, 'store'])->middleware('permission:accounts.reimburse.request')->name('reimbursements.store');
            Route::post('/reimbursements/{reimbursement}/pay', [ReimbursementController::class, 'pay'])->middleware('permission:accounts.expense.manage')->name('reimbursements.pay');
        });

        Route::middleware('permission:accounts.purchase.request|accounts.purchase.approve|accounts.expense.manage')->group(function (): void {
            Route::get('/purchases', [PurchaseRequestController::class, 'index'])->name('purchases.index');
            Route::get('/purchases/create', [PurchaseRequestController::class, 'create'])->middleware('permission:accounts.purchase.request')->name('purchases.create');
            Route::post('/purchases', [PurchaseRequestController::class, 'store'])->middleware('permission:accounts.purchase.request')->name('purchases.store');
            Route::get('/purchases/{purchaseRequest}', [PurchaseRequestController::class, 'show'])->name('purchases.show');
            Route::post('/purchases/{purchaseRequest}/submit', [PurchaseRequestController::class, 'submit'])->middleware('permission:accounts.purchase.request')->name('purchases.submit');
            Route::post('/purchases/{purchaseRequest}/receive', [PurchaseRequestController::class, 'receive'])->middleware('permission:accounts.purchase.request|accounts.expense.manage')->name('purchases.receive');
            Route::post('/purchases/{purchaseRequest}/execute', [PurchaseRequestController::class, 'execute'])->middleware('permission:accounts.expense.manage')->name('purchases.execute');
        });

        Route::middleware('permission:accounts.purchase.request|accounts.expense.manage')->group(function (): void {
            Route::get('/vendors', [VendorController::class, 'index'])->name('vendors.index');
            Route::post('/vendors', [VendorController::class, 'store'])->name('vendors.store');
            Route::put('/vendors/{vendor}', [VendorController::class, 'update'])->name('vendors.update');
        });

        Route::middleware('permission:accounts.expense.manage')->group(function (): void {
            Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
            Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
            Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
            Route::post('/expenses/{expense}/pay', [ExpenseController::class, 'pay'])->name('expenses.pay');
        });
    });

    Route::middleware('permission:exams.view|exams.manage|exams.marks')->prefix('exams')->name('exams.')->group(function (): void {
        Route::get('/', [ExamController::class, 'index'])->name('index');
        Route::get('/create', [ExamController::class, 'create'])->middleware('permission:exams.manage')->name('create');
        Route::post('/', [ExamController::class, 'store'])->middleware('permission:exams.manage')->name('store');

        Route::get('/marks/subjects/{examSubject}', [MarksController::class, 'edit'])->middleware('permission:exams.marks')->name('marks.edit');
        Route::post('/marks/subjects/{examSubject}', [MarksController::class, 'store'])->middleware('permission:exams.marks')->name('marks.store');
        Route::post('/marks/subjects/{examSubject}/submit', [MarksController::class, 'submit'])->middleware('permission:exams.marks')->name('marks.submit');
        Route::post('/marks/subjects/{examSubject}/approve', [MarksController::class, 'approve'])->middleware('permission:exams.publish')->name('marks.approve');
        Route::post('/marks/entries/{entry}/correction', [MarksController::class, 'correct'])->middleware('permission:exams.marks|exams.publish')->name('marks.correct');

        Route::get('/report-cards/{reportCard}', [ReportCardController::class, 'show'])->name('report-cards.show');
        Route::get('/report-cards/{reportCard}/download', [ReportCardController::class, 'download'])->name('report-cards.download');

        Route::get('/{exam}', [ExamController::class, 'show'])->name('show');
        Route::get('/{exam}/report-cards', [ReportCardController::class, 'index'])->name('report-cards.index');
        Route::post('/{exam}/subjects', [ExamController::class, 'addSubject'])->middleware('permission:exams.manage')->name('subjects.store');
        Route::post('/{exam}/submit-publish', [ExamController::class, 'submitForPublish'])->middleware('permission:exams.publish')->name('submit-publish');
        Route::post('/{exam}/publish', [ExamController::class, 'publish'])->middleware('permission:exams.publish')->name('publish');
    });

    Route::middleware('permission:exams.view|homework.manage')->prefix('homework')->name('homework.')->group(function (): void {
        Route::get('/', [HomeworkController::class, 'index'])->name('index');
        Route::get('/create', [HomeworkController::class, 'create'])->middleware('permission:homework.manage')->name('create');
        Route::post('/', [HomeworkController::class, 'store'])->middleware('permission:homework.manage')->name('store');
        Route::get('/{homework}/edit', [HomeworkController::class, 'edit'])->middleware('permission:homework.manage')->name('edit');
        Route::put('/{homework}', [HomeworkController::class, 'update'])->middleware('permission:homework.manage')->name('update');
        Route::post('/{homework}/publish', [HomeworkController::class, 'publish'])->middleware('permission:homework.manage')->name('publish');
    });

    Route::middleware('permission:classes.view|timetable.manage')->prefix('timetable')->name('timetable.')->group(function (): void {
        Route::get('/', [TimetableController::class, 'index'])->name('index');
        Route::post('/slots', [TimetableController::class, 'store'])->middleware('permission:timetable.manage')->name('store');
        Route::post('/sections/{section}/publish', [TimetableController::class, 'publish'])->middleware('permission:timetable.manage')->name('publish');
    });
    Route::middleware('permission:staff.view|staff.manage|staff.leave.request|payroll.run')->prefix('staff')->name('staff.')->group(function (): void {
        Route::get('/', StaffDashboardController::class)->name('index');

        Route::middleware('permission:staff.manage|staff.view')->group(function (): void {
            Route::get('/profiles', [StaffProfileController::class, 'index'])->name('profiles.index');
            Route::get('/profiles/create', [StaffProfileController::class, 'create'])->middleware('permission:staff.manage')->name('profiles.create');
            Route::post('/profiles', [StaffProfileController::class, 'store'])->middleware('permission:staff.manage')->name('profiles.store');
            Route::get('/profiles/{staff}/edit', [StaffProfileController::class, 'edit'])->middleware('permission:staff.manage')->name('profiles.edit');
            Route::put('/profiles/{staff}', [StaffProfileController::class, 'update'])->middleware('permission:staff.manage')->name('profiles.update');
            Route::get('/profiles/{staff}', [StaffProfileController::class, 'show'])->name('profiles.show');
            Route::post('/profiles/{staff}/submit', [StaffProfileController::class, 'submit'])->middleware('permission:staff.manage')->name('profiles.submit');
            Route::post('/profiles/{staff}/verify', [StaffProfileController::class, 'verify'])->middleware('permission:staff.appoint.verify')->name('profiles.verify');
            Route::post('/profiles/{staff}/recommend', [StaffProfileController::class, 'recommend'])->middleware('permission:staff.appoint.verify')->name('profiles.recommend');
            Route::post('/profiles/{staff}/approve', [StaffProfileController::class, 'approve'])->middleware('permission:staff.appoint.approve')->name('profiles.approve');
            Route::post('/profiles/{staff}/archive', [StaffProfileController::class, 'archive'])->middleware('permission:staff.manage')->name('profiles.archive');
            Route::post('/profiles/{staff}/login', [StaffProfileController::class, 'createLogin'])->middleware('permission:users.manage')->name('profiles.login');
            Route::post('/profiles/{staff}/documents', [StaffProfileController::class, 'storeDocument'])->middleware('permission:staff.manage')->name('profiles.documents.store');
        });

        Route::middleware('permission:staff.attendance.mark')->prefix('attendance')->name('attendance.')->group(function (): void {
            Route::get('/', [StaffAttendanceController::class, 'index'])->name('index');
            Route::post('/', [StaffAttendanceController::class, 'store'])->name('store');
        });

        Route::middleware('permission:staff.leave.request|staff.leave.approve')->prefix('leave')->name('leave.')->group(function (): void {
            Route::get('/', [LeaveController::class, 'index'])->name('index');
            Route::get('/create', [LeaveController::class, 'create'])->middleware('permission:staff.leave.request')->name('create');
            Route::post('/', [LeaveController::class, 'store'])->middleware('permission:staff.leave.request')->name('store');
            Route::post('/{leave}/approve', [LeaveController::class, 'approve'])->middleware('permission:staff.leave.approve|approvals.act')->name('approve');
            Route::post('/{leave}/reject', [LeaveController::class, 'reject'])->middleware('permission:staff.leave.approve|approvals.act')->name('reject');
        });

        Route::middleware('permission:salary.manage')->group(function (): void {
            Route::get('/salary/{staff}', [SalaryController::class, 'show'])->name('salary.show');
            Route::post('/salary/{staff}/structure', [SalaryController::class, 'updateStructure'])->name('salary.structure.update');
            Route::post('/salary/{staff}/revision', [SalaryController::class, 'requestRevision'])->name('salary.revision.request');
        });

        Route::middleware('permission:payroll.run')->prefix('payroll')->name('payroll.')->group(function (): void {
            Route::get('/', [PayrollController::class, 'index'])->name('index');
            Route::post('/run', [PayrollController::class, 'run'])->name('run');
            Route::get('/runs/{payrollRun}', [PayrollController::class, 'show'])->name('show');
            Route::get('/payslips/{payslip}/download', [PayrollController::class, 'download'])->name('payslip.download');
        });
    });
    Route::middleware('permission:communication.view')->prefix('communication')->name('communication.')->group(function (): void {
        Route::get('/', [CommunicationDashboardController::class, 'index'])->name('index');
        Route::middleware('permission:communication.templates')->prefix('templates')->name('templates.')->group(function (): void {
            Route::get('/', [NotificationTemplateController::class, 'index'])->name('index');
            Route::get('/{template}/edit', [NotificationTemplateController::class, 'edit'])->name('edit');
            Route::put('/{template}', [NotificationTemplateController::class, 'update'])->name('update');
        });
        Route::middleware('permission:communication.dispatch.view')->prefix('dispatches')->name('dispatches.')->group(function (): void {
            Route::get('/', [MessageDispatchController::class, 'index'])->name('index');
            Route::get('/{dispatch}', [MessageDispatchController::class, 'show'])->name('show');
            Route::post('/{dispatch}/retry', [MessageDispatchController::class, 'retry'])->middleware('permission:communication.dispatch.retry')->name('retry');
        });
        Route::prefix('notices')->name('notices.')->group(function (): void {
            Route::get('/', [NoticeController::class, 'index'])->name('index');
            Route::middleware('permission:communication.notice.manage')->group(function (): void {
                Route::get('/create', [NoticeController::class, 'create'])->name('create');
                Route::post('/', [NoticeController::class, 'store'])->name('store');
                Route::get('/{notice}/edit', [NoticeController::class, 'edit'])->name('edit');
                Route::put('/{notice}', [NoticeController::class, 'update'])->name('update');
                Route::post('/{notice}/publish', [NoticeController::class, 'publish'])->name('publish');
            });
        });
        Route::prefix('complaints')->name('complaints.')->group(function (): void {
            Route::get('/', [ComplaintController::class, 'index'])->name('index');
            Route::get('/create', [ComplaintController::class, 'create'])->name('create');
            Route::post('/', [ComplaintController::class, 'store'])->name('store');
            Route::get('/{complaint}', [ComplaintController::class, 'show'])->name('show');
            Route::post('/{complaint}/reply', [ComplaintController::class, 'reply'])->name('reply');
            Route::post('/{complaint}/resolve', [ComplaintController::class, 'resolve'])->middleware('permission:communication.complaint.manage')->name('resolve');
        });
        Route::middleware('permission:communication.alerts.manage')->prefix('alerts')->name('alerts.')->group(function (): void {
            Route::get('/', [AlertRuleController::class, 'index'])->name('index');
            Route::post('/{alertRule}/toggle', [AlertRuleController::class, 'toggle'])->name('toggle');
        });
        Route::get('/whatsapp', [WhatsAppBridgeController::class, 'show'])->name('whatsapp');
    });

    Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function (): void {
        Route::get('/', [NotificationInboxController::class, 'index'])->name('index');
        Route::post('/{notification}/read', [NotificationInboxController::class, 'markRead'])->name('read');
        Route::post('/read-all', [NotificationInboxController::class, 'markAllRead'])->name('read-all');
    });
    Route::middleware('permission:certificates.view')->prefix('certificates')->name('certificates.')->group(function (): void {
        Route::get('/', [CertificateController::class, 'index'])->name('index');
        Route::get('/create', [CertificateController::class, 'create'])->middleware('permission:certificates.issue')->name('create');
        Route::post('/', [CertificateController::class, 'store'])->middleware(['permission:certificates.issue', 'throttle:20,1'])->name('store');
        Route::get('/{certificate}', [CertificateController::class, 'show'])->name('show');
        Route::get('/{certificate}/download', [CertificateController::class, 'download'])->name('download');
        Route::post('/{certificate}/cancel', [CertificateController::class, 'cancel'])->middleware('permission:certificates.cancel')->name('cancel');
    });

    Route::middleware('permission:holidays.view')->prefix('holidays')->name('holidays.')->group(function (): void {
        Route::get('/', [HolidayController::class, 'index'])->name('index');
        Route::middleware('permission:holidays.manage')->group(function (): void {
            Route::get('/create', [HolidayController::class, 'create'])->name('create');
            Route::post('/', [HolidayController::class, 'store'])->name('store');
            Route::get('/{holiday}/edit', [HolidayController::class, 'edit'])->name('edit');
            Route::put('/{holiday}', [HolidayController::class, 'update'])->name('update');
            Route::delete('/{holiday}', [HolidayController::class, 'destroy'])->name('destroy');
        });
    });
    Route::middleware('permission:reports.academic|reports.financial|reports.hr')->prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/', [ReportsHubController::class, 'index'])->name('index');
        Route::get('/analytics', [AnalyticsController::class, 'show'])->name('analytics');
        Route::get('/export/{key}', [ReportExportController::class, 'export'])->name('export');
    });

    Route::middleware('permission:imports.run')->prefix('imports')->name('imports.')->group(function (): void {
        Route::get('/', [ImportCenterController::class, 'index'])->name('index');
        Route::get('/create', [ImportCenterController::class, 'create'])->name('create');
        Route::post('/', [ImportCenterController::class, 'store'])->name('store');
        Route::get('/templates/{module}', [ImportCenterController::class, 'template'])->name('template');
        Route::get('/{batch}', [ImportCenterController::class, 'show'])->name('show');
        Route::post('/{batch}/dry-run', [ImportCenterController::class, 'dryRun'])->name('dry-run');
        Route::post('/{batch}/commit', [ImportCenterController::class, 'commit'])->middleware(['permission:imports.commit', 'throttle:20,1'])->name('commit');
    });
    Route::get('/activity', [ActivityMonitorController::class, 'index'])->middleware('permission:activity.view')->name('activity.index');
    Route::middleware('permission:users.manage')->prefix('users')->name('users.')->group(function (): void {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:permissions.manage')->name('roles');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->middleware('permission:permissions.manage')->name('roles.update');
        Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::post('/{user}/permissions', [UserController::class, 'permissions'])->middleware('permission:permissions.manage')->name('permissions');
        Route::post('/{user}/{action}', [UserController::class, 'action'])->whereIn('action', ['reset', 'activate', 'deactivate', 'lock', 'unlock', 'signout'])->name('action');
    });
    Route::get('/health', [HealthMonitorController::class, 'index'])->middleware('permission:health.view')->name('health.index');
    Route::post('/health/bugs', [BugReportController::class, 'store'])->middleware('throttle:10,1')->name('health.bugs.store');
});

// Public website and its CMS. Loaded last because it ends with a catch-all page route.
require __DIR__.'/website.php';
