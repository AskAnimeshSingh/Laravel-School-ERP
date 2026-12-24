# School ERP: end-to-end audit (done / not done)

**Project:** Maharani Avantibai Poorv Madhyamik Vidyalaya ERP, `C:\xampp\htdocs\newschool`
**Checked against:** `School_ERP_Plan (1).pdf` (byte-identical to the committed `School_ERP_Plan.pdf`)
**Audit date:** 2026-12-24
**Basis:** application code only. `School_ERP_Master_Plan.md` and code comments were not accepted as proof that something works.

> ⚠️ **Keep this file off any reachable server.** The project folder is currently web-served, so this document, which lists the security holes, can be downloaded at `/newschool/School_ERP_Audit.md`.

## Contents

1. [Verdict](#1-verdict)
2. [Fix these first](#2-fix-these-first)
3. [Module scoreboard: what is done and what is not](#3-module-scoreboard-what-is-done-and-what-is-not)
4. [The 25 developer acceptance tests](#4-the-25-developer-acceptance-tests)
5. [End-to-end journeys](#5-end-to-end-journeys)
6. [Cross-cutting naming and consistency](#6-cross-cutting-naming-and-consistency)
7. [Suggested build order](#7-suggested-build-order)
8. [How this was checked](#8-how-this-was-checked)
9. Detailed parts: [A. Governance](#part-a-governance-approvals-security), [B. Admissions and academics](#part-b-admissions-students-academics), [C. Finance](#part-c-finance), [D. Staff, portals, communication, reports](#part-d-staff-portals-communication-documents-reports-deployment)

Each detailed part has requirement-by-requirement tables with `file:line` evidence, a field-by-field form inventory, naming issues, ranked bugs and test gaps.

---

## 1. Verdict

**The application is a broad working skeleton. It is not ready for real students, money or parents.**

- **What is solid:** login, role seeding and route permissions; the approval engine's core (dual approval, self-approval block, status history); the admission path from enquiry to student profile; daily attendance marking; fee heads, plans, invoices, cash and partial payments; fee waiver approval updating the ledger; staff appointment approval; certificate numbering; the audit log on most actions. All 82 tests pass.
- **What is not there:** user management, a parent portal, a teacher portal, a Hindi interface, printable receipts, PDF or Excel export, real SMS/WhatsApp/email, most notifications, result correction, session closing, and teacher or class-teacher allocation.
- **What is dangerous:** secrets and documents are publicly downloadable, default passwords are live, parents can read other children's data, and several money and approval controls can be bypassed.

The 82 passing tests cover mostly the successful path. They do not catch the faults below.

## 2. Fix these first

### 2.1 Exposure (before anyone else can reach the server)

| # | Problem | Evidence |
|---|---|---|
| 1 | `.env`, `.git/config`, `storage/logs/laravel.log` and `database/database.sqlite` return HTTP 200. `APP_DEBUG=true`. | `.htaccess:29-31`; status codes re-checked while writing this file |
| 2 | Payslips, report cards, certificates and uploaded documents need no login, several under guessable names. | Parts A (C11), D |
| 3 | The login page is pre-filled with a Management account and the password `password`. | `resources/views/auth/login.blade.php:29,33,44` |
| 4 | Auto-created parent accounts and all demo accounts use `password`; there is no change or reset screen. | `app/Services/AdmissionService.php:214`; `database/seeders/DemoUsersSeeder.php:14` |

If this server has ever been reachable from outside, treat `APP_KEY`, the database password and any SMTP password as exposed and change them.

### 2.2 Data access

| # | Problem | Evidence |
|---|---|---|
| 5 | No parent or student scoping: any student's ledger, the defaulter export, all attendance and any report card can be opened. | Parts A (C4), B, C |
| 6 | Teachers can read school finance, and can mark or overwrite attendance for any student. | Parts A (C5, C10), B |
| 7 | The widget API has no authorisation; the audit feed shows on every role's dashboard. | Part A (C6, C7) |

### 2.3 Money and approvals

| # | Problem | Evidence |
|---|---|---|
| 8 | The same payment can be refunded in full repeatedly; refunds never update the ledger. | `app/Services/Accounts/RefundService.php:34,49-60` |
| 9 | Anyone with `approvals.act` can reject others' requests, including a management-approved refund awaiting payment. | `app/Services/ApprovalEngine.php:123-129` |
| 10 | The accountant can reverse receipts alone, even after day close. | Parts A (H2), C |
| 11 | Publishing a second fee plan for a class double-bills every student. | Part C |
| 12 | The Principal or Accountant can change a salary directly, with no approval. | Parts A (H1), D |
| 13 | The Principal alone can apply corrections marked "management approval required". | Part A (C9) |
| 14 | A teacher can approve all marks of an exam; 999 out of 100 is accepted; an exam with no marks can be published and locks. | Part B |

## 3. Module scoreboard: what is done and what is not

No module is complete against the plan. "Mostly" means the main path works with gaps; "Partly" means major steps are absent; "Barely" means only a fragment exists.

| Module | State | Done | Not done |
|---|---|---|---|
| Roles and authority (Part 1) | Partly | 9 roles seeded, two separate management accounts, route permissions | Record-level scoping; several "cannot" rules bypassable |
| 01 Dashboards | Barely | Active students, today's attendance and collection, outstanding dues | Role-specific views, monthly figures, expenses, exam performance, alerts |
| 02 Admission and enquiry | Mostly | Enquiry, wizard, approve/reject, admission number, student profile | Stage order enforcement, reliable duplicate detection, full parent details saved |
| 03 Student information | Partly | Create, view, edit, documents, promote, withdraw | Principal verification step, rejection of corrections, attendance and exam history in profile |
| 04 Session, class, section | Partly | Create session, classes, sections, subjects; switch session | Teacher and class-teacher allocation, close/reopen, detention, activation workflow |
| 05 Student attendance | Mostly | Daily mark, four statuses, correction request and approval | Monthly register, lock after submission, section scoping, holiday awareness |
| 06 Staff attendance and leave | Partly | Daily marking, leave request and approval | Monthly report, notifications, exceptional leave rules |
| 07 Fee management | Mostly | Heads, plans, approval, invoices, cash, UPI entry, partial payments, ledger | Printed receipt, late-fee calculation, advance payment, sibling concession, student-specific structure, reconciliation |
| 08 Waiver and scholarship | Partly | Request, recommend, approve, ledger update | Effective dates, documents, renewal, cancellation, expiry, return for correction |
| 09 Refunds | Partly | Request, approve, execute with reference | Eligible-balance check, ledger update, verification, calculation, receipt document |
| 10 Reimbursements | Barely | Claim, recommend, approve | Pay button, access for teachers and office, categories, bill viewing, expense entry |
| 11 Expenses and purchases | Barely | Purchase request, quotation upload, approval, PO number | Vendor screen, goods receipt, voucher, pay button, emergency process, assets |
| 12 Exams and report cards | Partly | Create exam, subjects, enter, submit, approve, publish | Max and pass marks inputs, verification step, result correction, report versions |
| 13 Homework and timetable | Partly | Create and publish homework; slots and conflict checks; publish | Viewing attachments, parent notification, child-scoped view, classrooms |
| 14 Staff and HR | Partly | Profile, documents, verify and appoint, salary revision, simple payroll | Login creation, teacher allocation, resignation, exit clearance |
| 15 Parent portal | Missing | A parent role and shared login | Child selection, own-child pages, receipts, leave, profile requests |
| 16 Teacher portal | Barely | Attendance, marks entry, homework using shared screens | Teacher dashboard, own timetable, own students, class communication, academic reports |
| 17 Office administration | Partly | Enquiry register, documents, certificates, notices, complaints | Certificate applications, correspondence, record verification |
| 18 Communication | Barely | Notice board, complaints, in-app records, templates | Real WhatsApp, SMS and email; queue worker; most of the 13 trigger events |
| 19 Documents and certificates | Partly | Uploads, numbered TC, bonafide, admission letter, ID card, verify link | Fee receipt, PDF, QR code, versions, approval before issue |
| 20 Reports | Barely | Class strength, outstanding dues, a few list exports | 19 of 23 hub exports return a generic student list; no PDF or Excel |
| 21 Users and permissions | Missing | Menu entry opening a placeholder page | Every function listed |
| 22 Audit and security | Partly | Event ID, user, role, action, IP, values on many actions | Tamper resistance, failed logins, several unaudited actions |
| Part 3 Approval engine | Mostly | Create, recommend, approve, reject, execute, dual approval, self-approval block | Return and resubmit, cancel, attachments, notifications, reason shown to approver |
| Part 5 Correction and deletion policy | Partly | No delete button for students or payments | Restore, reversal approval, database-level protection |
| Hindi and English | Missing | Some `*_hi` data fields and sidebar labels | Translated screens, language switcher |

## 4. The 25 developer acceptance tests

**Tally:** 7 pass, 2 pass with a caveat, 10 partial, 1 passes only because the feature does not exist, 4 fail, 1 not demonstrated.

| # | Scenario | Result | Note |
|---|---|---|---|
| 1 | Principal admits, cannot alone approve a fee waiver | ✅ Pass | |
| 2 | Principal manages attendance, cannot delete history | ⚠️ Pass with caveat | Values can be overwritten; old value only in the audit log |
| 3 | Teacher marks only assigned classes | ❌ Fail | Section checked, student IDs not |
| 4 | Teacher cannot view financial reports | ❌ Fail | Report pages blocked, but ledgers and finance widgets open |
| 5 | Accountant records payment, cannot approve own refund | ✅ Pass | |
| 6 | Principal recommends scholarship, cannot approve | ✅ Pass | Principal can still reject |
| 7 | Management 1 approves a routine waiver | ✅ Pass | |
| 8 | Management 2 approves a routine waiver | ✅ Pass | |
| 9 | Dual-approval request waits for both | 🟡 Partial | Engine enforces it; waivers can never be marked dual |
| 10 | Approved refund cannot execute twice | 🟡 Partial | Same request blocked; a new request refunds again |
| 11 | Rejected waiver leaves balance unchanged | ✅ Pass | |
| 12 | Approved waiver shows original and waived separately | ⚠️ Pass with caveat | Invoice level only; item lines wrong on multi-head invoices |
| 13 | Refund preserves payment history | 🟡 Partial | Payment kept; ledger never shows the refund |
| 14 | Claimant cannot approve own reimbursement | ✅ Pass | |
| 15 | IT Operator cannot bypass approvals | 🟡 Partial | Cannot approve; import commit writes directly |
| 16 | Principal cannot change management permissions | ⚪ Trivial | No permission screen exists |
| 17 | No permanent deletion of student or financial records | 🟡 Partial | No delete buttons; database cascades and payslip rerun delete data |
| 18 | Sensitive corrections record old and new values | 🟡 Partial | Guardian, withdrawal, salary and sidebar changes incomplete |
| 19 | Parents access only linked children | ❌ Fail | No linkage check |
| 20 | Previous sessions remain accessible | 🟡 Partial | Data kept; not every screen honours the switcher |
| 21 | Published results cannot be silently altered | 🟡 Partial | Edits blocked; report file is mutable; no correction path |
| 22 | Daily cash reconciles with receipts | 🟡 Partial (weak) | Snapshot only; drifts after reversal; no view or lock |
| 23 | Every financial approval has user, time, decision | 🟡 Partial | True in the engine; reversals and direct salary changes skip it |
| 24 | Critical workflows work on mobile and desktop | ❔ Not demonstrated | Responsive layout exists; no device testing done |
| 25 | Hindi and English display correctly | ❌ Fail | No Hindi interface |

## 5. End-to-end journeys

| Journey | Works up to | Breaks at |
|---|---|---|
| Admission | Enquiry → wizard → approval → admission number → profile | Stages can be skipped; fee account and parent notice only partly; parent gets a default password |
| Fee collection | Plan → approval → invoices → payment → ledger | No receipt for the parent; no notification; no late fee |
| Waiver | Request → verify → recommend → approve → ledger | No dates or documents; approver does not see the reason |
| Refund | Request → approve → execute | Ledger unchanged; can be repeated |
| Reimbursement | Claim → approve | Teachers cannot open it; no pay button; no expense entry |
| Purchase | Request → approve → PO number | No goods receipt; payment needs a second expense with no pay button |
| Exam | Create → marks → approve → publish → report card | No max marks input, no verification, no correction, parents not told |
| Attendance | Mark → correction request → approval | Teacher not restricted to own students; no monthly register |
| Staff onboarding | Profile → verify → appoint | No login, role or class allocation afterwards |
| Parent | Log in | No portal after that |

## 6. Cross-cutting naming and consistency

Full tables are in each part's naming section. The patterns worth settling before more is built:

| Area | Now | Recommendation |
|---|---|---|
| Waiver | Table `fee_adjustments`; UI "Waivers", "Concessions", "Request fee waiver" | Pick one term for the screen and permissions |
| Admission | `enquiries.*` and `admissions.*` routes; two state columns (`status`, `workflow_stage`) | One state column drives the workflow |
| Statuses | `pending`, `pending_approval`, `paid`, `executed`, `active` mean similar things; raw values printed in some lists | One status vocabulary with labels |
| Permissions | `*.reimburse.approve` and `*.purchase.approve` are labelled "Recommend" | Rename to `.recommend` |
| Actor columns | `created_by`, `requested_by`, `recorded_by`, `claimant_id`, `raised_by` | Standardise on `*_by` with one meaning each |
| Reason fields | `note`, `notes`, `remarks`, `reason`, `decision_note`, `review_notes` | `reason` for requests, `decision_note` for decisions |
| Files | `path`, `file_path`, `pdf_path` (which holds HTML) | `file_path`; rename `pdf_path` or produce real PDFs |
| Address and names | `address` vs `address_line`; `student_name` vs first/middle/last | One set across enquiry and student |
| Phone | `phone` vs `mobile` | One name |
| Numbers | Calendar year in receipt labels but sequence never resets; `count()+1` generation | Locked sequence table |
| Certificates | Admission-letter prefix collides with admission numbers | Distinct prefix |
| Branding | "MAPMV", "MAPMVS", "SPS" | One school short name from settings |
| Language | Hindi fields captured, rarely shown | Move labels into `lang/` files |

## 7. Suggested build order

1. **Close the exposure:** serve from `public/` only, move private uploads out of the web root behind authorised downloads, set `APP_DEBUG=false`, remove the pre-filled login, rotate default passwords.
2. **Add record scoping:** policies for parent → linked child and teacher → allocated section, covering ledger, attendance, report cards, search, widgets and exports.
3. **Repair money controls:** cumulative refund limit and ledger entry, reject permissions, approved reversals, locked numbering, fee-plan duplicate guard, late fees, receipts.
4. **Build Module 21 and allocation screens:** users, roles, password reset, teacher and class-teacher assignment. Parent and teacher portals depend on these.
5. **Complete workflows:** return and resubmit, result correction, pay buttons, vendor screen, session close.
6. **Portals, Hindi, notifications:** parent and teacher portals, translations, queue worker, a real message provider.
7. **Reports and documents:** real report queries, PDF and Excel, certificate layouts.
8. **Tests:** add refusal-path tests (wrong role, wrong child, repeated action) with each fix.

## 8. How this was checked

- `php artisan test --compact`: 82 tests, 311 assertions, all passing. There are 217 application routes.
- Four parallel reviews (Parts A to D) read the code. Many faults were reproduced with throwaway tests on in-memory SQLite. In the parts, `[P]` or `[RT]` means reproduced, `[H]` HTTP status check, `[C]` or `[CR]` code reading, `[U]` unverified. Those throwaway tests are not part of the project.
- While assembling this file the public exposure of `.env`, `.git/config`, the log and the SQLite file, the pre-filled login, the default parent password, the refund limit check and the missing reject permission check were re-checked directly. Other findings rest on the four reviews.
- **Not done:** no click-through in a browser, no phone or tablet testing, no concurrency testing, nothing run against the MySQL database.
- The project's existing tests write files into the real `public/uploads` folder, so running them leaves test files there.
- Where two parts differ slightly in a verdict, section 4 above is the consolidated one.

---

## Part A: Governance, approvals, security

Project: `C:\xampp\htdocs\newschool`. Spec: `School_ERP_Plan (1).pdf`. Audit date: 2026-12-24.
Evidence is code only. Paths are relative to the project root.

**Verification levels**
- **[P]** reproduced by a throwaway PHPUnit probe on in-memory SQLite (probe kept outside the project).
- **[H]** confirmed by an HTTP HEAD status against the local XAMPP app (no file content downloaded).
- **[C]** established by reading the code path.
- **[U]** unverified.

Baseline: `php artisan test --compact` gives 82 passed, 311 assertions.

Shorthand: `svc/` = `app/Services/`, `ctl/` = `app/Http/Controllers/`, `views/` = `resources/views/`, `mig/` = `database/migrations/`.

---

### 0. Ranked bugs and security findings

#### Critical

| # | Finding | Evidence | Failure scenario |
|---|---|---|---|
| C1 | **The whole project folder is web-readable.** The root `.htaccess` serves any existing file (`!-f` rule). `/newschool/.env`, `/storage/logs/laravel.log`, `/database/database.sqlite`, `/.git/config` and `/composer.json` all returned 200. `.env` also has `APP_DEBUG=true`. **[H]** | `.htaccess:29-31` | Anyone who can reach the server downloads `.env` (APP_KEY, DB credentials). APP_KEY also decrypts the stored SMTP password and allows cookie forging. Fix: document root = `public/`, or deny these paths. |
| C2 | **Management login is pre-filled on the sign-in page** (email, `value="password"`, printed "Demo:" hint). **[C]** | `views/auth/login.blade.php:29,33,44`; `database/seeders/DemoUsersSeeder.php:14,30` | Any visitor clicks "Log in" and is Management Authority 1. `DatabaseSeeder` creates 8 accounts with the same password. |
| C3 | **Auto-created parent logins all use the password `password`**, with a guessable or synthetic email and no forced change. **[C]** | `svc/AdmissionService.php:214` | A stranger logs in as a parent. There is no reset or change-password screen, so parents cannot fix it. |
| C4 | **No parent or student scoping anywhere.** A parent got 200 on any student's ledger, `/fees/reports`, the CSV defaulter export, `/attendance/reports` and `/attendance/corrections`. **[P]** (test 19 fails) | `routes/web.php:157,181,184,186,146-151` | Parent changes the ID in `/fees/ledger/students/{id}` and reads another child's finances, or exports every defaulter. |
| C5 | **Teacher sees school finance** (test 4 / §1.6): any ledger, fee plans, `kpi.dues` and `kpi.collection_today` all 200. `/students/export` and the profile History tab are also open. **[P]** | `routes/web.php:157,165-181,118`; `ctl/Api/DashboardWidgetController.php:24` | A teacher reads any family's ledger and school collection totals. |
| C6 | **Dashboard widget API has no authorization at all.** **[P]** | `routes/web.php:89`; `ctl/Api/DashboardWidgetController.php:24-140` | Parent or student calls `/api/widgets/kpi.dues`, `kpi.collection_today`, `fees.collection_modes`. |
| C7 | **"Recent Activity" (last 12 audit rows with user names) is shown to every role**, including parents. **[P]** | `ctl/DashboardController.php:37-40`; `views/dashboard/index.blade.php` | §PART 4 says parents have no audit access. |
| C8 | **Any `approvals.act` holder can reject anyone's request**, including an already management-approved `pending_execution` refund. Accountant rejection of a pending_execution request succeeded. **[P]** (the probe used the generic engine branch; the typed `reject()` methods also have no role check **[C]**) | `ctl/Approvals/ApprovalController.php:126-160`; `svc/ApprovalEngine.php:123-128,220-225`; `ApprovalRequest.php:133-140`; reject methods: `FeeWaiverService.php:134`, `Accounts/RefundService.php:182`, `ReimbursementService.php:177`, `ExpenseService.php:136`, `PurchaseRequestService.php:192`, `Staff/SalaryService.php:153`, `Staff/LeaveService.php:118`, `Staff/StaffService.php:189` | Principal or Accountant kills a waiver, salary revision, appointment or approved refund, overriding Management. |
| C9 | **Principal applies management-only corrections (admission no, DOB, Aadhaar), including their own request.** **[P]** The guard requires "not management AND not admissions.approve", but the route already requires `admissions.approve`, so it never fires. | `ctl/Students/StudentController.php:378`; `routes/web.php:125` | Principal requests and approves a new admission number alone. No management step, no self-approval check, no reject action. |
| C10 | **Teacher can mark or overwrite attendance for any student.** Row `student_id`s are not checked against the section. **[P]** (test 3 fails) | `svc/AttendanceService.php:72-135` | Teacher posts their own `section_id` with another class's student IDs. The record is written under the teacher's section. |
| C11 | **Uploads and generated documents are public and unauthenticated**: student and correction documents, payslips, report cards, certificates, import CSVs, bug screenshots. A certificate returned 200 with no session. **[H]** Names are predictable: `payslips/{Y-m}/{employee_code}.html`, `report-cards/{session}/{studentId}-{examId}.html`, `certificates/{type}/{number}.html`. | `svc/Staff/PayrollService.php:57,107-110`; `Exams/ReportCardService.php:44-50`; `Certificates/CertificateService.php:128-130`; `Imports/ImportService.php:75` | Anyone enumerates salaries and child report cards. |

#### High

| # | Finding | Evidence | Failure scenario |
|---|---|---|---|
| H1 | Salary structure can be set or overwritten directly with no approval. **[C]** | `svc/Staff/SalaryService.php:25-56` (`salary.manage`: principal, accountant) | Accountant changes any salary. §1.2 and Module 14 require management approval. |
| H2 | Payment reversal needs only `fees.collect`: no approval, no second person, allowed after daily closing. **[C]** | `routes/web.php:179`; `svc/FeeCollectionService.php:98` | Accountant takes cash, then reverses the entry alone. §1.5 requires an *authorised* reversal. |
| H3 | Cumulative over-refund: the duplicate check ignores EXECUTED refunds, and only `amount <= payment.amount` is tested. **[C]** | `svc/Accounts/RefundService.php:34,49-58` | A 5,000 payment is refunded 5,000 twice through two separate requests. |
| H4 | Refunds have no maker/executor separation; the accountant requests and executes. Accounts-verify and principal-recommend stages are skipped. Ledger is not updated on execution (only `payment.notes` is edited, which also alters the "unchanged" original). The executed payment can still be reversed. **[C]** | `svc/Accounts/RefundService.php:108-180`; `FeeCollectionService.php:98` | Same money returned twice (refund plus reversal). Invoice paid amounts stay wrong. |
| H5 | Attendance correction can be re-decided, and self-approved: `reviewCorrection` never checks `pending`. Approve then reject left the correction `rejected` while attendance stayed changed. **[P]** | `svc/AttendanceService.php:154-180` | Audit and correction record contradict the live data. |
| H6 | Global search results are inserted with `innerHTML`; student names are returned raw. **[P]** raw payload in JSON, sink **[C]** (not run in a browser) | `resources/js/app.js:175`; `ctl/Api/GlobalSearchController.php:41` | A student named `<img src=x onerror=…>` runs script in Management's session (stored XSS). |
| H7 | Uploads keep the client's extension; only the sniffed MIME is checked. `.htaccess` blocks scripts but not `.html`/`.svg`. **[C]** (crafted polyglot not tried) | `svc/PublicUploadService.php:28,37`; `public/uploads/.htaccess` | Stored XSS from an uploaded `x.html` that sniffs as an allowed type. |
| H8 | Waiver approve and execute are one click, in two transactions. **[C]** | `svc/FeeWaiverService.php:110-131` | If apply throws ("exceeds open dues"), the request stays `approved` but unapplied and cannot be retried. Breaks §3.4. |
| H9 | Exam marks approval has no section or role narrowing; `exams.marks` (teacher) is enough. **[C]** | `ctl/Exams/MarksController.php:78-82`; `svc/Exams/MarksService.php:104` | Teacher approves all submitted marks of an exam, including their own (§PART 4: principal approves). |
| H10 | Attendance corrections and reports are unscoped for any `attendance.view` user (also students). **[P]** for parent and teacher | `routes/web.php:150-151` | Child attendance disclosure. |

#### Medium

| # | Finding | Evidence |
|---|---|---|
| M1 | Promote or section change within the same session returns **500** (unique `student_id, academic_session_id`). **[P]** | `ctl/Students/StudentController.php:419-460`; `mig/2026_11_16_182119*` |
| M2 | Edit form changes class, section and session directly on `students`, with no enrollment record. History is overwritten. **[C]** | `StudentController.php:222-289` |
| M3 | Leave can be filed for any `staff_id` by anyone with `staff.leave.request`; every teacher sees all leave requests. **[C]** | `svc/Staff/LeaveService.php:24-40`; `ctl/Staff/LeaveController.php:18` |
| M4 | No row lock in `approve()`/`execute()`/reimbursement pay; concurrent requests can double count approvals or execute twice. **[U]** (race not reproduced) | `svc/ApprovalEngine.php:95-118,138-169`; `Accounts/ReimbursementService.php:140-175` |
| M5 | Reimbursement pay never calls `approvals->execute`; approval stays `approved` forever. No claimant/approver/payer separation at pay. | `svc/Accounts/ReimbursementService.php:140-175` |
| M6 | Deactivated users keep access on routes without `permission:` middleware (search, widgets, session switch, notifications, bug report). No session revocation. | `app/Http/Middleware/EnsurePermission.php:18`; `routes/web.php:87-89,399` |
| M7 | `clearPermissionCache()` is never called; permissions are cached 1h. | `app/Models/User.php:65-90` |
| M8 | Audit log is ordinary Eloquent: no immutability, DB guard or hash chain. §22 "tamper-resistant" not met. | `app/Models/AuditLog.php:25`; `mig/2026_11_16_180757*` |
| M9 | Failed logins not audited; no account lockout; only 10/min throttle. | `ctl/Auth/LoginController.php:27-31`; `routes/web.php:77` |
| M10 | Payroll rerun hard-deletes payslips. | `svc/Staff/PayrollService.php:43` |
| M11 | `closeDay` silently overwrites an earlier closing for any date. | `svc/FeeCollectionService.php:176` |
| M12 | Receipt, invoice, voucher, refund numbers use `count()+1` (collision under concurrency). **[C/U]** | `FeeCollectionService.php:~266`; `FeeStructureService.php:252`; `RefundService.php:195`; `ReimbursementService.php:188` |
| M13 | SMTP password is decrypted into the settings cache (database cache store). SMTP settings are not applied to Laravel mail config (no consumer found). | `svc/SettingsService.php:28-50`; grep: only `SchoolSettingsController` uses group `smtp` |
| M14 | Student CSV export and fee report export are not logged; spec requires audit. | `StudentController.php:492`; `ctl/Fees/FeeReportController.php` |
| M15 | `Cache::flush()` on waiver and collection clears the whole cache, including rate limiter state. | `FeeWaiverService.php:208`; `FeeCollectionService.php:275` |
| M16 | `user_agent` and `reason` are `string(255)` under MySQL strict mode; a long UA makes the audit insert fail. **[U]** | `mig/2026_11_16_180757*:22,24`; `svc/AuditLogger.php:39` |
| M17 | FKs cascade from users and students to approvals and payments, so a DB-level delete destroys financial history. | `mig/2026_11_16_184311*` |
| M18 | Reseeding roles uses `sync()` and wipes any custom role permissions. | `database/seeders/RolesAndPermissionsSeeder.php:165` |

---

### 1. Requirements

Status: **Done**, **Partial**, **Missing**. "Mgmt bypass" = `User::hasPermission` returns true for management (`app/Models/User.php:91-115`) plus `Gate::before` (`app/Providers/AppServiceProvider.php:26`).

#### 1.1 Roles

| Requirement | Status | Evidence | Missing |
|---|---|---|---|
| Mgmt 1, Mgmt 2, Principal, IT, Accountant, Office, Teacher, Parent, Student roles | Done | `RolesAndPermissionsSeeder.php:16+` | Student has no demo user or portal |
| Two management accounts, equal rights, separate logins | Done | Mgmt bypass; `DemoUsersSeeder.php` | No rule limiting one user per management role |

#### 1.2 Management

| Requirement | Status | Evidence | Missing |
|---|---|---|---|
| View every module and record | Partial | Mgmt bypass | Some modules have no screen (users, audit detail, history of decided approvals) |
| Create/edit/manage students and staff | Done | `routes/web.php:114-144,276-319` | |
| View all financial information | Partial | `routes/web.php:157-240` | Missing reports and monthly views |
| Approve/reject financial requests | Partial | `ApprovalController.php:62-160` | Some stages only on module screens; non-management can reject (C8) |
| Approve scholarships and waivers | Done | `FeeWaiverService.php:110` | No "return for correction" |
| Approve refunds and reimbursements | Done | `RefundService.php:108`; `ReimbursementService.php:115` | |
| Approve concessions and adjustments | Partial | waiver type `concession` | No other adjustment/write-off flow; reversal unapproved (H2) |
| Approve expenses and purchases | Done | `ExpenseService.php:77`; `PurchaseRequestService.php:129` | |
| Approve fee structure changes | Done | `FeeStructureService.php:105` | Approve and publish not separated |
| Approve salary changes | Partial | `SalaryService.php:112` | Direct overwrite bypass (H1) |
| Approve sensitive corrections | Missing | `StudentController.php:373-417` | Management step not enforced (C9); no queue; not in engine |
| Manage user roles and permissions | **Missing** | `routes/web.php:397` placeholder view | Everything |
| View all reports and audit logs | Partial | `routes/web.php:381-396` | No old/new values, IP, reason in audit screen; many reports absent |
| Manage sessions and school settings | Partial | `routes/web.php:93-112` | No close/reopen session; no approval-threshold UI |
| Authorise archival and restoration | **Missing** | archive routes only; no restore route exists | Restore; management authorisation of archive |
| Routine: either M1 or M2 | Done | `ApprovalEngine.php:82-121` | |
| High-risk: configurable both | Partial | `ApprovalEngine.php:99`; threshold in `ExpenseService.php:41`, `RefundService.php:62`, etc. | Waivers never dual; salary, leave, appointment, fee structure not configurable; does not check the two are M1 and M2 |
| No same approval twice | Done | `ApprovalEngine.php:89-93,254` | No lock (M4) |
| No self-approval (maker-checker) | Partial | `ApprovalEngine.php:237` | Not in student or attendance corrections, marks |
| Management cannot erase/modify audit logs | Partial | no route/UI | No technical protection (M8) |
| Approval rules configurable without code | Partial | setting `finance.dual_approval_threshold` (`SettingsSeeder.php:60`) | Seed/DB only; flows hardcoded; `config/students.php` sensitive fields need a deploy |

#### 1.3 Principal can

| Requirement | Status | Evidence | Missing |
|---|---|---|---|
| Admissions | Done | seeder `principal`; `routes/web.php:114-144` | |
| Student profiles and records | Done | `students.*` | Records archive without reason |
| Classes, sections, sessions | Done | `classes.manage`; `routes/web.php:100-112` | No session close |
| Allocate teachers | Partial | `ctl/Academic/ClassController.php` | Completeness not audited here [U] |
| Timetable | Done | `timetable.manage`; `routes/web.php:271-275` | No sidebar item |
| Attendance | Done | `attendance.*` incl. `mark_all` | |
| Approve attendance corrections | Partial | `routes/web.php:153-154` | H5 |
| Examinations and report cards | Partial | `routes/web.php:242-260` | No correction route |
| Approve results | Partial | `exams.publish` | H9 |
| Homework | Done | `homework.manage` | |
| Staff attendance and leave | Done | `staff.attendance.mark`, `staff.leave.approve` | |
| Notices and communication | Done | `communication.notice.manage` | |
| Complaints and parent requests | Partial | `routes/web.php:342-349` | No parent request queue for profile changes |
| Promotions and transfers | Partial | `StudentController.php:419-490` | M1; no TC link |
| View fees and dues | Done | `fees.ledger.view` | |
| Initiate/recommend financial requests | Partial | `fees.waiver.request/recommend` | No refund request permission; cannot initiate expense [U] |
| Approve routine non-financial requests | Partial | leave, corrections | No generic request type |
| School reports and dashboards | Partial | `reports.academic/hr` | |

#### 1.3 Principal cannot

| Requirement | Status | Evidence | Gap |
|---|---|---|---|
| Approve/execute refunds | Done | `RefundService.php:108-145` | Can still **reject** (C8) |
| Approve/execute reimbursements | Done | `ReimbursementService.php:115-160` | Can reject (C8) |
| Approve scholarships alone | Done | `FeeWaiverService.php:110` explicit block; test exists | Can reject |
| Approve waivers alone | Done | same | Can reject |
| Approve concessions/discounts | Done | same | |
| Change approved fee structures | Done | `FeeStructureService.php:105` | |
| Approve write-offs | Done (no write-off feature) | | |
| Modify approved financial transactions | Partial | no `fees.collect` | Can set salary structures (H1) |
| Permanently delete records | Done | no routes | Draft fee plan delete only for `structure.prepare` |
| Delete/modify audit history | Done (no UI) | | M8 |
| Change management permissions/accounts | Done, trivially | no user management exists | Must be enforced when built |
| Bypass approval engine | **Missing** | C9, H1; marks, attendance corrections outside engine | |

#### 1.4 IT Operator

| Requirement | Status | Evidence | Missing |
|---|---|---|---|
| Create accounts on approved requests | Missing | `routes/web.php:397` | All |
| Reset passwords | Missing | no flow | All |
| Manage approved imports/exports | Partial | `imports.run/commit`; `routes/web.php:387-395` | No approval step; batches not scoped by uploader |
| Configure classes/sessions | Done | `classes.manage` | "Where authorised" not configurable |
| Technical settings | Partial | SMTP, sidebar | Settings menu hidden from IT (**[P]**: page 200, sidebar item absent; `SidebarItemsSeeder.php:30` keys on `settings.identity`); SMTP unused (M13); `settings.dashboard` has no UI |
| Monitor backups | **Missing** | `ctl/Health/HealthMonitorController.php` | No backup at all |
| Monitor system health | Partial | same | No failed jobs, disk alerting only basic |
| Manage approved templates | Partial | `communication.templates` | No approval, no audit |
| View technical logs | Missing | | Activity screen shows business audit instead |
| Maintain user access | Missing | | All |
| Cannot approve financial requests | Done | no `approvals.act`; test exists | |
| Cannot change financial transactions | Partial | no `fees.collect` | `imports.commit` creates fee heads; `reports.financial` gives exports |
| Cannot approve waivers/scholarships | Done | | |
| Cannot permanently delete | Done | | |
| Cannot bypass workflows | Partial | | `imports.commit` writes students/staff directly |
| Cannot modify audit logs | Done (no UI) | | M8 |

#### 1.5 Accountant

| Requirement | Status | Evidence | Missing |
|---|---|---|---|
| Create fee invoices | Partial | `FeeStructureService.php:152` (auto) | No manual invoice screen [U] |
| Record cash / verified UPI | Done / Partial | `fees.collect` | No separate UPI verify step |
| Generate receipts | Done | `FeeCollectionService.php` | |
| View ledgers | Done | `routes/web.php:181` | |
| Prepare financial reports | Partial | `routes/web.php:183-188` | Many reports absent |
| Verify refund requests | Missing | `fees.refund.verify` defined, never used | Verify stage |
| Prepare reimbursement requests | **Missing** | accountant lacks `accounts.reimburse.request` | Permission |
| Record approved refunds and expenses | Done | `RefundService.php:133`; `ExpenseService.php:102` | |
| Reconcile payments | Missing | closing only | Reconciliation |
| Daily collection reports | Done | `closeDay`, reports | M11 |
| Cannot approve own refund/reimbursement | Done | self-block; tests | |
| Cannot approve waivers/scholarships | Done | | Can reject (C8) |
| Cannot change fee structures | Done | | |
| Cannot delete receipts/transactions | Done | no routes | |
| Cannot change approved entries without authorised reversal | **Missing** | H2 | Authorisation |

#### 1.6 Teacher

| Requirement | Status | Evidence | Missing |
|---|---|---|---|
| View assigned classes | Partial | `classes.view` | Sees all classes |
| View assigned students | Missing | `students.view` unscoped | Scoping |
| Mark attendance | Partial | `AttendanceService.php:55` | C10 |
| Correction requests | Partial | `routes/web.php:152` | No ownership check |
| Enter and submit marks | Done | `MarksController.php:26-75` | |
| Assign homework | Done | `homework.manage` | |
| View timetable | Partial | timetable route | No sidebar item; needs `classes.view` or manage [U] |
| Submit leave | Partial | `LeaveService.php:24` | M3 |
| View authorised student info | Missing | full profile, documents, history | Field restriction |
| No school-wide finance or admin settings | **Missing** (finance) / Done (settings) | C5 | |

#### 1.7 Parent

| Requirement | Status | Evidence | Missing |
|---|---|---|---|
| View linked children | **Missing** | `guardians.user_id` is set, never used for scoping | Portal, child switcher |
| Attendance | Missing (shows all) | C4 | Own-child view |
| Fees and dues | Missing (shows all) | C4 | |
| Pay online | Missing | | |
| Download receipts | Missing for parent [U on route access] | | |
| Report cards | Missing (shows all) | `routes/web.php:252-256` | |
| Homework | Missing | parent lacks permission | |
| Notices | Partial | `communication.view` also exposes communication screens | |
| Leave requests | Missing | staff leave only | |
| Complaints | Partial | parent create form 200 **[P]** | Any `student_id` accepted |
| Profile correction requests | Missing | needs `students.update` | |
| Never access another's child | **Missing** | C4 | |

#### Module 01 Dashboards

Implemented in `DashboardController.php`, `Api/DashboardWidgetController.php`, `views/dashboard/index.blade.php`.

| Item | Status | Missing / note |
|---|---|---|
| Total active students | Done | `kpi.students` |
| Class-wise strength | Missing | |
| New admissions | Partial | Only new enquiry count |
| Withdrawals | Missing | |
| Daily attendance | Done | Card rendered for every role |
| Staff attendance | Partial | API only; widget not seeded or rendered |
| Collection today | Done | |
| Monthly collection | Missing | |
| Outstanding fees | Done | Cache key ignores session |
| Pending financial approvals | Partial | "Today Tasks" mixes all types, not today, omits pending_verify |
| Pending scholarships / waivers | Missing | |
| Pending refunds / reimbursements | Partial | `accounts.pending_payouts` seeded, never rendered |
| Approved and rejected requests | Missing | |
| Monthly expenses | Missing | |
| Exam performance | Missing | |
| Notices and alerts | Missing | "Custom alerts" is Phase 0 placeholder text; "Delete alert" is a demo button (`index.blade.php:15,82-83`) |
| Role verification / permitted data | **Missing** | C6, C7; hardcoded "+ Inquiry" etc. buttons for all roles (`index.blade.php:8`) |
| Management overview | Partial | above gaps |
| Principal view with restricted finance | Partial | |
| Accountant: collection, dues, expenses, transactions | Partial | no expenses or transactions |
| Teacher: assigned classes, attendance, work | Missing | school-wide numbers shown instead |
| IT: health, tasks, user tasks | Missing | |

#### Module 21 Users and permissions

`/modules/users` is a placeholder view (`routes/web.php:397`).

| Function | Status | What exists |
|---|---|---|
| Create user | Missing | Only seeders and auto parent link |
| Assign role | Missing | `users.role_id` |
| Individual permissions | Missing | `user_permission` table and override code (`User.php:37`), no UI |
| Activate/deactivate | Missing | `is_active` checked at login |
| Reset password | Missing | `password_reset_tokens` table only |
| Lock/unlock | Missing | |
| Login history | Missing | `auth.login` audit rows visible only via activity filter |
| Last login | Missing | `last_login_at` saved, not shown |
| Manage / revoke sessions | Missing | `sessions` table |
| Access restrictions | Missing | |
| Approval delegation | Missing | |
| Request → role → activate → set password workflow | Missing | |
| Management permissions unchangeable by Principal/IT | Not yet applicable | Must be designed in; IT already holds `users.manage` |

#### Module 22 Audit and security

| Field / rule | Status | Evidence / gap |
|---|---|---|
| Unique event ID | Done | `AuditLog.event_uuid` |
| User ID, role | Done | `AuditLogger.php:27-41` |
| Action, module | Done | |
| Record ID | Partial | omitted for settings.identity/smtp/sidebar (null model) |
| Previous / new value | Partial | missing on sidebar, withdraw (old), guardian edits, approval transitions (no previous status), session create |
| Reason | Partial | rarely passed |
| Date/time | Done | UTC/app timezone displayed raw |
| Approval reference | Partial | not on engine-executed business changes consistently |
| IP/device | Done | M16 |
| Every important action recorded | Partial | No audit: failed login, session switch, exports (students, fee report), bug report, notification template edit, Homework/Timetable/Exam/Marks/ReportCard services (no AuditLogger in `svc/Exams/*`, `svc/Academic/*` services; some homework controller logging only) |
| Protected records (13 kinds) | Partial | No permanent-delete routes for any; no DB guard; cascades (M17); payslip delete (M10) |
| No permanent-delete permission | Done | none in seeder |
| Archive/deactivate/correct/reverse | Partial | see Part 5 |
| Tamper-resistant, separated | **Missing** | M8 |

#### Part 3.1 Statuses (`app/Models/ApprovalRequest.php:48-70`)

| Spec | Code | Status |
|---|---|---|
| Draft | `draft` | Partial (not used by approval screens) |
| Submitted | `submitted` | Partial (constant; requests skip to next stage) |
| Under Verification | `pending_verify` | Done |
| Pending Principal Recommendation | `pending_recommend` | Done |
| Pending Management Approval | `pending_approval` | Done |
| Pending Second Management Approval | `pending_second_approval` | Done |
| Returned for Correction | none | **Missing** |
| Approved | `approved` | Done |
| Rejected | `rejected` | Done |
| Pending Execution | `pending_execution` | Done (mainly refunds) |
| Executed | `executed` | Done |
| Cancelled | `cancelled` | Partial: unreachable, `cancel()` has no caller and no actor check (`ApprovalEngine.php:171`) |
| Archived | none | **Missing** |
| (extra) | `pending` | Not in spec |

#### Part 3.2 Functions

| Function | Status | Evidence / gap |
|---|---|---|
| Create | Done | `ApprovalEngine.php:19` |
| Submit | Partial | `:58` |
| Assign verifier | Missing | |
| Add recommendation | Done | `:74` |
| Approve | Done | `:82` |
| Reject | Partial | `:123`; no role check, reason optional (C8) |
| Return for correction | Missing | |
| Re-submit | Missing | |
| Request second approval | Partial | automatic only, `:99` |
| Execute approved action | Partial | `:138`; UI/route only refunds via `/approvals/{id}/execute`, and no execute form on the approvals page |
| Cancel | Missing (dead code) | `:171` |
| View complete history | Partial | per-request action list; decided requests are not listed (`ApprovalController.php:25-43`) |
| Notify users | Missing | no notify call in any approval service |
| Approval limits | Missing | only dual threshold |
| Dual approval | Partial | |
| Prevent self-approval | Done in engine | `:237`; absent outside it |

#### Part 3.3 Record fields (`mig/2026_11_16_184311*`)

| Field | Status | Column / gap |
|---|---|---|
| Request ID | Done | `id`; `APR-{id}` computed (`ApprovalRequest.php:152`) |
| Type | Done | `type` |
| Requesting user | Done | `created_by` |
| Student/staff/vendor ref | Partial | `subject_type/id` |
| Amount | Done | `amount` |
| Reason | Partial | no column; per module or in `payload`; **not shown to approver** |
| Attachments | Missing | |
| Verification status | Partial | derived from `approval_actions` |
| Recommendation status | Partial | derived |
| Approver IDs | Done | `approval_actions.actor_id` |
| Decisions | Done | `action` |
| Comments | Done (optional) | `decision_note` |
| Timestamps | Done | `created_at` |
| Execution status | Partial | `status`, `executed_at/by` |
| Execution reference | Missing | only in module tables/payload |
| Audit event references | Missing | `audit_logs.approval_reference` points the other way |

**3.4 Approve ≠ execute:** Partial. Refund is separated. Waiver (H8) and fee structure (`FeeStructureService.php:117-118`) auto-execute. Leave, salary, appointment apply on approval. Reimbursement, expense, purchase execute outside the engine or partly.

**Workflows that bypass the common engine:** student corrections, attendance corrections, marks approval/result publish, direct salary structure, payment reversal, daily closing, certificates, imports, archive/withdraw.

#### Part 5

| Action | Status | Notes |
|---|---|---|
| Edit (before finalised) | Partial | No "finalised" concept for students; M2 |
| Correction request | Partial | student and attendance only; marks has a service method with no route (`MarksService.php:131`); none for finance |
| Reverse | Partial | payments only; no approval (H2) |
| Cancel | Partial | certificates only; approval requests cannot be cancelled |
| Archive | Partial | students, staff, fee plans, holidays (deactivate); no reason, no authorisation |
| Restore | **Missing** | no route or UI anywhere; no SoftDeletes |
| No ordinary permanent delete | Partial | `FeePlanController.php:260` hard-deletes draft plans (audited first); `PayrollService.php:43`; `ImportService.php:93` import rows |
| Exceptional disposal process | Missing | |

#### Cross-cutting

| Area | Status | Notes |
|---|---|---|
| Auth: login/logout | Done | session regenerated, inactive blocked |
| Auth: reset, change, activation, 2FA, lockout | Missing | |
| Settings: identity | Done | logo upload |
| Settings: SMTP | Partial | stored, not used (M13) |
| Settings: sidebar | Partial | top-level items only; can disable Settings/Users itself; audit has no values |
| Settings: dashboard, approval rules, attendance window | Missing | `academic.attendance_edit_window_hours` not seeded, default 6 (`AttendanceService.php:24`) |
| Global search | Partial | menu + students only; unscoped for teachers; no staff, receipts, requests; H6 |
| Health monitor | Partial | DB, cache, queue count, WhatsApp, disk, bug list. No backups, logs, bug status/assignment (`assigned_to` unused); severity and screenshot not displayed |
| Activity monitor | Partial | When/User/Module/Action only; no values, IP, reason, export; IT and Principal see everything; no "own activity" view for accountant/teacher |
| Session switching | Partial | any user, any session, no audit (`SessionSwitchController.php:13-16`); many queries ignore it |
| Sidebar | Partial | no items for homework, timetable, notifications, fee estimate, academic sessions; label "User Permissions" vs page "Users & Permissions" |
| Hindi/English | Missing in UI | only sidebar `label_hi` and `*_hi` columns; `resources/lang/{en,hi}` empty; no SetLocale |

#### Developer acceptance tests in scope

| # | Scenario | Verdict | Note |
|---|---|---|---|
| 7 | M1 approves routine waiver | Done (tested) | |
| 8 | M2 approves routine waiver | Done (tested) | |
| 9 | Dual not executable before both | Partial | engine blocks (`ApprovalEngine.php:144`, tested); waivers can never be dual |
| 10 | Refund not executed twice | Done sequentially | no lock (M4); but H3 refunds the same payment twice |
| 15 | IT cannot bypass approvals | Partial | cannot approve; `imports.commit` writes directly |
| 16 | Principal cannot change management permissions | Passes trivially | no feature, no test |
| 17 | No normal permanent delete | Partial | no student/payment delete; M10, M17 |
| 18 | Sensitive corrections record before/after | Partial | student and attendance corrections do; guardian, withdraw, salary direct, sidebar do not |
| 20 | Previous sessions accessible | Partial | retained and switchable; not all screens honour it |
| 23 | Financial approvals have user, time, decision | Partial | engine yes; reversal, direct salary are not approvals |

---

### 2. Roles and permissions as seeded

`✔*` = granted in code by management bypass (no `role_permission` rows).

| Permission | M1 | M2 | Prin | IT | Acct | Office | Teach | Parent | Student |
|---|---|---|---|---|---|---|---|---|---|
| dashboard.view | ✔* | ✔* | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| students.view | ✔* | ✔* | ✔ | ✔ | ✔ | ✔ | ✔ | · | · |
| students.create | ✔* | ✔* | ✔ | · | · | ✔ | · | · | · |
| students.update | ✔* | ✔* | ✔ | · | · | ✔ | · | · | · |
| students.archive | ✔* | ✔* | ✔ | · | · | ✔ | · | · | · |
| admissions.view | ✔* | ✔* | ✔ | · | · | ✔ | · | · | · |
| admissions.create | ✔* | ✔* | ✔ | · | · | ✔ | · | · | · |
| admissions.approve | ✔* | ✔* | ✔ | · | · | · | · | · | · |
| attendance.view | ✔* | ✔* | ✔ | · | · | · | ✔ | ✔ | ✔ |
| attendance.mark | ✔* | ✔* | ✔ | · | · | · | ✔ | · | · |
| attendance.mark_all | ✔* | ✔* | ✔ | · | · | · | · | · | · |
| attendance.correct.request | ✔* | ✔* | ✔ | · | · | · | ✔ | · | · |
| attendance.correct.approve | ✔* | ✔* | ✔ | · | · | · | · | · | · |
| fees.ledger.view | ✔* | ✔* | ✔ | · | ✔ | · | · | ✔ | · |
| fees.collect | ✔* | ✔* | · | · | ✔ | · | · | · | · |
| fees.structure.prepare | ✔* | ✔* | · | · | ✔ | · | · | · | · |
| fees.structure.approve | ✔* | ✔* | · | · | · | · | · | · | · |
| fees.waiver.request | ✔* | ✔* | ✔ | · | ✔ | ✔ | · | · | · |
| fees.waiver.verify | ✔* | ✔* | · | · | ✔ | · | · | · | · |
| fees.waiver.recommend | ✔* | ✔* | ✔ | · | · | · | · | · | · |
| fees.waiver.approve | ✔* | ✔* | · | · | · | · | · | · | · |
| fees.refund.request | ✔* | ✔* | · | · | ✔ | · | · | · | · |
| fees.refund.verify | ✔* | ✔* | · | · | ✔ | · | · | · | · |
| fees.refund.approve | ✔* | ✔* | · | · | · | · | · | · | · |
| fees.refund.execute | ✔* | ✔* | · | · | ✔ | · | · | · | · |
| exams.view | ✔* | ✔* | ✔ | · | · | · | ✔ | ✔ | ✔ |
| exams.manage | ✔* | ✔* | ✔ | · | · | · | · | · | · |
| exams.marks | ✔* | ✔* | ✔ | · | · | · | ✔ | · | · |
| exams.publish | ✔* | ✔* | ✔ | · | · | · | · | · | · |
| homework.manage | ✔* | ✔* | ✔ | · | · | ✔ | ✔ | · | · |
| timetable.manage | ✔* | ✔* | ✔ | · | · | · | · | · | · |
| classes.view | ✔* | ✔* | ✔ | ✔ | · | ✔ | ✔ | · | · |
| classes.manage | ✔* | ✔* | ✔ | ✔ | · | · | · | · | · |
| staff.view | ✔* | ✔* | ✔ | ✔ | ✔ | ✔ | ✔ | · | · |
| staff.manage | ✔* | ✔* | ✔ | · | · | ✔ | · | · | · |
| staff.appoint.verify | ✔* | ✔* | ✔ | · | · | · | · | · | · |
| staff.appoint.approve | ✔* | ✔* | · | · | · | · | · | · | · |
| staff.attendance.mark | ✔* | ✔* | ✔ | · | · | · | · | · | · |
| staff.leave.request | ✔* | ✔* | ✔ | · | · | ✔ | ✔ | · | · |
| staff.leave.approve | ✔* | ✔* | ✔ | · | · | · | · | · | · |
| salary.manage | ✔* | ✔* | ✔ | · | ✔ | · | · | · | · |
| salary.revise.approve | ✔* | ✔* | · | · | · | · | · | · | · |
| payroll.run | ✔* | ✔* | · | · | ✔ | · | · | · | · |
| reports.hr | ✔* | ✔* | ✔ | · | ✔ | · | · | · | · |
| accounts.view | ✔* | ✔* | ✔ | · | ✔ | · | · | · | · |
| accounts.reimburse.request | ✔* | ✔* | ✔ | · | · | · | ✔ | · | · |
| accounts.reimburse.approve | ✔* | ✔* | ✔ | · | · | · | · | · | · |
| accounts.purchase.request | ✔* | ✔* | ✔ | · | · | ✔ | · | · | · |
| accounts.purchase.approve | ✔* | ✔* | · | · | · | · | · | · | · |
| accounts.expense.manage | ✔* | ✔* | · | · | ✔ | · | · | · | · |
| communication.view | ✔* | ✔* | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | · |
| communication.templates | ✔* | ✔* | · | ✔ | · | · | · | · | · |
| communication.dispatch.view | ✔* | ✔* | · | ✔ | · | · | · | · | · |
| communication.dispatch.retry | ✔* | ✔* | · | ✔ | · | · | · | · | · |
| communication.notice.manage | ✔* | ✔* | ✔ | · | · | ✔ | · | · | · |
| communication.complaint.manage | ✔* | ✔* | ✔ | · | · | ✔ | · | · | · |
| communication.alerts.manage | ✔* | ✔* | · | ✔ | · | · | · | · | · |
| certificates.view | ✔* | ✔* | ✔ | · | · | ✔ | · | · | · |
| certificates.issue | ✔* | ✔* | ✔ | · | · | ✔ | · | · | · |
| certificates.cancel | ✔* | ✔* | ✔ | · | · | ✔ | · | · | · |
| reports.academic | ✔* | ✔* | ✔ | ✔ | · | · | · | · | · |
| reports.financial | ✔* | ✔* | · | ✔ | ✔ | · | · | · | · |
| imports.run | ✔* | ✔* | ✔ | ✔ | ✔ | ✔ | · | · | · |
| imports.commit | ✔* | ✔* | · | ✔ | · | · | · | · | · |
| approvals.act | ✔* | ✔* | ✔ | · | ✔ | · | · | · | · |
| activity.view | ✔* | ✔* | ✔ | ✔ | · | · | · | · | · |
| audit.view | ✔* | ✔* | · | · | · | · | · | · | · |
| users.manage | ✔* | ✔* | · | ✔ | · | · | · | · | · |
| permissions.manage | ✔* | ✔* | · | · | · | · | · | · | · |
| settings.identity | ✔* | ✔* | · | · | · | · | · | · | · |
| settings.smtp | ✔* | ✔* | · | ✔ | · | · | · | · | · |
| settings.sidebar | ✔* | ✔* | · | ✔ | · | · | · | · | · |
| settings.dashboard | ✔* | ✔* | · | ✔ | · | · | · | · | · |
| health.view | ✔* | ✔* | · | ✔ | · | · | · | · | · |
| holidays.view | ✔* | ✔* | ✔ | ✔ | · | ✔ | ✔ | ✔ | ✔ |
| holidays.manage | ✔* | ✔* | ✔ | ✔ | · | ✔ | · | · | · |

Never checked anywhere: `audit.view`, `fees.refund.verify`, `permissions.manage`, `settings.dashboard`.
Assigned to no role (management only): `fees.structure.approve`, `fees.waiver.approve`, `fees.refund.approve`, `staff.appoint.approve`, `salary.revise.approve`, `accounts.purchase.approve`, `audit.view`, `permissions.manage`, `settings.identity`.

#### Deviations from the PART 4 matrix

Matrix text taken from `pdftotext -table` of the PDF (the plain-text copy is garbled).

| Function | Spec (Principal / IT / Accountant / Teacher / Parent) | Actual deviation |
|---|---|---|
| All school records | Operational / Technical / Financial / Assigned / Own child | Teacher and Parent not restricted |
| Admissions | Approve / Support / View / No / Apply | Accountant has no `admissions.view`; Office full (not in matrix); Parent cannot apply; IT none |
| Student profiles | Manage / Support / Limited / Assigned / Own child | Accountant and Teacher see full profile, history, export; Parent no profile |
| Class management | Full / Configure / No / View / No | matches |
| Student attendance | Full / Support / No / Assigned / Own child | IT none; Teacher C10; Parent and Student see all |
| Attendance corrections | Approve / No / No / Request / Request | Parent cannot request |
| Examination | Approve / Support / No / Enter / View | Teacher can approve marks; Parent sees all; IT none |
| Fee configuration | Propose/View / No / Prepare / No / No | Principal cannot propose (no `structure.prepare`); Teacher, Office, IT can view plans via group permission (IT via `students.view`) |
| Fee collection | View / No / Execute / No / Pay | Teacher, Office, IT reach ledgers; no parent payment |
| Waiver / Scholarship | Recommend / No / Verify / No / Request | Office can also request (extra); Parent cannot request; Principal and Accountant can reject |
| Refund | Recommend / No / Verify+Execute / No / Request | Principal has no recommend stage; no verify stage; Parent cannot request |
| Reimbursement | Recommend / No / Verify+Execute / No / No | Teacher can request (matrix says No; Module 10 says Yes: spec conflict) |
| Expenses/purchases | Recommend / No / Record+Execute / Request / No | Teacher cannot request purchases; Office and Principal can |
| Staff appointment | Recommend / Create account / No / No / No | IT cannot create account; Office creates staff (Module 14, fine) |
| Salary changes | Recommend / No / Record / No / No | **Principal and Accountant can set salary directly** |
| Staff leave | Approve / No / No / Request / No | Accountant can reject via `approvals.act`; accountant cannot request own leave |
| Parent communication | Full / Support / Financial messages / Assigned / Receive | Accountant not limited to financial; Teacher view only |
| Reports | Operational / Technical / Financial / Assigned / Own child | **IT has `reports.financial`**; Teacher none; Parent reaches fee reports |
| User permissions | No / Limited / No / No / No | IT `users.manage` (placeholder only) |
| Audit logs | View permitted / Technical only / Own / Own / No | IT and Principal see all; Accountant/Teacher no own view; **everyone sees dashboard feed** |
| Permanent deletion | Not available | matches at route level |

---

### 3. Form field inventory

Req = required. All POST forms carry CSRF.

| Screen / route | Input (label) | Type | Req | Server rule | DB column | Mismatch |
|---|---|---|---|---|---|---|
| Login `POST /login` | email (Email) | email | Y | required,email | users.email | pre-filled (C2) |
| | password (Password) | password | Y | required,string | users.password | pre-filled |
| | remember | checkbox | N | boolean() | users.remember_token | |
| Logout | none | | | | | |
| Session switch `POST /session/switch` (desktop + mobile select) | academic_session_id | select | Y | required,integer,exists | session only | no audit |
| Search `GET /search` | q (placeholder "Search… Ctrl+/") | search | Y | min 2 chars | none | no `name`-based form |
| Settings identity | name_en | text | Y | max 180 | settings identity.name_en | |
| | name_hi | text | N | max 180 | identity.name_hi | |
| | short_name | text | N | max 40 | identity.short_name | also used in document numbering |
| | address | textarea | N | max 500 | identity.address | |
| | phone | text | N | max 30 | identity.phone | no format rule |
| | email | email | N | email,max 120 | identity.email | |
| | logo ("Logo (public/uploads/school/logo)") | file | N | image,max 2048 | identity.logo_path | label exposes path; name differs from key |
| Settings SMTP | host | text | N | max 120 | smtp.host | saved, unused |
| | port | number | N | 1-65535 | smtp.port | |
| | encryption | text | N | max 20 | smtp.encryption | free text, should be a select |
| | username | text | N | max 120 | smtp.username | |
| | password | password | N | max 255 | smtp.password (encrypted) | blank keeps; cannot clear |
| | from_name / from_address | text / email | N | max 120 / email | smtp.* | |
| Settings sidebar | items[i][id] | hidden | Y | exists:sidebar_items | id | |
| | items[i][label_en] | text | Y | max 80 | sidebar_items.label_en | no column headers or labels |
| | items[i][label_hi] | text | N | max 80 | label_hi | |
| | items[i][sort_order] | number | Y | min 0 | sort_order | |
| | items[i][is_active] | checkbox | N | boolean | is_active | children, icon, permission_key not editable |
| Bug report `POST /health/bugs` | title | text | Y | max 200 | bug_reports.title | form only on health page (health.view) though route allows any user |
| | steps | textarea | N | string, no max | steps | |
| | severity | select | N | low/normal/high/critical | severity | not displayed afterwards |
| | screenshot | file | N | image,max 5120 | screenshot_path | not displayed |
| | (none) | | | | status, assigned_to | columns with no input |
| Activity filter `GET /activity` | module, user_id, from, to | select, select, datepicker | N | none (casts) | audit_logs | no visible labels; users capped at 200; no action/record filter |
| Approval approve | note (placeholder "Optional note") | textarea | N | max 500 | approval_actions.decision_note | shown even when status cannot be approved |
| Approval reject | note (placeholder "Reason") | textarea | N | nullable,max 500 | decision_note | placeholder says Reason, not required |
| Approval execute `POST /approvals/{id}/execute` | reference, note | none | Y / N | required max 100 / max 500 | payload, note | **route has no form on approvals page** |
| Waiver verify/recommend/approve/reject | none | buttons | | note nullable max 500 | decision_note | **validated input has no field**: comments can never be entered |
| Refund execute (accounts/refunds/show) | reference | text | Y | max 100 | refunds reference | |
| Payment reverse (ledger) | reason | text | Y | max 500 | reversal fields / audit | |
| Student correction request | field_key | select | Y | in config keys | student_correction_requests.field_key | |
| | new_value | text | Y | string,max 255 | new_value | **no per-field type check** (bad date for DOB, duplicate only checked for admission_no at approval) |
| | reason | text | Y | max 500 | reason | |
| | supporting_document | file | N | jpg/jpeg/png/pdf,5120 | document_path | spec requires it; stored public |
| | (none) | | | | old_value, status, requires_management, requested_by, approved_by, applied_at | system set |
| Correction approve | none | button | | | | no comment, no reject button or route |
| Withdraw | withdrawal_date | date | Y | date | students.withdrawal_date | no upper/lower bound |
| | withdrawal_reason | text | Y | max 255 | withdrawal_reason | |
| | transfer_to_school | text | N | max 180 | transfer_to_school | |
| Promote | academic_session_id, school_class_id, section_id | selects | Y | exists | students + enrollments | M1 |
| Mark inactive / Archive | none | button | | | status | no reason |
| Attendance correction (reports rows) | new_status | select | Y | present/absent/late/leave | attendance_corrections.new_status | |
| | reason | text | Y | max 500 | reason | |
| Attendance correction approve/reject | (review_notes) | none | N | reject nullable; approve unvalidated | review_notes | **column has no input** |
| Certificate cancel | cancel_reason | textarea | Y | max 1000 | certificates.cancel_reason | |
| Users and permissions | **no forms** | | | | users, user_permission | whole module |

---

### 4. Naming inconsistencies

| Area | Inconsistency |
|---|---|
| Module name | Sidebar "User Permissions", page "Users & Permissions", route `users.index`, URL `/modules/users`, permission `users.manage` + unused `permissions.manage` |
| Audit | Table `audit_logs`, permission `audit.view` (unused) vs `activity.view`, screen "Activity Monitor", widget `activity.feed` |
| Health | Sidebar "Bug & Health Monitor", route `health.index`, table `bug_reports` |
| Permission labels | `accounts.reimburse.approve` is labelled "Recommend reimbursement"; `accounts.purchase.approve` "Recommend purchase" (and principal recommends by role check instead) |
| Permission verbs | `*.correct.request/approve` vs `staff.appoint.verify` (also used to recommend, `routes/web.php:287-288`) vs `salary.revise.approve` vs `staff.leave.approve` |
| Plurals | `homework.manage`, `staff.*`, `salary.*`, `payroll.*` singular; `students.*`, `fees.*`, `exams.*` plural |
| Statuses | `pending_verify`/`pending_recommend`/`pending_approval` vs UI "Under Verification / Pending Principal Recommendation / Pending Management Approval"; extra `pending`; module tables (`refunds`, `reimbursements`, `expenses`) default `pending` while approvals use `pending_approval` |
| Status pill CSS | No style for `pending_*`, `executed`, `cancelled` (`resources/css/app.css:414-418`) |
| Request types | `fee_waiver` covers waiver and concession; `scholarship` separate; `fee_structure_publish` is a verb phrase; no correction types |
| Reason fields | `note`, `decision_note`, `reason`, `cancel_reason`, `withdrawal_reason`, `review_notes` |
| Decider columns | `created_by`/`executed_by` vs `requested_by`/`approved_by` vs `raised_by`/`reported_by`/`generated_by` |
| Tables | `user_permission`, `role_permission` (singular pivots); `homeworks`; `ReportCard.pdf_path` stores **HTML** |
| Views/routes | controllers `Activity/`, `Health/`, `Api/`; `academic.sessions.*` under `academic/` views but classes routes are `classes.*`; `ctl/Api/*` serve web session routes, not an API |
| Settings keys | input `logo` → `logo_path`; `name_en` vs DB convention `name` / `name_hi` elsewhere |
| UI labels | "Enquiries (leads)" vs button "+ Inquiry"; "Exam Result System" vs routes `exams`; "Total Fees Pending" vs spec "Outstanding fees"; "Today Tasks" is all open approvals |

---

### 5. Test coverage gaps

Existing relevant tests: approval engine dual/double-execute/self-approval, waiver approval, refund flow, reimbursement, purchase, leave, login, settings update, permission middleware, dashboard access.

Missing:
1. Parent/student isolation on ledger, fee reports, attendance, exams, report cards (test 19).
2. Teacher denied finance, exports, widgets (test 4); teacher foreign-student attendance (test 3).
3. Widget API and dashboard activity authorization.
4. Reject authorization per role and per status; HTTP tests for `/approvals/*`.
5. Student corrections: management step, self-approval, invalid values.
6. Attendance correction re-decision.
7. Cumulative refunds; reversal after refund; waiver apply failure.
8. Salary direct-set authorization; reversal authorization.
9. Principal/IT cannot change management accounts (test 16); IT via imports (test 15).
10. No-delete/restore (test 17); audit immutability and contents (test 18).
11. Session switching and historical data (test 20); promote within session.
12. Search (scope, escaping), activity monitor, health, bug report, sidebar, SMTP, deactivated-user access.
13. Web-root exposure and upload access (deployment check).

---

### Audit side effects

Nothing in the project source was modified and MySQL was not touched. The test and probe runs may have appended entries to `storage/logs/laravel.log` (the probe triggered the M1 500). HEAD requests were sent to the local app.

## Part B: Admissions, students, academics

Project: `C:/xampp/htdocs/newschool`. Spec: `plan.txt`. Evidence is code only.

### How to read this

- **Status:** Done, Partial or Missing. A DB column with no UI is Partial.
- **[P]:** reproduced by running the request in a throwaway PHPUnit test on in-memory SQLite (a throwaway test (not kept in the project)). Everything else comes from reading the code. Items marked **UNVERIFIED** were not confirmed.
- **Baseline:** `php artisan test --compact` passed 82 tests, 311 assertions. The project and the MySQL database were not modified.
- **Short paths:**

| Short | File |
|---|---|
| EC | app/Http/Controllers/Students/EnquiryController.php |
| SC | app/Http/Controllers/Students/StudentController.php |
| EAS | app/Services/EnquiryApplicationService.php |
| AS | app/Services/AdmissionService.php |
| ATS | app/Services/AttendanceService.php |
| MS / ES / RCS | app/Services/Exams/MarksService.php / ExamService.php / ReportCardService.php |
| TTS | app/Services/Academic/TimetableService.php |
| IS | app/Services/Imports/ImportService.php |
| CS | app/Services/Certificates/CertificateService.php |
| `ctl:` | app/Http/Controllers/ |
| `v:` | resources/views/ |
| web | routes/web.php |

---

### 1. Requirement-by-requirement

#### 1.1 Module 02: admission and enquiry, functions

| # | Requirement | Status | Evidence | What is missing or wrong |
|---|---|---|---|---|
|1|Create enquiry|Done|EC:41-60; web:131-132; EAS:37-54|Draft is named "Draft applicant". Enquiry number is count-based and racy (EAS:26-32).|
|2|Register applicant|Partial|EAS:59-190; v:enquiries/application|Steps can be skipped, and the form stays editable after submission (B5, B6).|
|3|Upload documents|Partial|EAS:426-458|Birth certificate requirement is bypassable [P]. No delete or replace.|
|4|Verify application|Partial|EAS:225-257|Office check and verify are one-click stage flips. No per-document verify or reject, no remarks, no return for correction. Works with zero documents. Approve can skip both [P].|
|5|Parent/guardian information|Partial|EAS rules step 3; AS:26-197|Father and mother fields are collected but never written to the student or guardians [P]. One guardian only.|
|6|Select academic session|Done|v:enquiries/create:25, application:157|Closed or past sessions are selectable.|
|7|Select class and section|Partial|application:165,173|Server never checks the section belongs to the class and session at step 4. A mismatch surfaces at admit as a 500 (AS:36).|
|8|Record admission decision|Partial|EAS:275-332; v:enquiries/show:87-99|Approve, wait-list and reject exist. No stage guard on reject [P]. No notification on rejection.|
|9|Permanent admission number|Partial|app/Services/AdmissionNumberService.php:11-32|max+1 over current values, so a number is reused after the latest one is corrected. Year prefix comes from the current session, not the admitting one. No sequence table or lock verified.|
|10|Create student profile|Done|AS:26-197||
|11|Admission fee invoice|Partial|EAS:337-378|A fee account is created only when a published plan exists; otherwise silently none. No separate admission invoice document or number.|
|12|Confirm admission|Partial|EAS:337-378|Stage becomes `admitted`. Admission letter is a separate manual certificate.|
|13|Waiting list|Partial|EAS:275-294; EC:187-193|A stage only. No position, capacity or seat check, no promote-from-list screen. Index filters by status.|
|14|Rejected applications kept|Partial|EAS:319-332; no delete route|Kept, but office can resubmit a rejected one and return it to `application_submitted` [P].|
|15|Convert enquiry to admission|Done|web:143; EC + AdmissionController; EAS:383-419|`applicant_photo` is not copied to `students.photo_path`.|

#### 1.2 Module 02: workflow steps and rules

| Step / rule | Status | Evidence | Missing / wrong |
|---|---|---|---|
|Enquiry created|Done|EAS:37-54||
|Application submitted|Partial|EAS:192-223|Only checks `application_step >= 5`; POSTing step 4 sets 5, so steps 2, 3 and 5 can be skipped.|
|Office Administrator checks details|Partial|EAS:225-239; web:136|Not restricted to the office role. No checklist or notes.|
|Documents verified|Partial|EAS:241-257|Blanket flag (see function 4).|
|Principal reviews|Partial|EAS:259-273|"Move to principal review" stores the *mover* (for example office) as `reviewed_by`, shown as "Principal review by".|
|Principal approves or rejects|Partial|EAS:296-332|Allowed from submitted or office-checked [P]. Reject allowed from any stage, including admitted [P].|
|Admission number generated|Done|AS; AdmissionNumberService|See function 9.|
|Student profile created|Done|AS:106-197||
|Fee account created|Partial|EAS:337-378|Only with a published plan.|
|Parent notified|Partial|EAS:337-378|In-app only, and only if a parent login was created. No SMS or email.|
|Admission completed|Done|`STAGE_ADMITTED`||
|Management override / exceptional review|Partial|EC:218-232; v:enquiries/show:123|"Force admit" skips all checks, records no reason, and shows even for incomplete drafts (hidden only when rejected).|
|Number unique|Partial|unique column; AdmissionNumberService|Race gives a DB error.|
|Never reused|Partial|AdmissionNumberService:11-32|Reusable after a correction.|
|Duplicate detection|Partial (effectively broken for students)|app/Services/StudentDuplicateDetector.php:16-50|Full name is compared to first, middle and last individually, so "Ravi Kumar" + DOB finds nothing [P]. Skippable with `force_create`. None on direct admission (AS:26-101) or import.|
|Rejected remain in history|Partial|see function 14||
|No permanent student deletion|Done|no student destroy route (web:115-128)||
|(Role) Only Principal/management admit|Missing for direct path|web:116-117 `students.create\|admissions.approve`|Office admits directly with no approval [P]. Also `POST enquiries.admit` allows `students.create` (web:143).|

#### 1.3 Module 03: profile fields

| Field | Status | Evidence | Missing |
|---|---|---|---|
|Admission number|Done|v:students/show profile tab||
|Student name|Partial|students table first/middle/last|First name not truly required. Routine edit cannot fix the name; correction covers first and last but not middle (middle is routine-editable).|
|Date of birth|Done|correction only|No `before:today` rule.|
|Gender|Partial|SC:88 `string\|max:20`|Direct store and edit accept any string; wizard restricts to 3 values.|
|Class / Section / Session|Partial|SC:222-289|Editable without enrollment record or history.|
|Admission date|Done|create:94|Not editable, not correctable.|
|Parent/guardian details|Partial|guardians table; v:students/show guardians tab|No add or remove guardian, no relation edit; `alt_mobile`, `occupation` have no input; father and mother lost.|
|Mobile numbers|Partial|same|No format validation anywhere.|
|Address|Done|`address_line` + village, district, state, pincode|Max 500 on admission, 255 on edit.|
|Emergency contact|Done|create:203-212|Required at admission, optional on edit.|
|Previous school|Done|create:98, edit:112||
|Documents|Partial|SC:303-329|Upload and view only. No verify, delete or replace; free-text type; public URL with no auth check.|
|Photograph|Partial|create:62, edit:80|Wizard "Photo" (step 5) is stored as a document only.|
|Academic history|Partial|enrollments; show tab|`roll_no` has no input; edit-form class changes create no history.|
|Attendance history|Missing (link only)|v:students/show attendance tab|Links to attendance hub, which ignores the parameters. No per-student view.|
|Fee history|Partial|show tab + ledger link||
|Examination history|Missing (link only)|show exams tab|No marks or report cards listed.|
|Scholarship history|Done (read-only)|SC:182-187|Visible to teachers with amounts.|
|Transfer and withdrawal|Partial|SC:472-490|No approval, dues check, TC link or enrollment closure.|

#### 1.4 Module 03: functions

| Function | Status | Evidence | Missing / wrong |
|---|---|---|---|
|Create profile|Done|SC:55-163|See form flags.|
|View profile|Done|SC:165-199|No teacher or section scoping [P].|
|Edit permitted info|Partial|SC:201-289|Guardian and photo before/after not captured [P].|
|Upload documents|Done|SC:303-329||
|Update parent details|Partial|SC:278-284|Primary guardian name, mobile, email only.|
|Change class or section|Partial|SC:222-289, 419-461|Edit form offers only current class's sections; promote within the same session returns 500 [P].|
|Promote|Partial|SC:419-461|Single student only; no bulk, no eligibility or result check; works on withdrawn or archived.|
|Mark inactive|Partial|SC:463-470|No reason; index status filter has no `inactive`, so they vanish from the UI; no reactivate.|
|Initiate withdrawal|Partial|SC:472-490|Immediate, not "initiate then approve".|
|ID card|Partial|CS; type `id_card`|No photo, DOB or guardian; static public HTML.|
|Complete history|Partial|history tab (audit logs)|Only logs for the Student record; correction, document and enrollment logs may be keyed to other records (**UNVERIFIED** which appear).|

#### 1.5 Module 03: correction workflows

| Step | Status | Evidence | Missing / wrong |
|---|---|---|---|
|R1 Authorised user opens profile|Done|web:120-121||
|R2 Edits permitted field|Done|SC:224-247||
|R3 Saves|Done|SC:222-289||
|R4 Before/after recorded|Partial|SC:259 `only(array_keys($data))`|`guardian_*` and `photo` log null to null [P].|
|R5 Audit log updated|Done|AuditLogger||
|S1 Submit request|Done|SC:331-371|Requires `students.update`, so teachers and parents cannot request.|
|S2 Reason + supporting document|Partial|SC:341|Document optional. `new_value` not type-checked: a bad date is expected to 500 on apply (**UNVERIFIED**).|
|S3 Principal verifies|Missing|`verified` status never set|One button does "Verify & apply".|
|S4 Management approval for designated fields|**Missing (not enforced)**|SC:378|`admissions.approve` (principal) passes [P].|
|S5 Approved change applied|Done|SC:373-417||
|S6 Audit history|Done|same||
|Reject path|Missing|no route (web:124, 373-417)|`rejected`, `approved` statuses unused.|
|Self-approval prevented|Missing|SC:373-417||
|Sensitive fields configurable|Partial|config/students.php|Config file only, no settings UI.|
|Extra verification for number, DOB, identity|Missing|SC:378|Same defect as S4.|

#### 1.6 Module 04: sessions, classes, sections, subjects

| Requirement | Status | Evidence | Missing / wrong |
|---|---|---|---|
|Create academic session|Partial|ctl:Academic/AcademicSessionController.php:22-50|No unique name [P]; no overlap check.|
|Start/end dates|Partial|:27-28|No edit after create.|
|Create Nursery to Class 8|Done|database/seeders/AcademicStructureSeeder.php; ClassController:38-58|`code`, `sort_order` not editable.|
|Create sections|Partial|SectionController:13-58|Duplicate name expected to 500 (**UNVERIFIED**); capacity never enforced; no copy to new session.|
|Assign class teachers|**Missing**|`TeacherAllocation` has no controller, route or view; only seeder and tests|On a real install no teacher can mark attendance or (without `exams.manage`) enter marks.|
|Assign subjects|Partial|SubjectController:13-37|Mapping set only at creation, cannot be edited; `class_subject` pivot is not used by exams, homework or timetable.|
|Allocate students|Partial|admission / edit form|No bulk allocation screen.|
|Transfer between sections|Partial|SC:222-289|No history; promote path 500s [P].|
|Promote students|Partial|SC:419-461|One at a time.|
|Detention/repetition|Missing|no status or action in SC:419-461||
|Close session|Missing|`status` only ever `active`||
|Reopen with authorisation|Missing|||
|WF1 Create session request|Missing|direct create||
|WF2 Details entered|Done|store||
|WF3 Classes/sections configured|Partial|manual per section||
|WF4 Teacher assignments|Missing|||
|WF5 Promotion/allocation|Partial|manual, per student||
|WF6 Principal reviews|Missing|||
|WF7 Session activated|Partial|:52-70 makeCurrent|No pre-checks or confirmation.|
|WF8 Parent/staff notifications|Missing|||
|Rule: previous sessions available|Partial|ctl:SessionSwitchController.php|Any logged-in user can switch; student list is not session-filtered.|
|Rule: promotion creates enrollment|Done (cross-session)|SC:438-449|Edit-form class change creates none.|
|Rule: history not overwritten|Partial|SC:222-289|Student's current row and edit path overwrite without enrollment.|
|Rule: finalised sessions not edited silently|Missing|no finalised state||

#### 1.7 Module 05: student attendance

| Requirement | Status | Evidence | Missing / wrong |
|---|---|---|---|
|Daily|Done|ATS:72-136; unique per student/date||
|Class-wise|Partial|ctl:Attendance/AttendanceController.php:18-75|Posted student IDs are not tied to the section [P].|
|Mobile|Partial (**UNVERIFIED** on a device)|responsive v:attendance/mark||
|Web|Done|||
|Present / Absent / Late / Approved leave|Done|AttendanceController:74|`leave` has no approval or leave request.|
|Attendance correction|Partial|ATS:138-178|See B8.|
|Monthly register|Missing|v:attendance/reports is a date-range list||
|Attendance percentage|Partial|app/Services/Reports/AnalyticsService.php:49-66|Aggregate only; none per student or on reports and report cards.|
|Parent notifications|Partial|ATS:123-132|In-app plus SMS if enabled; resent on every resubmit; no per-school on/off for in-app.|
|WF teacher login, select assigned class|Partial|ATS:32-70|Needs allocations nobody can create in the UI; `canMarkSection` ignores the allocation's session.|
|WF select date|Partial|AttendanceController:33-40|Any past or future date [P]; holidays ignored.|
|WF view list, mark|Done|v:attendance/mark||
|WF review|Missing|no confirmation step||
|WF submit, save|Done|ATS:72-136|Rows skipped by lock or window are skipped silently.|
|WF notifications per settings|Partial|above||
|C1 Teacher requests|Partial|AttendanceCorrectionController:25-40|No section check [P]; duplicate pending allowed.|
|C2 Reason|Done|:29||
|C3 Principal reviews|Partial|:15-23; v:attendance/corrections|List unscoped; no `review_notes` input.|
|C4 Approve or reject|Partial|ATS:154-178|No pending-status check: a rejected one can be approved afterwards [P].|
|C5 Update if approved|Done|ATS:164-171||
|C6 Before/after recorded|Done|audit log + `old_status`||
|Rule: edit window|Partial|ATS:24-30, 95-97|Window restarts on each save (`submitted_at` reset, ATS:105); no settings UI (default 6 h).|
|Rule: after submission, correction only|**Missing**|ATS:95-107|Re-submit overwrites freely unless the optional `lock_now` was ticked.|
|Rule: history not deleted|Done|no delete route|Old value survives only in the audit log when overwritten.|
|Rule: no duplicate submissions|Partial|DB unique + upsert|Resubmission silently updates.|

#### 1.8 Module 12: exams and report cards

| Requirement | Status | Evidence | Missing / wrong |
|---|---|---|---|
|Create examination|Partial|ctl:Exams/ExamController.php:35-52|No edit or delete; duplicate name gives a raw DB error (**UNVERIFIED**); `exam_type` has no input.|
|Define subjects|Partial|:70-91|No edit or remove.|
|Assessment types|Missing|only `is_descriptive`; `exam_type` defaults to `term`|No components (theory, practical, internal).|
|Maximum marks|**Missing in UI**|v:exams/show:17-41 has no `max_marks`/`pass_marks`|Always 100 / 33.|
|Enter marks|Partial|ctl:Exams/MarksController.php:38-65|No validation: 999/100 saved [P]; no per-subject teacher check.|
|Save draft|Done|MS:20-85||
|Submit|Done|MS:87-102|No session check in controller (:67-76).|
|Verify|**Missing**|no verified state or step||
|Approve results|Partial|MS:104-119; web:250 `exams.marks`|Any teacher approves all marks of the whole exam [P].|
|Generate report cards|Partial|RCS:14-60|Plain HTML, subject and result only. No totals, percentage, grade scale, max marks, class, attendance, remarks, signature, Hindi, PDF.|
|Publish to parents|Partial|ES:97-136|Publishes with zero approved marks and locks [P]; no parent linkage or ownership; no notification.|
|Correct published results|**Missing**|MS:122-148 (`requestCorrection` has no route/UI)|Published exams reject all edits (MS:25).|
|WF Principal creates|Done|`exams.manage`||
|WF Subjects and rules configured|Partial|||
|WF Teacher enters / submits|Partial|see above||
|WF Principal verifies|Missing|||
|WF Principal approves|Partial|not restricted to principal||
|WF Report cards generated|Partial|at publish only||
|WF Results published|Done|ES:97-136|`submitForPublish` is optional (skippable).|
|WF Parents notified|Missing|||
|C1 Teacher requests|Missing|||
|C2 Reason and evidence|Missing|||
|C3 Principal reviews|Missing|||
|C4 Management approval|Missing|||
|C5 Corrected result saved|Missing|||
|C6 New report card version|Missing|`updateOrCreate` overwrites file and row||
|C7 Audit updated|Missing|||
|Nursery grades + observations|Partial|`is_descriptive`; v:exams/marks/edit:36-39|Grade is free text (no scale, >10 chars DB error); exam-level `uses_descriptive_grades` is separate from per-subject flag; no nursery report layout.|
|Return submitted marks for correction|Missing|MS:47-51|A wrong submitted mark cannot be edited or returned.|

#### 1.9 Module 13: homework

| Requirement | Status | Evidence | Missing / wrong |
|---|---|---|---|
|Create|Done|ctl:Academic/HomeworkController.php:50-68|Any teacher, any class [P].|
|Assign class/section|Partial|:53-54|Section not checked against class or session [P].|
|Assign subject|Partial|:55|Not checked against class; not shown in list.|
|Description|Partial|:57|Saved but never displayed to readers.|
|Attachments|**Partial (write-only)**|:59; HomeworkService|No view or download anywhere; no MIME rule; disallowed type 500s after the row is created.|
|Due date|Done|:58|Past dates accepted.|
|Edit before publication|Partial|:70-106|No attachment editing; no ownership check.|
|Publish|Partial|:108-119|Any teacher publishes anyone's [P].|
|Parent/student viewing|Partial|:20-36; web:262 `exams.view\|homework.manage`|All classes visible; title, class, due only.|
|Submission status|Missing (optional)|||
|WF select class and subject, add details, publish|Done|||
|WF parent/student notified|Missing|||
|WF appears in portal|Partial|list only, not scoped to child||
|Delete/archive|Missing|`STATUS_ARCHIVED` unused||

#### 1.10 Module 13: timetable

| Requirement | Status | Evidence | Missing / wrong |
|---|---|---|---|
|Create timetable|Partial|ctl:Academic/TimetableController.php:20-87|Flat slot form; no delete.|
|Assign periods|Partial|:61-64|Numbers only; `starts_at`/`ends_at` have no input.|
|Assign subjects|Done|:59||
|Assign teachers|Partial|:60|`exists:users,id` accepts any user.|
|Classrooms (if applicable)|Missing|||
|Teacher conflicts|Partial|TTS:62-89|No session filter: last year's slot blocks this year [P].|
|Period conflicts|Partial|TTS:15-40|Existing section/period slot is silently overwritten.|
|Publish|Done|:80-87; TTS:91+|Editing reverts that slot to draft; no notification.|
|Principal final control|Partial|web:271-275 `timetable.manage`|No approval step. No teacher, parent or student "my timetable" view.|

#### 1.11 Module 17: office administration

| Requirement | Status | Evidence | Missing / wrong |
|---|---|---|---|
|Enquiry register|Partial|EC:20-39|No export, date filter, or stage filter in the UI.|
|Admission records|Partial|students list|No admission register or report.|
|Student documents|Partial|SC:303-329|Per student only; no verify.|
|Parent information|Partial|guardians tab|No parent register; limited editing.|
|Certificate applications|**Missing**|web:362-369 issue only|No request, approval or status workflow.|
|Transfer certificates|Partial|CS; v:certificates|Picker lists active students only, so withdrawn students cannot get a TC; no dues or withdrawal check; no DOB, class, leaving date or reason on the document.|
|Bonafide|Done (basic)|CS:56-137|Public static HTML.|
|ID cards|Partial|CS|No photo.|
|General notices|Partial|ctl:Communication/NoticeController.php; NoticeService:47-60|`audience` and `expires_at` ignored [P]; Hindi fields never shown.|
|Parent complaints|Partial|ctl:Communication/ComplaintController.php|No parent role permission path verified for creating (**UNVERIFIED**, outside academics); internal notes leak [P]; no assign or priority UI.|
|School correspondence|**Missing**|||
|Record verification|Missing (except public certificate verify and blanket enquiry doc flag)|CertificateVerifyController||
|Office cannot override management approvals|Partial|office lacks `admissions.approve`, `approvals.act`|But direct admission bypasses principal approval [P], and office can resubmit rejected applications [P].|

#### 1.12 Import Center (IT role: "manage approved imports and exports")

| Requirement | Status | Evidence | Missing / wrong |
|---|---|---|---|
|Upload CSV, template|Done|web:387-395; IS:37-87|UTF-8 BOM not stripped, so Excel CSVs expected to fail "Missing column" (**UNVERIFIED**).|
|Dry run|Partial|IS:89-128|No status guard: a committed batch can be re-run and re-committed, duplicating records. Button is always shown.|
|Commit with approval permission|Done|`imports.commit`; IS:130-165||
|Student import|Partial|IS:274-314, 381-430|7 columns only; no DOB, address, admission number, duplicate check, fee account, parent login, or gender check.|
|Enquiry / staff / fee heads|Partial|IS:316-365, 432-490|Uploader needs no module-specific permission.|
|Access control on batches|Partial|ImportCenterController:21-22 vs 72-105|`show`/`dryRun` by ID have no owner check: PII readable.|
|Audit of imported records|Missing (**UNVERIFIED** for batch-level log)|IS commit methods||
|Managed exports|Partial|SC:492-523; ReportExportController|Student export not audited; report export is.|

#### 1.13 Holidays (no numbered module in scope; calendar support)

| Requirement | Status | Evidence | Missing / wrong |
|---|---|---|---|
|Create/edit/list|Done|ctl:Holidays/HolidayController.php:14-84||
|Holiday type|Partial|:45; column `type`|No input; always `public`.|
|Remove|Partial|:79-84 deactivates|No restore.|
|Calendar view|Partial|index filtered by month/year|List, not calendar; multi-day spans shown only in start month.|
|Attendance respects holidays|Missing|ATS:72-136||

#### 1.14 Developer acceptance tests

| # | Test | Verdict | Evidence |
|---|---|---|---|
|1|Principal admits; cannot alone approve waiver|**Pass**|principal has `admissions.approve`; `FeeWaiverService::approve` blocks principal.|
|2|Principal manages attendance; cannot delete history|**Pass with caveat**|No delete route. Values can be overwritten; old value kept only in audit log.|
|3|Teacher marks only assigned classes|**Fail**|Section is checked but student IDs are not [P]; can request corrections on any record [P]; reports unscoped. Existing test checks the section only.|
|12|Approved waiver updates ledger|Not in this scope|No academic part. If "Module 12" was meant, see 1.8.|
|18|Every sensitive correction records previous and new|**Partial**|Correction apply records both. Routine guardian/photo edits log nulls [P]; wizard edits of approved applications and marks draft changes not verified as before/after.|
|20|Previous sessions accessible|**Partial**|Data retained, switcher works; student list and attendance reports are not session-scoped; no closed state.|
|21|Published results cannot be silently altered|**Partial (app-level pass)**|Edits blocked (MS:25, :47). But no correction/versioning path, and the report card is a mutable file in the web root.|
|17 (related)|No permanent deletion of student records|Pass|No destroy route.|
|19 (cross-scope)|Parents see only linked children|**Fail**|Attendance reports and report cards [P].|
|25 (related)|Hindi and English|Fail in this scope|`name_hi`/`title_hi` captured but views are hard-coded English.|

---

### 2. Form field inventory

Columns: input, label, type, Req H/S (HTML required / server required), rule, DB column, flag.

#### 2.1 New enquiry: `GET enquiries/create` to `POST enquiries.store` (v:enquiries/create; EC:51-60)

| Input | Label | Type | H/S | Rule | Column | Flag |
|---|---|---|---|---|---|---|
|source|Enquiry source|select|Y/Y (rules step 1)|in:walk-in,phone,referral,online|enquiries.source|edit view uses free text|
|academic_session_id|Academic session|select|Y/Y|exists|academic_session_id||
|notes|Initial notes|textarea|N/N|max:2000|notes||

#### 2.2 Wizard: `POST enquiries/{id}/application/{step}` (v:enquiries/application; EAS:59-120)

| Step | Input | Label | Type | H/S | Rule | Column | Flag |
|---|---|---|---|---|---|---|---|
|2|first_name|First name *|text|**N/N**|max:80 nullable|first_name|starred but not required|
|2|middle_name|Middle name|text|N/N|max:80|middle_name||
|2|last_name|Last name|text|N/N|max:80|last_name||
|2|student_name|Or full name (single field)|text|N/N|nullable|student_name|two ways to name a student|
|2|date_of_birth|Date of birth|datepicker|Y/Y|date|date_of_birth|no before:today|
|2|gender|Gender|select|Y/Y|in:male,female,other|gender||
|2|blood_group|Blood group|text|N/N|max:10|blood_group||
|2|religion|Religion|text|N/N|max:40|religion||
|2|category|Category|text|N/N|max:40|category|free text for a fixed list|
|2|aadhaar_last4|Aadhaar (last 4)|text|N/N|digits:4|aadhaar_last4||
|2|previous_school|Previous school|text|N/N|max:180|previous_school||
|2|photo|Applicant photograph|file image/*|N/N|image max:2048|photo_path|second photo input on step 5|
|3|father_name, father_mobile|Father name / mobile|text/tel|N/N|max (mobile 20, no format)|enquiry columns|**not carried to student**|
|3|mother_name, mother_mobile|Mother name / mobile|text/tel|N/N|same|enquiry columns|**not carried**|
|3|guardian_name|Primary guardian name|text|Y/Y||guardian_name||
|3|guardian_mobile|Primary guardian mobile|tel|Y/Y|string max:20|guardian_mobile|no format|
|3|guardian_email|Guardian email|email|N/N|email|guardian_email|drives parent login|
|3|guardian_relation|Relation|select|Y/Y|string (no `in`)|guardian_relation|options father,mother,guardian,uncle,aunt,grandparent; edit view has only 3|
|3|emergency_contact_name/mobile/relation|Name / Mobile / Relation|text|Y/Y|string|same names|relation free text|
|4|academic_session_id|Academic session|select|Y/Y|exists|academic_session_id|repeats step 1|
|4|school_class_id|Class sought|select|Y/Y|exists|school_class_id||
|4|section_id|Section preference|select|N/N|exists|section_id|no class/session cross-check|
|4|address|**Address line**|textarea|Y/Y|max:500|enquiries.address|students column is `address_line`|
|4|village_city, district, state|Village / city, District, State|text|N/N|max|same||
|4|pincode|PIN code|text|N/N|max:10|pincode|no digits rule|
|4|optional_fee_head_ids[]|(JS list)|checkbox|N/N|array, exists|stored on enquiry|JS-only; not restricted to plan optional heads (**UNVERIFIED**)|
|5|birth_certificate|Birth certificate|file|Y if none/**effectively N**|file max:5120 mimes jpg,jpeg,png,pdf|enquiry_documents|bypass [P]|
|5|aadhaar|Aadhaar|file|N/N|same|enquiry_documents|full Aadhaar image while only last 4 is stored as data|
|5|applicant_photo|Photo|file|N/N|same|enquiry_documents|does not set photo_path; PDF allowed|
|5|transfer_certificate, other_document|Transfer certificate, Other document|file|N/N|same|enquiry_documents||
|5|other_title|Other title|text|N/N|string|document title||
|6|force_create|Submit anyway|checkbox|N/N|boolean|none|any user can override duplicates|
|6|confirm_submit|(confirm)|checkbox|Y/Y|accepted|submitted_at||

#### 2.3 Enquiry actions (v:enquiries/show)

| Form | Input | Label | H/S | Rule / column | Flag |
|---|---|---|---|---|---|
|office-check, verify-documents, principal-review|none||||no remarks captured|
|approve, waiting-list|decision_notes|placeholder only|N/N|decision_notes|no label|
|reject|rejection_reason|placeholder only|Y/Y|rejection_reason||
|admit (`admissions.store`)|section_id|select|N/N|validated in AdmissionController|not filtered to class (**UNVERIFIED**)|
|admit|create_parent_login|Create parent login|N/N, checked|boolean|password is `password`|
|admit (optional)|admission_date, academic_session_id, school_class_id, optional_fee_head_ids|no input||validated server-side|no input on this form|
|admit-override|none||||no reason; no section|
|index filter|q, status|placeholder only|N/N|status options: new, under_review, approved, waiting_list, rejected, admitted|server also filters `workflow_stage`, which has no input|

**`v:enquiries/edit` is orphaned:** it posts to `route('enquiries.update')` (line 9), which does not exist. Its inputs (student_name, date_of_birth, gender, session, class, guardian_*, address, previous_school, source, notes) are never saved.

#### 2.4 Direct admission: `students.create` to `POST students.store` (v:students/create; SC:77-163)

| Input | Label | H/S | Rule | Column | Flag |
|---|---|---|---|---|---|
|first_name|First name *|N/conditional|max:80|first_name|either this or student_name|
|middle_name, last_name|Middle / Last name|N/N|max:80|same||
|student_name|Or full name|N/conditional|max:120|split into name parts|no column on students|
|date_of_birth|Date of birth|Y/Y|date|date_of_birth|no before:today|
|gender|Gender|Y/Y|string max:20|gender|no `in:`|
|blood_group, religion, category|same|N/N|max 10/40/40|same||
|aadhaar_last4|Aadhaar (last 4)|N/N|digits:4|aadhaar_last4||
|photo|Student photograph|N/N|image max:2048|photo_path||
|academic_session_id|Academic session|Y/Y|exists|academic_session_id|changing it does not reload sections|
|school_class_id|Class|Y/Y|exists|school_class_id||
|section_id|Section|N/N|exists|section_id|list not filtered by class; mismatch 500|
|admission_date|Admission date|N/N|date|admission_date||
|previous_school|Previous school|N/N|max:180|previous_school||
|optional_fee_head_ids[]|(JS list)|N/N|exists:fee_heads|fee account||
|address|Address line|Y/Y|max:500|students.address_line||
|(none)|||`address_line` nullable||**validated, no input**|
|village_city, district, state, pincode||N/N|max 120/120/120/10|same||
|father_name, father_mobile, mother_name, mother_mobile|Father/Mother ...|N/N|max 120/20|**none**|**validated, silently discarded** [P]|
|guardian_name, guardian_mobile|Primary guardian ...|Y/Y|max 120/20|guardians.name/mobile|no format|
|guardian_email|Guardian email|N/N|email|guardians.email||
|guardian_relation|Relation|Y/Y|string max:40|pivot/guardian relation|no `in:`|
|emergency_contact_name/mobile/relation|Name/Mobile/Relation|Y/Y|max 120/20/40|same||
|create_parent_login|Create parent login (default password: password)|N/N|boolean|users|checked by default|

#### 2.5 Edit student: `PUT students.update` (v:students/edit; SC:222-289)

| Input | Label | H/S | Rule | Column | Flag |
|---|---|---|---|---|---|
|(disabled) admission no, DOB, first, last|identity labels|||correction only||
|middle_name|Middle name|N/N|max:80|middle_name|identity field edited freely|
|gender|Gender|N/N|max:20|gender|no `in:`|
|academic_session_id, school_class_id|Session *, Class *|**Y/N**|exists|same|no enrollment/history|
|section_id|Section|N/N|exists|section_id|options only for current class/session|
|address_line|**Address**|N/N|**max:255**|address_line|500 at admission: long addresses cannot be re-saved|
|photo|Photo|N/N|image max:2048|photo_path|audit null to null|
|blood_group, religion, category, village_city, district, state, pincode, previous_school|as named (Pincode here, "PIN code" elsewhere)|N/N|max|same||
|notes|Notes|N/N|max:1000|notes|no input at creation|
|guardian_name, guardian_mobile|Guardian name *, mobile *|**Y/N**|max|guardians|audit null to null|
|guardian_email|Guardian email|N/N|email|guardians.email||
|emergency_contact_name/mobile/relation|Name/Mobile/Relation|N/N|max|same|required at admission|
|(none)|||||no guardian_relation, admission_date, aadhaar (correction only)|

#### 2.6 Student actions (v:students/show)

| Form (line) | Input | Label | H/S | Rule | Column | Flag |
|---|---|---|---|---|---|---|
|promote (:77)|academic_session_id|Target session|Y/Y|exists|enrollments / students||
||school_class_id|Target class|Y/Y|exists|same|no preselect: defaults to first class (Nursery)|
||section_id|Target section|N/N|exists|same|lists sections of all classes and sessions|
|document (:129)|doc_type|Doc type|Y/Y|max:60|student_documents.doc_type|free text vs fixed wizard types|
||title|Title|N/N|max:120|title||
||document|File|Y/Y|max:5120 mimes|file_path||
|withdraw (:230)|withdrawal_date|Withdrawal date|Y/Y|date (SC:472-490)|withdrawal_date|no after admission_date rule|
||withdrawal_reason|Reason|Y/Y|string|withdrawal_reason||
||transfer_to_school|Transfer to school|N/N|string|transfer_to_school||
|correction (:255)|field_key|Field|Y/Y|in: config keys|field_key||
||new_value|Proposed new value|Y/Y|max:255 only|new_value|no per-field type|
||reason|Reason|Y/Y|max:500|reason||
||supporting_document|Supporting document|N/N|max:5120 mimes|document_path||
|verify & apply, inactive, archive|none||||no reason|
|index filter|q, school_class_id, status|placeholder|N/N||status options active, archived, withdrawn (no inactive); no section input though server filters it; export honours only status|

#### 2.7 Sessions, classes, sections, subjects (v:academic)

No field in these forms has a visible label except the checkboxes; placeholders only.

| Form | Input | H/S | Rule | Column | Flag |
|---|---|---|---|---|---|
|session store|name|Y/Y|max:40|name|no unique|
||name_hi|N/N|max:40|name_hi||
||starts_on, ends_on|Y/Y|date, after:starts_on|same|text datepicker|
||is_current|N/N|boolean|is_current||
|make current|none||||no confirm|
|class store|code|Y/Y|max:20 unique|code||
||name, name_hi|Y/Y, N/N|max:80|same||
||sort_order|N/N|integer min:0|sort_order|not editable later|
|class update|name, name_hi, is_active|||same|hidden 0 + checkbox|
|section store|academic_session_id, school_class_id|Y/Y|exists|same||
||name|Y/Y|max:20|name|no unique rule (DB unique: error)|
||capacity|N/N|1-200|capacity|never enforced|
||(none)||name_hi max:40|name_hi|**validated, no input on create**|
|section update|name, name_hi, capacity, is_active|||same|blank capacity keeps old value|
|subject store|code, name, name_hi|Y,Y,N|unique; max|same||
||school_class_ids[]|N/N|exists|class_subject|no edit afterwards|
|subject update|name, name_hi, is_active|||same||

#### 2.8 Attendance

| Form | Input | Label | H/S | Rule | Column | Flag |
|---|---|---|---|---|---|---|
|open sheet (GET)|section_id|Section|Y/Y|exists|||
||date|Date|Y/Y|date||no range|
|submit|section_id, date (hidden)||Y/Y|exists, date|section_id, attendance_date|no range|
||rows[i][student_id]|hidden|Y/Y|exists:students|student_id|**not tied to section**|
||rows[i][status]|buttons|Y/Y|in:present,absent,late,leave|status||
||lock_now|Lock after save (one-time)|N/N|boolean|locked_at||
|correction request (v:reports:42-49)|new_status|none|Y/Y|in|new_status|may equal old|
||reason|placeholder Reason|Y/Y|max:500|reason||
|approve / reject|review_notes|**no input**|N/N|max:500 (reject only, :55)|review_notes||
|report filter|from, to, school_class_id|placeholder only|N/N|||no section or student filter; summary ignores class|

#### 2.9 Exams and marks

| Form | Input | Label | H/S | Rule | Column | Flag |
|---|---|---|---|---|---|---|
|exam store|name|Name|Y/Y|max:120|name|DB unique per session, no rule|
||name_hi|Hindi name|N/N|max:120|name_hi||
||starts_on, ends_on|Starts on, Ends on|N/N|date, after_or_equal|same||
||uses_descriptive_grades|Descriptive grades (Nursery)|N/N|boolean|same||
||(none)||N|exam_type max:30|exam_type|**no input**|
|add subject|school_class_id, subject_id|Class, Subject|Y/Y|exists|same|subject not checked vs class_subject|
||is_descriptive|Descriptive assessment|N/N|boolean|is_descriptive||
||(none)||N|max_marks, pass_marks|same|**no inputs**|
|marks|section_id (hidden)||/|not validated|section_id|class not cross-checked|
||marks[id][grade]|column "Grade"|N/N|**none**|grade||
||marks[id][descriptive_remark]|Remark|N/N|**none**|descriptive_remark||
||marks[id][marks_obtained]|Marks|N/N|**none** (no min/max attributes either)|marks_obtained||
|submit / approve / publish|none|||||approve button posts first exam subject but acts on whole exam|

#### 2.10 Homework and timetable

| Form | Input | Label | H/S | Rule | Column | Flag |
|---|---|---|---|---|---|---|
|homework create/edit|title|Title|Y/Y|max:160|title||
||school_class_id|Class|Y/Y|exists|school_class_id||
||section_id|Section (optional)|N/N|exists|section_id|no cross-check|
||subject_id|Subject|N/N|exists|subject_id|spec expects subject|
||due_on|"Due date" (create) vs "Due on" (edit)|Y/Y|date|due_on|date input vs text input|
||description|Description|N/N|string, no max|description||
||attachments[]|Attachments (create only)|N/N|file max:5120, **no mimes**|homework_attachments|not on edit, never shown|
|timetable slot|section_id, school_class_id (hidden)||Y/Y|exists|same|not cross-checked|
||day_of_week|Day (1=Mon)|Y/Y|1-7|day_of_week|numeric, no day names|
||period_number|Period|Y/Y|1-12|period_number||
||subject_id, teacher_id|Subject, Teacher|N/N|exists|same|teacher any user|
||(none)||N|starts_at, ends_at H:i|same|**no inputs**|

#### 2.11 Office, imports, holidays

| Form | Input | Label | H/S | Rule | Column | Flag |
|---|---|---|---|---|---|---|
|certificate issue|student_id|Student|Y/Y|exists|student_id|active only, max 500|
||type|Type|Y/Y|in:tc,bonafide,id_card,admission_letter|type||
||purpose|Purpose (optional)|N/N|max:500 (maxlength 500)|purpose|column is `string` (255 on MySQL)|
|certificate cancel|cancel_reason|placeholder|Y/Y|max:1000|cancel_reason|stored file unchanged|
|complaint create|subject|Subject|Y/Y|max:200|subject||
||category|Category|N/N|string max:40|category|select values general,fees,transport,academic,staff not enforced|
||body|**Details**|Y/Y|string|body||
||(none)||N|student_id exists|student_id|**no input**, unrestricted|
|complaint reply|body, is_internal|none, Internal note|Y, N|string, boolean|same|is_internal accepted from anyone (**UNVERIFIED** service guard)|
|complaint resolve|(none)||N|resolution_notes|resolution_notes|**no input**|
|notice create/edit|title, title_hi|Title (EN), Title (HI)|Y, N|max:200|same|HI never displayed|
||body, body_hi|Body (EN), Body (HI)|Y, N|string|same||
||audience|Audience|N/Y|in:all,staff,parents,students|audience|**ignored on publish**|
||expires_at|Expires on|N/N|date|expires_at|**ignored**; date input on create, text on edit|
|import upload|module|(label)|Y/Y|in: supported|module||
||file|(label)|Y/Y|mimes:csv,txt max:5120|path under public/uploads/imports||
|import dry-run / commit|none|||||dry-run allowed after commit|
|holiday|title, title_hi|Title (English), Title (Hindi)|Y, N|max:200|same||
||holiday_date, ends_on|Date, Ends on (optional)|Y, N|date, after_or_equal|same||
||notes|Notes|N/N|string|notes||
||(none)||N|type max:30|type|**no input**|
||(none)||||academic_session_id|taken from session switcher|
|holiday filter|month, year|placeholder|N/N|||no min/max on year|

---

### 3. Naming inconsistencies

| Concept | Variants | Where |
|---|---|---|
|Address|`enquiries.address` vs `students.address_line`; input `address` vs `address_line`; labels "Address line" vs "Address"; both validated in students.store|SC:80-125, 224-247|
|Student name|`student_name`, `first_name/middle_name/last_name`, "Or full name (single field)" vs "Or full name"|forms|
|Photo|`photo` vs `applicant_photo`; "Applicant photograph", "Photo", "Student photograph"; `photo_path`|forms|
|Aadhaar|`aadhaar_last4` data vs `aadhaar` document|wizard|
|Enquiry vs application vs admission|routes `enquiries.*`, `admissions.store`, permission `admissions.*`, `students.create` used for admit; UI "Force admit", route `admit-override`, `enquiries.admit`|web:130-143|
|Enquiry state|two parallel fields `status` (new, under_review, ..) and `workflow_stage` (enquiry, application_submitted, ..); `under_review` covers 4 stages; `principal_review` label stored in `reviewed_by`|app/Models/Enquiry.php|
|Student status|active, inactive, withdrawn, archived (`isArchived`); UI filter omits inactive|SC|
|Correction|student: `StudentCorrectionRequest` `pending/verified/approved/rejected/applied`, `requested_by`; attendance: `AttendanceCorrection` `pending/approved/rejected`; marks: "correction" status on the entry. "Verify & apply" button|models|
|Reviewer notes|`decision_notes`, `review_notes`, `rejection_reason`, `cancel_reason`, `resolution_notes`, `withdrawal_reason`|forms|
|Date fields|`holiday_date`/`ends_on`, `starts_on`/`ends_on`, `due_on`, `expires_at` (a date), `attendance_date`, `withdrawal_date`, `admission_date`|tables|
|Hindi fields|`name_hi`, `title_hi`, `body_hi`; labels "Hindi name", "Hindi label", "Title (HI)", "Title (Hindi)"|forms|
|Holiday title vs name|`title` here, `name` for classes, sessions, exams||
|Class|model `SchoolClass`, table `school_classes`, routes `classes.*`, permission `classes.*`, labels "Class", "Class sought", "Target class"||
|Permissions/route prefixes|homework viewing gated by `exams.view`; holidays/imports/certificates top-level while attendance/exams grouped; session routes `academic.sessions.*` vs `classes/sections/subjects.*`|web:100-112, 262|
|Views|`v:academic/{classes,sessions,homework,timetable}` but `attendance`, `exams`, `holidays` top-level; `students/create` is admission while `enquiries/create` is enquiry||
|Certificate numbers|admission-letter certificate prefix `ADM/...` collides with admission numbers `ADM....`|CS:31-54, AdmissionNumberService|
|`pdf_path`|holds an `.html` file|RCS|
|Gender|wizard enum male/female/other; elsewhere free string; import unchecked||
|Relation|`guardian_relation` (6-option select, 3 in edit view) vs free-text `emergency_contact_relation`||
|`approve` for marks|URL takes an exam subject, action applies to the whole exam; flash says "mark sheet(s)" but counts entries|ctl:Exams/MarksController.php:78-84|

---

### 4. Bugs and security findings, ranked

#### Critical

**B1. `.env` is publicly downloadable.** Root `.htaccess` serves any existing file, and the app sits in `htdocs`. A HEAD-style request to `http://localhost/newschool/.env` returned `200 OK` (status line only; contents not read). Anyone who can reach the server can get APP_KEY and DB/SMTP credentials; source files and logs are likely also exposed (**UNVERIFIED**). Outside this scope but the most serious item. Fix: document root at `public/`, or deny rules; then rotate secrets.

**B2. Parent accounts get the password `password`** (AS:214), with a guessable email `parent.<mobile>@school.test` (AS:277-282), and the UI says so (v:students/create:216-218). No forced change seen. Anyone who knows a parent's mobile can log in, then use B3/B4. `firstOrCreate` by email (AS:199-233) also links a guardian to an existing staff account if the email matches.

**B3. Attendance data of every student visible to any parent or student** [P]. AttendanceReportController and AttendanceCorrectionController::index are unscoped (web:146-151). A parent opens `/attendance/reports` and sees all children's names and statuses.

**B4. Report cards are unprotected** [P]. ReportCardController:16-50 has no ownership check: any logged-in parent lists or opens any card by ID. Additionally RCS:40-50 writes `public/uploads/report-cards/{session}/{studentId}-{examId}.html`, readable **without login** by counting IDs.

#### High

**B5. Admission stages can be bypassed or rewritten** [P]. EAS:124 lets any step `<= application_step` be saved at any stage. Office can edit an approved or admitted application; re-posting step 6 moves a **rejected** application back to submitted. EAS:296-317 approves without office check or document verification. EAS:319-332 rejects an already admitted enquiry, leaving a student with a "rejected" enquiry.

**B6. Mandatory data bypass** [P]. EAS:158-172 stores documents before checking the birth certificate, and EAS:456 sets `application_step = 6` regardless. POST step 5 empty, then submit. Steps 2-3 can likewise be skipped, admitting a child with no DOB or emergency contact.

**B7. Teacher can mark or overwrite any student's attendance** [P]. ATS:84-107 takes `student_id` from the request and writes the teacher's section onto it. A teacher of Nursery posts a Class 8 child as absent; the parent is notified and the real register is corrupted. Any date, including next year, is accepted [P].

**B8. Attendance corrections:** ATS:154-178 has no pending check, so a rejected correction can later be approved [P]; no self-approval check; any teacher can request on any record (AttendanceCorrectionController:25-40) [P].

**B9. Any teacher approves all marks for an exam, including their own** [P] (web:250; MarksController:78-84; MS:104-119). No principal verification then exists.

**B10. No marks validation** [P] (MarksController:38-65). 999/100 or negatives publish to report cards; text is cast to 0.

**B11. Exam publishes with nothing approved and locks forever** [P] (ES:97-136 lacks the approved count that `submitForPublish` has at :84-89). Draft or submitted marks are then permanently unpublishable.

**B12. Management approval for identity corrections is not enforced** [P] (SC:378). Principal alone changes DOB, admission number or Aadhaar.

**B13. Teacher sees and exports the whole school** [P]. SC:30-53, 165-199, 492-523 and GlobalSearchController have no allocation scoping. Includes addresses, mobiles, Aadhaar last 4, documents, scholarships, audit history.

**B14. Homework has no ownership or allocation check** [P] (HomeworkController:50-119). Any teacher creates, edits or publishes for any class. Parents see every class's published homework.

**B15. Complaint internal notes are shown to the parent** [P] (v:communication/complaints/show.blade.php:23-31; `Complaint::messages()` unfiltered at app/Models/Complaint.php:55).

**B16. Notice audience ignored** [P] (NoticeService:47-60). A staff-only notice is listed for and pushed to parents.

**B17. Dashboard widget API has no permission check** [P] (web:89-91). A parent gets `/api/widgets/kpi.dues` (HTTP 200). Cross-scope; breaks "teacher cannot view financial reports".

**B18. Student and certificate files are public static files.** Certificates use sequential names (`public/uploads/certificates/{type}/{PREFIX-session-00001}.html`, CS:123-134), readable without login and unchanged after cancel. Student documents use UUID names (PublicUploadService:37-40) but any leaked link works for anyone forever. Import CSVs with PII also live under `public/uploads`.

**B19. Upload extension comes from the client** (PublicUploadService:37-40). MIME is content-sniffed, but a polyglot named `.html` or `.svg` could be served as active content (stored XSS); `public/uploads/.htaccess` blocks script extensions only, and only on Apache. Homework attachments have no `mimes` rule. Not exploited: **UNVERIFIED**.

#### Medium

- **B20.** Promote or section change within a session returns 500 [P] (SC:438-449 inserts a second enrollment against the unique student/session index).
- **B21.** Duplicate detector misses full names [P] (StudentDuplicateDetector.php:16-35); direct admission and import do not check at all.
- **B22.** Office can admit directly without principal approval [P] (web:116-117).
- **B23.** Guardian changes audit as null to null [P] (SC:259).
- **B24.** Father and mother details discarded [P] (AS:26-197).
- **B25.** Timetable: previous-session slot blocks the teacher [P] (TTS:79-85); saving over an occupied period silently replaces it (TTS:15-40).
- **B26.** Import batch can be re-run and re-committed, duplicating students (IS:89-128). Batch `show` has no owner check (ImportCenterController:72-105). Both **UNVERIFIED** by execution.
- **B27.** `catch (RuntimeException)` also catches `QueryException`, so raw SQL errors (table and column names) are flashed to users (exam, timetable, import controllers). **UNVERIFIED** by execution.
- **B28.** Unhandled errors (500): section/class mismatch on admission (AS:36), duplicate section name, bad homework attachment type after the row is saved, disallowed upload type from PublicUploadService. **UNVERIFIED** by execution.
- **B29.** Duplicate session names accepted [P].
- **B30.** Admission, enquiry and certificate numbers are generated by count or max without a lock; concurrent use collides. Admission numbers can be reused after correction.
- **B31.** Force-admit records no reason and works on incomplete drafts (EC:218-232).

#### Low

- Student CSV export: formula injection from names; not audited (SC:492-523).
- Absent notification resent on each resubmit (ATS:123-132).
- Orphan view `enquiries/edit` references a missing route.
- Withdrawal leaves enrollment active; no restore for archived students.
- Timetable view has a stray `")` in the section option (v:academic/timetable/index).
- Past due dates and future DOBs accepted.

---

### 5. Test coverage gaps

**What exists (in scope):** AdmissionWizard, AdmissionWorkflow, DirectAdmission, StudentEdit, StudentProfile, AttendanceCorrection, AttendanceMarking, AbsentDispatch, ExamPublish, PublishedMarksLock, ClassSetup, Homework, TimetableConflict, ImportCenter (fee heads only), HolidayCalendar, CertificateIssue, ComplaintFlow, NoticeBoard. They are mostly happy paths.

**Missing, in priority order:**

1. Parent/student scoping: attendance reports and corrections, report cards, homework, notices, complaints, widgets (acceptance test 19).
2. Teacher sends a foreign `student_id` in attendance; requests correction for a foreign record (test 3).
3. Marks approve by teacher; marks above max or negative; publish with no approvals; unassigned section marks.
4. Enquiry stage guards: edit after submit/approve, resubmit rejected, reject admitted, approve before verification, birth certificate bypass, step skipping.
5. Management-only correction approval, rejection, self-approval, invalid new value.
6. Promote same session, cross session, withdrawn student, enrollment history preserved.
7. Before/after audit for guardian and photo edits (test 18).
8. Duplicate detection; admission number uniqueness and non-reuse.
9. Parent account creation: password, email collision with staff.
10. Upload tests: type, extension, size, public access.
11. Student and enquiry import; re-commit; BOM; batch access.
12. Homework ownership and attachments; timetable period and cross-session conflicts.
13. Academic session create, make current, previous-session access (test 20).
14. Attendance date range, edit window, lock, holidays, double review.
15. Certificate TC for withdrawn student; file access after cancel.

## Part C: Finance

Basis: code only, checked against `plan.txt`. Project: `C:/xampp/htdocs/newschool`.

**Verification**
- `php artisan test --compact`: 82/82 pass.
- Probe tests (in-memory SQLite) are in a throwaway test (not kept in the project). **[RT]** means reproduced there at runtime, **[CR]** means found by reading code, **[UNVERIFIED]** means inferred only.
- The project tree and MySQL were not touched.

**Status:** Done = usable end to end. Partial = some layer is missing or wrong (a column with no UI counts as Partial). Missing = nothing functional.

**Path shorthand**
| Short | Path |
|---|---|
| FCS | app/Services/FeeCollectionService.php |
| FSS | app/Services/FeeStructureService.php |
| FWS | app/Services/FeeWaiverService.php |
| AE | app/Services/ApprovalEngine.php |
| RfS | app/Services/Accounts/RefundService.php |
| RbS | app/Services/Accounts/ReimbursementService.php |
| PRS | app/Services/Accounts/PurchaseRequestService.php |
| ExS | app/Services/Accounts/ExpenseService.php |
| Ctl/… | app/Http/Controllers/… |
| V/… | resources/views/… |
| web | routes/web.php |
| Mig-fee | database/migrations/2026_11_16_184311_create_fee_and_approval_tables.php |
| Mig-acc | database/migrations/2026_11_17_152601_create_accounts_and_academic_phase45_tables.php |

---

### 0. Headline: what does not work at all

1. **Reimbursements and expenses cannot be paid from the UI.** The routes exist (web:222, 238), but neither index view has a pay form (V/accounts/reimbursements/index, V/accounts/expenses/index). [RT]
2. **Teachers and office staff cannot reach any accounts page.** The outer group needs `accounts.view|fees.refund.request|fees.collect` (web:207). Their `accounts.reimburse.request` and `accounts.purchase.request` permissions are therefore useless. Module 10's main users get 403. [RT]
3. **Approvers cannot see what they are approving.** V/approvals/show shows title, amount, requester and the action log only (plus a fee plan snapshot). No reason, student, bill, quotation or payment is shown.
4. **Late fees are never calculated.** The settings are stored, but nothing writes `late_fee_amount`. [RT]
5. **No receipt view, print or PDF** for fee, refund, voucher or PO. `fee_receipts.pdf_path` is never written.
6. **No notifications for any fee or finance event.** The `fees.dues_overdue` alert rule (AlertRuleService:31-33) is only defined. routes/console.php has no schedule.
7. **7 of the 8 financial report export keys return a plain student list** (only `fees.defaulters` is real). [RT for 3; CR for the rest]

---

### 1. Requirement tables

#### 1.1 Role rules touching finance (spec 1.2–1.5)

| Requirement | Status | Evidence | Missing / wrong |
|---|---|---|---|
| Either management authority can approve routine financial requests | Done | AE:82-121; User::isManagement | |
| High-risk requests need BOTH authorities, configurable | Partial | RfS:62-63, RbS:47-48, ExS:41-42, PRS:83-84; SettingsSeeder `finance.dual_approval_threshold` | Counts any 2 distinct users, so two `management_1` accounts satisfy it [RT]. Waivers and fee structures are never dual (FWS:66, FSS:89). No settings UI for the threshold |
| Same approval not twice | Done | AE:91-93, 254-260 | |
| Initiator cannot self-approve | Done | AE:237-242 | |
| Approval requirements configurable without code | Partial | threshold setting only | No UI, no per-type rules, no approval limits |
| Management can view all financial information | Partial | | No screens for closings, adjustments, vendors, or expense/reimbursement detail |
| Principal cannot approve/execute refunds, reimbursements, waivers | Done for approve | FWS:118-120; RbS:123; RfS approve needs `fees.refund.approve` | But Principal can **reject** them after approval (see §4 #3) |
| Principal views fees and dues | Done | seeder `fees.ledger.view` | |
| IT cannot approve or change transactions | Done | seeder: no fee write keys | IT has `reports.financial` |
| Accountant: create fee invoices | Missing | invoices only via publish/admission (FSS:126-150) | No manual invoice or ad-hoc charge |
| Accountant: record cash/UPI, ledgers | Done | Ctl/Fees/FeeCollectController | 200-account limit (§4 #9) |
| Accountant: generate receipts | Partial | FCS:80 | Number only, no document |
| Accountant: verify refund requests | Missing | `fees.refund.verify` is seeded and never used | |
| Accountant: prepare reimbursement requests | Missing | accountant lacks `accounts.reimburse.request` [RT 403] | |
| Accountant: reconcile payments | Missing | | |
| Accountant cannot delete receipts | Done | no delete route | |
| Accountant cannot change entries without **authorised** reversal | Missing | web:179; FCS:98-147 | Accountant reverses own receipt alone, with no approval [RT] |
| Accountant cannot independently change fee structures | Partial / violated | publish needs management (FSS:111) | Accountant can archive a published plan (web:175; Ctl/Fees/FeePlanController:265-288) and toggle head optional/active (web:163), which changes future billing |
| Teacher no school-wide financial data | **Violated** | | Teacher opens any student ledger, all fee plans and collection/dues widgets [RT] |
| Parent sees only linked children | **Violated** | | §4 #1 |

#### 1.2 Module 07: Fee management

**Ledger and configuration**

| Requirement | Status | Evidence | Missing |
|---|---|---|---|
| Student-wise financial ledger | Partial | FeeLedgerService::studentLedger; V/fees/ledger/show | No chronological debit/credit or running balance. Adjustments loaded but not displayed; refunds absent; no print |
| Admission fee | Done | head ADMISSION, FSS:230-250 | |
| Tuition fee | Done | head TUITION | |
| Annual fee | Done | head ANNUAL | |
| Examination fee | Done | head EXAM | |
| Development fee | Done | head DEVELOPMENT | |
| Other authorised charges | Partial | heads CAUTION/TRANSPORT/ACTIVITY/OTHER plus custom | No per-student ad-hoc charge; custom heads need no authorisation |
| Class-wise structures | Partial | Ctl/Fees/FeePlanController:45-189 | Heads, amounts and instalments cannot be edited after the draft is saved (edit form has name and late fee only) |
| Student-specific structures | Missing | | Only optional-head choice at admission |
| Instalments | Partial | FeePlanController:108-170 | Hard-coded 3 quarters; names and count not configurable |
| Due dates | Partial | FeePlanController:109-111 | Hard-coded 15 Apr / Aug / Dec of the start year; Dec instalment covers the rest of the year; no UI |
| Late fees | Partial (inert) | Mig-fee `late_fee_type/amount/grace_days/late_fee_cap`; views plans/create, edit | No calculation, job or manual apply |
| Sibling concessions | Missing | `FeeAdjustment::TYPE_SIBLING` constant only | Not selectable (FeeWaiverController:64), no sibling detection |
| Approved discounts | Partial | waiver type `concession` | No standing or percentage discount |
| Session-wise structures | Partial | `fee_plans.academic_session_id` | No copy from the previous session; no arrears carry-forward (`opening_balance` always 0, FSS:161) |
| Optional fees | Partial | FSS:152-228 | Only choosable at admission/enquiry. Students billed via publish get none; no later opt-in or opt-out |

**Collection**

| Requirement | Status | Evidence | Missing |
|---|---|---|---|
| Cash | Done | FCS:28-96 | |
| UPI | Partial | FCS:44 | Reference required but not unique [RT duplicate accepted] |
| Online gateway (future) | Missing | | Acceptable as future; no webhook scaffold |
| Partial payments | Done | FCS:203-249 | |
| Advance payments | Missing | FCS:56-59 rejects amount > outstanding [RT] | |
| Outstanding balances | Done | FeeLedgerService:15-28 | |
| Payment references | Partial | `reference_no` | UI shows the input only for UPI, so bank transfer has none |
| Receipts | Partial | FeeReceipt | No view or print |
| Daily collection reports | Partial | FeeReportController:19-33 | Today only; no date filter or receipt list |
| Payment reconciliation | Missing | | No bank/UPI matching. `cheque_status` stays `pending` forever (FCS:69), yet the cheque counts as collected |

**Workflow: fee setup**

| Step | Status | Evidence | Missing |
|---|---|---|---|
| Management/authorised Principal creates draft | Partial | web:169-170 | Principal lacks `fees.structure.prepare`, so cannot even propose [RT 403]; accountant can |
| Fee details entered | Done | V/fees/plans/create | |
| Management reviews | Partial | V/approvals/show:21-27 | Shows class and instalment dates, **no amounts or heads** |
| Management approves | Done | FSS:105-124 | |
| Published | Done | FSS:126-150 | Second publish double-bills (§4 #4) |
| Student invoices generated | Done | FSS:152-228 | Imported students and class changes are not handled |
| Parents notified | Missing | | |
| Principal cannot activate without management | Done | FSS:111 | |

**Workflow: cash payment**

| Step | Status | Evidence | Missing |
|---|---|---|---|
| Accountant opens student fee account | Partial | V/fees/collect/create | Looks up by admission number only; 200-option limit |
| Selects invoice/instalment | Missing | FCS supports `invoice_ids`; the controller never passes it (FeeCollectController:76-84) and there is no input | Always oldest first |
| Enters amount | Done | | |
| System validates outstanding | Done | FCS:56-59 | |
| Confirms payment | Done | confirm dialog on submit button | No idempotency token |
| Receipt number generated | Done | FCS:264-271 | Race (§4 #8) |
| Ledger updated | Done | FCS:203-249 | |
| Parent receives receipt | Missing | | |

**Workflow: UPI payment**

| Step | Status | Missing |
|---|---|---|
| Reference entered or received | Done (entered) | |
| Accountant verifies | Missing | Posted immediately; no verification state |
| Payment confirmed | Partial | Same single submit |
| Receipt generated / ledger updated | Done | |
| Future gateway confirms via webhooks | Missing | |

**Rules**

| Rule | Status | Evidence | Missing |
|---|---|---|---|
| Unique transaction ID | Partial | only auto-increment `fee_payments.id` | No formatted transaction number |
| Unique receipt numbers | Done at DB level | Mig-fee unique `receipt_no` | `count()+1` collides under concurrency |
| Partial payments update outstanding | Done | | |
| Receipt never silently edited or deleted | Done in app | reversal sets `is_reversed` | DB cascades would delete receipts if a student or account row were deleted |
| Correct via reversal/adjustment | Partial | FCS:98-147 | Reversal only; no approval, no adjustment entry, no reversal receipt |
| Daily cash closing | Partial | FCS:176-198 | See §1.9 |
| Session-wise and student-wise data | Done | Mig-fee | |

#### 1.3 Module 08: Waiver, concession, scholarship

| Function | Status | Evidence / gap |
|---|---|---|
| Separate module linked to ledger | Done | /fees/waivers, FWS:148-212 |
| Full waiver | Partial | Type the amount; no "full" option; cannot cover already paid amounts |
| Partial waiver | Done | |
| Temporary concession | Partial | type `concession`, no dates in UI |
| Merit / need-based / management scholarship | Missing | one generic `scholarship` type, no subtype |
| Sibling concession | Missing | constant only |
| Special concession | Partial | generic `concession` |
| Scholarship renewal | Missing | |
| Scholarship cancellation | Missing | `STATUS_CANCELLED` unused |
| Scholarship expiry | Missing | `effective_to` never set or read; no job |
| Student-wise concession history | Missing | session-wide list only (FeeWaiverController:19-31); ledger does not list adjustments |

**Required request information**

| Field | Status | Evidence / gap |
|---|---|---|
| Request number | Partial | only `APR-{id}` (ApprovalRequest::reference) |
| Student ID | Done | `fee_adjustments.student_id` |
| Student name | Done | relation, shown in list; approval title shows `#id` only (FWS request) |
| Academic session | Done | taken from account |
| Fee category | Missing | no fee head field (only optional invoice) |
| Requested amount or percentage | Partial | amount only |
| Reason | Done | required; not shown to approver |
| Supporting documents | Missing | |
| Requesting user | Done | `created_by` |
| Principal recommendation | Partial | action row only; list button sends no note |
| Management decision | Done | approval_actions |
| Effective start and end date | Partial | columns + FWS:43-44; **no inputs, controller does not validate or pass them** |
| Approval date | Done | approval_actions.created_at |
| Approval comments | Partial | inbox has a note box; waiver list buttons send none |

**Workflow**

| Step | Status | Evidence | Missing |
|---|---|---|---|
| Created by Principal / Accounts / Parent | Partial | web:192 | Parent not supported; office can also create |
| Supporting details attached | Missing | | |
| Accounts verifies ledger and impact | Partial | FWS:85-93 | Skipped for accountant-, management- and **principal**-created requests (FWS:50-56). No impact figures shown |
| Principal recommends / comments | Partial | FWS:95-108 | No comment field |
| Sent to management | Done | | |
| MA1 or MA2 reviews | Partial | | No reason, student balance or documents |
| Approve / Reject / **Return for correction** | Partial | | Return and resubmit missing |
| Ledger updated | Partial | FWS:148-212 | Item-level bug (§4 #10); stuck state (§4 #5) |
| Revised outstanding generated | Done | FWS:172-183 | |
| Parent notified | Missing | | |
| Audit record | Done | FWS apply/request/reject logs | |
| Principal-initiated skips recommendation | Done | FWS:54-56 | It also skips accounts verification |

**Rules**

| Rule | Status | Note |
|---|---|---|
| Not active before management approval | Done | |
| Defined effective period | Missing | open-ended; dates ignored when applying |
| Original amount stays visible | Done | `original_amount` untouched |
| Waived amount recorded separately | Done | `waived_amount` |
| Remaining payable calculated | Done | item-level `payable_amount` can go negative |
| Renewal needs new approval | Missing | no renewal |
| Cancellation preserves history | Missing | no cancellation |

#### 1.4 Module 09: Refunds

| Function | Status | Evidence / gap |
|---|---|---|
| Admission cancellation / duplicate / excess / withdrawal / other | Partial | RfS:38-47; type label only, no type-specific rules or link to withdrawal/admission |
| Refund calculation | Missing | manual amount; defaults to full payment |
| Refund verification | Missing | |
| Approval | Done (with defects) | RfS:108-131 |
| Payment execution | Partial | RfS:133-180; bank/UPI reference text only, no mode/date; no ledger effect |
| Refund receipt | Partial | number only (RfS:195-202) |
| Refund history | Partial | global paginated list; no filter, no student view |

| Workflow step | Status | Missing |
|---|---|---|
| Request created | Partial | Only accountant/management; no parent or office |
| Reason selected | Done | type + free text |
| Student and payment details attached | Done | `fee_payment_id` |
| Accounts verifies original transaction | Missing | only `isPosted` at request time (RfS:29) |
| Amount calculated | Missing | |
| Principal recommends | Missing | created directly as `pending_approval` |
| Management reviews | Partial | payment and reason not shown on approval page |
| Approves or rejects | Done | reject is open to non-management (§4 #3) |
| Accountant executes | Done | V/accounts/refunds/show:28-35; approval page has no execute form (endpoint web:203 unused by UI) |
| Payment reference entered | Done | |
| Refund receipt generated | Partial | number only |
| Student ledger updated | **Missing** | only appends to `fee_payments.notes` (RfS:169) [RT: outstanding and paid unchanged] |
| Parent notified | Missing | |
| Audit updated | Done | |

| Rule | Status | Evidence |
|---|---|---|
| Cannot exceed eligible refundable balance | **Missing (broken)** | RfS:34 compares one request with the payment only; 3 full refunds on one payment succeed [RT] |
| Duplicate requests detected | Partial | only while one is open (RfS:49-60) |
| Original payment unchanged | Partial | amount and status kept; `notes` is modified; payment can still be reversed afterwards |
| Approved refund cannot be edited silently | Partial | no edit UI, but it can be silently **rejected** by any `approvals.act` holder [RT] |
| Execution recorded separately from approval | Done | |
| Same user should not create, approve and execute | Done | self-approval blocked |

#### 1.5 Module 10: Reimbursements

| Function | Status | Evidence / gap |
|---|---|---|
| Staff request | Partial | RbS:28-93; only principal and management can reach the form [RT] |
| Teacher reimbursement | **Missing in practice** | 403 (web:207) |
| Travel / purchase / event / emergency | Missing | `category` column, validated, **no input**; everything saved as `travel` (RbS:63) |
| Bill upload | Partial | optional; no view or download link anywhere |
| Verification | Partial | "recommend" step only |
| Approval | Done | RbS:115-138 |
| Payment execution | Partial | RbS:140-175; **no UI** |
| Voucher generation | Partial | number only, no document |
| History | Partial | global list, everyone with access sees all claims; no detail page |

| Workflow step | Status | Missing |
|---|---|---|
| Staff/Teacher/Principal creates | Partial | teacher and office blocked |
| Category selected | Missing | |
| Amount and reason | Partial | title + optional notes; no required reason |
| Bills uploaded | Partial | not mandatory |
| Principal verifies | Done | RbS:95-113 |
| Management reviews | Partial | cannot see bill, date or notes |
| Approves/rejects | Done | |
| Accountant executes | Partial | backend only |
| Voucher generated | Partial | |
| Expense ledger updated | **Missing** | no `expenses` row is created |
| Applicant notified | Missing | |

| Special rule | Status | Note |
|---|---|---|
| Principal's own claim goes straight to management | Done | RbS:50-56 |
| Applicant cannot approve own | Done | RbS:100, 120 |
| No payment without evidence or authorised exception | **Missing** | approved and payable with no bill [RT accepted] |
| Duplicate bill detection | Partial | same claimant + bill_no only (RbS:35-45). Other claimant, or no bill_no, passes [RT]. Resubmit after rejection crashes [RT] |
| Unique reference number | Partial | voucher number only at payment; before that only `APR-id` |

#### 1.6 Module 11: Expenses and purchases

| Function | Status | Evidence / gap |
|---|---|---|
| Create purchase request | Partial | PRS:29-46; office blocked [RT 403]; accountant lacks the permission |
| Vendor management | **Missing** | `vendors` table and dropdowns, but no screen, route or seeder. Dropdown is empty |
| Quotation upload | Partial | one quote, only at creation; `addQuotation` has no other caller; no view/download |
| Purchase comparison | Missing | list of amounts only |
| Purchase approval | Done | PRS:109-152 |
| PO generation | Partial | number only (PRS:203-210), no document |
| Goods received | Missing | `goods_received_at` never written |
| Expense voucher | Missing | expenses have no voucher number column |
| Payment status | Partial | expense `status`; no pay UI |
| Asset registration | Missing | |
| Stock management | Missing | (later phase) |

| Workflow step | Status | Missing |
|---|---|---|
| Requester creates | Partial | |
| Principal verifies need | Partial | `recommend` (PRS:109-127) |
| Quotations where required | Missing | never required |
| Management reviews amount and purpose | Partial | description and quotes not on the approval page |
| Approves/rejects | Done | |
| PO generated | Partial | |
| Goods/service received | Missing | |
| Receipt verified | Missing | |
| Accountant records payment | Partial | separate expense, needs a **second** management approval (ExS:61-73); no invoice upload |
| Expense report updated | Missing | report export is a student list |
| Emergency purchases: separate exceptional process + records | Missing | checkbox only forces dual approval (PRS:84); same workflow, no justification or document |

#### 1.7 Accounts dashboard

| Requirement (Module 01: accountant sees collection, dues, expenses, transactions) | Status | Evidence |
|---|---|---|
| /accounts page | Partial | AccountsDashboardController + V/accounts/index: four link cards, **no figures** |
| Collection today / by mode / dues | Partial | main dashboard widgets (SettingsSeeder ~62-85) |
| Pending payouts | Partial | `accounts.pending_payouts` widget is seeded but not rendered (V/dashboard/index:25 lists other keys) |
| Monthly collection, monthly expenses, transaction list, pending refunds/waivers | Missing | |
| /fees hub | Done as navigation | V/fees/index |

#### 1.8 Fee and finance reports (Module 20)

| Report | Status | Evidence |
|---|---|---|
| Daily fee collection | Partial | today totals only; export key `fees.collection_daily` returns student list [RT] |
| Monthly collection | Missing | |
| Cash collection / UPI collection | Partial | today's totals only |
| Outstanding dues | Partial | **overdue only** (FeeLedgerService::defaulters); CSV; aging chart on /reports/analytics |
| Student ledger | Partial | screen only, no export |
| Class-wise collection | Missing | |
| Scholarship report | Missing | |
| Fee waiver report | Missing | list screen only; export is student list |
| Refund report | Missing | list screen only; export is student list [RT] |
| Reimbursement report | Missing | same |
| Expense report | Missing | same [RT] |
| Daily cash closing report | Missing | saved closings are never displayed |
| Payment reconciliation | Missing | |
| Approval pending / approved / rejected / decision history | Partial / Missing / Missing / Missing | inbox shows open items only; closed requests are not listed anywhere |
| PDF and Excel | Missing | CSV only |
| Exports permission-controlled and audited | Partial | ReportExportController:39 logs; FeeReportController::export (50-74) does not |

Cause of the student-list exports: ReportExportController::buildRows handles 4 keys and everything else falls to `default`. Affected finance keys: `fees.collection_trend`, `fees.dues_aging`, `fees.collection_daily`, `fees.waiver_summary`, `fees.refund_register`, `accounts.expense_ledger`, `accounts.reimbursement_status` (plus non-finance keys).

#### 1.9 Daily cash closing

| Aspect | Status | Evidence |
|---|---|---|
| Compute mode totals and receipt count, save | Done | FCS:149-198 |
| View / history / print | Missing | no query of `DailyCashClosing` outside the save |
| Physical cash count, denominations, variance | Missing | |
| Lock day (block later entry or reversal) | Missing | saved total stays 1000 after the only receipt is reversed [RT] |
| Back-dated or future payments | Not blocked | `paid_on` any date [RT 2030 accepted] |
| Future-date closing | Not blocked | [RT] |
| Re-close | Broken / silent | SQLite: unique-constraint crash [RT] (the `date` cast stores `00:00:00`, so the `updateOrCreate` lookup misses). MySQL DATE: would silently overwrite totals, closer and notes [UNVERIFIED] |
| Second-person approval | Missing | |

#### 1.10 Central approval engine (finance view)

| Item | Status |
|---|---|
| Statuses: Draft / Cancelled / Archived | constants or absent; unused |
| Under Verification, Pending Recommendation, Pending Mgmt, Pending Second, Approved, Rejected, Pending Execution, Executed | Done (Pending Execution only for refunds) |
| Returned for Correction, Re-submit | Missing |
| Cancel request | Partial: AE:171-176 has no route or caller |
| Assign verifier, approval limits, notify users, attachments | Missing |
| History | Partial: reachable only by direct link once closed |
| Record fields | reason, attachments, verification/recommendation status, execution reference are not first-class columns |
| Approval ≠ execution | Done for refunds; reimbursement approval is **never** moved to Executed on payment (RbS:159-173) |

#### 1.11 Developer acceptance tests

| # | Scenario | Verdict | Evidence / caveat | Existing test |
|---|---|---|---|---|
| 5 | Accountant records payment, cannot approve own refund | **Pass** | AE:237-242; RfS approve | ApprovalEngineTest, RefundFlowTest |
| 6 | Principal recommends scholarship, cannot approve | **Pass** | FWS:114-120. But Principal can reject an approved refund and reject via inbox | FeeWaiverApprovalTest |
| 10 | Approved refund cannot execute twice | **Partial** | same approval blocked (RfS:137, AE:140). Unlimited new refunds on the same payment [RT]; no row lock | yes (sequential only) |
| 11 | Rejected waiver leaves balance | **Pass** | FWS:134-146 | yes |
| 12 | Approved waiver updates ledger, amounts separate | **Pass (invoice level)** | item lines wrong for multi-head invoices; over-amount waiver wedges | yes (single head) |
| 13 | Refund preserves payment history | **Partial** | payment kept, but ledger never shows the refund | yes |
| 14 | Claimant cannot approve own reimbursement | **Pass** | RbS:120 | yes |
| 22 | Daily cash reconciles with receipts | **Partial / Fail** | only a snapshot sum; no view, lock or count; drifts after reversal | happy path only |
| 23 | Every financial approval has user, time, decision | **Pass for approvals** | approval_actions. Reversal, plan archive and cash closing have no approval at all | yes (engine only) |

---

### 2. Form field inventory

Legend: H = HTML `required`; S = server rule. All POST forms have CSRF.

#### 2.1 Fee head: create (GET/POST /fees/heads, V/fees/heads/index:46-65; FeeHeadController:24-46)
| name | label | type | H / S | rule | column |
|---|---|---|---|---|---|
| code | Code | text | Y/Y | max:30, alpha_dash, unique (checked before uppercasing) | fee_heads.code |
| name_en | Name (English) | text | Y/Y | max:120 | name_en |
| name_hi | Name (Hindi) | text | N/N | max:120 | name_hi (falls back to English) |
| sort_order | Sort order | number (100) | N/N | integer min:0; no HTML min | sort_order |
| is_one_time | One-time (admission/caution) | checkbox | N/N | boolean | is_one_time |
| is_optional | Optional / non-fixed | checkbox | N/N | boolean | is_optional |

No `is_active` input (forced true). No audit log on create.

#### 2.2 Fee head: edit (PUT /fees/heads/{head}; FeeHeadController:53-82)
name_en (H,S), name_hi, sort_order, is_active (hidden 0 + checkbox "Active"), is_one_time, is_optional ("Optional / non-fixed"). All validated and saved. `code` read only.

Also: Import Center `fee_heads` CSV (`code,name_en,name_hi`): name_hi is **required** there (ImportService:351-362) but optional in the form; code gets no max/alpha_dash check.

#### 2.3 Fee plan: create (POST /fees/plans, V/fees/plans/create; FeePlanController:45-189)
| name | label | type | H / S | rule | column |
|---|---|---|---|---|---|
| school_class_id | Class * | select | Y/Y | exists | fee_plans.school_class_id |
| name | Plan name | text | N/N | max:120; default "Session fee plan" | name |
| amounts[headId] | head name | number ≥0 | only TUITION / array required | numeric min:0; keys not validated (unknown ids skipped) | fee_plan_items.amount, fee_instalment_items.amount |
| late_fee_type | Late fee type * | select none/fixed/per_day | Y/Y | in: | late_fee_type |
| late_fee_amount | Late fee amount | number (no min) | N/N | min:0 | late_fee_amount |
| grace_days | Grace days | number (7) | N/N | integer min:0 | grace_days |
| late_fee_cap | Late fee cap (optional) | number (no min) | N/N | min:0 | late_fee_cap |

Mismatches: HTML requires Tuition, server does not. No session input (uses the header switcher). No instalment or due-date inputs. No max on amounts.
Unique index (session, class, name): a second plan with the default name throws an uncaught DB error (500) [CR, UNVERIFIED].

#### 2.4 Fee plan: edit (PUT; FeePlanController:201-227)
name (H,S), late_fee_type (H,S), late_fee_amount, grace_days, late_fee_cap. **No class, amounts or instalments.** A duplicate name gives a 500 [UNVERIFIED].

#### 2.5 Fee plan actions
| Form | Fields | Server checks |
|---|---|---|
| Submit for publish | none | draft or pending_approval (FSS:78) |
| Delete draft | _method | `fees.structure.prepare`, draft, no accounts |
| Archive | none | prepare or approve; not draft; also allows pending_approval |

#### 2.6 Fee estimate (GET /fees/estimate)
academic_session_id (H; not validated on the page route), school_class_id (H; same). JSON route validates both. `optional_fee_head_ids[]` checkboxes (V/components/fee-estimate-card:64) on admission forms: validated in StudentController:119-120 and AdmissionController:26-27; saved only as invoice lines, **not stored** as a selection for direct admission.

#### 2.7 Collect: lookup (GET)
`admission_no` (placeholder only, no label). `account_id` is read by the controller but has no input.

#### 2.8 Collect: payment (POST /fees/collect; FeeCollectController:63-92)
| name | label | type | H / S | rule | column |
|---|---|---|---|---|---|
| student_fee_account_id | Fee account | select (max 200) | Y/Y | exists (any session, any status) | fee_payments.student_fee_account_id |
| amount | Amount (₹) | number 0.01 | Y/Y | numeric min:0.01; no max/decimal:2 | amount |
| mode | Mode | select cash/upi/bank/cheque | Y/Y | in: (matches) | mode |
| paid_on | Paid on | text datepicker | Y/Y | date; no before_or_equal:today | paid_on |
| reference_no | UPI reference (hidden unless UPI) | text | N / service requires for UPI | max:80 | reference_no |
| cheque_no | Cheque number (hidden unless cheque) | text | N / service requires for cheque | max:40 | cheque_no |
| notes | Notes | textarea | N/N | max:500 | notes |

Mismatches: column `reference_no` labelled "UPI reference"; bank transfers get no reference input. No invoice selector, cheque date or bank name. Values left in a hidden field are still submitted.

#### 2.9 Payment reversal (ledger row; FeeCollectController:94-107)
`reason` (placeholder only; H,S; max:500) → reverse_reason.

#### 2.10 Fee hub ledger search (GET students.index)
`q`. Goes to the student list, not a ledger.

#### 2.11 Cash closing (POST /fees/closing; FeeReportController:76-94)
| name | label | H / S | rule | column |
|---|---|---|---|---|
| closing_date | Close day | N/N (null → today) | date; no before_or_equal | closing_date |
| notes | Notes | N/N | max:500 | notes |

Missing: counted cash. If the request omits `closing_date` entirely, `$data['closing_date']` is an undefined key (line 83) → error [CR].

#### 2.12 Waiver lookup (GET)
`admission_no` (H).

#### 2.13 Waiver request (POST /fees/waivers; FeeWaiverController:59-82)
| name | label | type | H / S | rule | column |
|---|---|---|---|---|---|
| student_fee_account_id | (hidden) | hidden | N/Y | exists | student_fee_account_id |
| amount | Amount (₹) | number | Y/Y | min:0.01; no max vs outstanding | amount |
| type | Type | select waiver/scholarship/concession | N/nullable | in: (matches) | type |
| fee_invoice_id | Invoice (optional) | select (includes paid invoices) | N/N | exists, **not scoped to account** | fee_invoice_id |
| reason | Reason | textarea | Y/Y | max:500 | reason |

Columns with no input: effective_from, effective_to. Model types without UI: sibling, staff, rte, late_fee, opening, reverse.

#### 2.14 Waiver row actions (V/fees/waivers/index:32-43)
Verify / Recommend / Approve / Reject buttons. The server accepts `note` (max:500) but **no input exists**. Reject button is hidden from principal (view line 41) although the route allows `fees.waiver.recommend`.

#### 2.15 Refund lookup (GET)
`admission_no` (H). `payment_id` query param supported.

#### 2.16 Refund request (POST /accounts/refunds; RefundController:55-78)
| name | label | type | H / S | rule | column |
|---|---|---|---|---|---|
| fee_payment_id | Payment | select | Y/Y | exists | fee_payment_id |
| type | Type | select (raw lowercase labels) | N/**Y** | in: 5 values (matches model) | type |
| amount | Amount (₹) | number (no min) | Y/Y | min:0.01; service ≤ payment | amount |
| reason | Reason | textarea | Y/Y | max:500 | reason |
| requires_dual_approval | **no input** | | | boolean | approval_requests.requires_dual_approval |

#### 2.17 Refund execute (RefundController:87-110)
`reference` (placeholder "Bank / UPI reference"; H,S; max:100) → refunds.execution_reference. No mode or date. Also endpoint /approvals/{id}/execute (`reference`, `note`) with no form.

#### 2.18 Reimbursement claim (POST; ReimbursementController:30-49)
| name | label | type | H / S | rule | column |
|---|---|---|---|---|---|
| title | Title | text | Y/Y | max:200 | title |
| amount | Amount (₹) | number (no min) | Y/Y | min:0.01 | amount |
| expense_date | Expense date | date | Y/Y | date; future allowed | expense_date |
| bill_no | Bill no | text | N/N | max:100 | bill_no |
| bill | Bill scan (PDF/image) | file accept .pdf,image/* | N/N | file max:5120, **no mimes** | bill_path |
| notes | Notes | textarea | N/N | max:500 | notes |
| category | **no input** | | | max:40 free text | category (always `travel`) |

#### 2.19 Reimbursement pay (endpoint only)
`payment_reference` required max:100. **No form.**

#### 2.20 Purchase request (POST; PurchaseRequestController:33-67)
All inputs are **placeholder-only, no `<label>`** except the checkbox.
| name | placeholder | H / S | rule | column |
|---|---|---|---|---|
| title | Title | Y/Y | max:200 | title |
| description | Description | N/N | max:1000 | description |
| estimated_amount | Estimated amount | N/N | numeric min:0 | estimated_amount |
| is_emergency | Emergency purchase | N/N | boolean | is_emergency |
| vendor_id | Vendor (optional) | N/N | exists; `old()` lost | vendor_id (+quotation) |
| quote_amount | First quote amount | N/N | min:0; 0 or blank drops the file silently | purchase_quotations.amount |
| quote | (none) file, no accept | N/N | file max:5120, no mimes | quote_path |
| vendor_name | **no input** | | max:200 | purchase_quotations.vendor_name (always null, so free-text vendors are impossible) |

#### 2.21 Purchase submit / execute
Submit: no fields. Execute: no fields; server accepts `selected_quotation_id` (**no input**), not scoped to the purchase in validation.

#### 2.22 Expense (POST; ExpenseController:43-62)
No labels at all.
| name | hint | H / S | rule | column |
|---|---|---|---|---|
| title | placeholder Title | Y/Y | max:200 | title |
| amount | **no label or placeholder** | Y/Y | min:0.01 | amount |
| expense_date | none | Y/Y | date | expense_date |
| vendor_id | "Vendor (optional)" | N/N | exists | vendor_id |
| purchase_request_id | "Link to PO (optional)" | N/N | exists + executed | purchase_request_id |
| notes | none | N/N | max:500 | notes |
| category | **no input** | | max:40 | category (always `general`) |

No bill upload, payment mode or dual-approval flag.

#### 2.23 Expense pay (endpoint only)
`payment_reference` required. **No form.**

#### 2.24 Approval inbox approve / reject (V/approvals/show:40-55)
`note` textarea in both; optional on server, including **reject** (placeholder says "Reason" but is not required).

---

### 3. Naming inconsistencies

**Routes and URLs**
- Fees under `/fees/*`, refunds under `/accounts/refunds`, approvals under `/approvals`, waiver actions under `/fees/waivers/approvals/{id}/…` (duplicating `/approvals/{id}/…`).
- Route names: `collect.store`, `closing.store`, `payments.reverse`, `plans.destroy` vs `plans.archive`.
- `reports.defaulters` returns the reports view; `reports.export` in the fee module exports only defaulters.
- Parameter `{purchaseRequest}` vs variable `$purchase`.

**Services**
- `app/Services/FeeRefundService` is a pass-through to `app/Services/Accounts/RefundService`. ApprovalController and tests use the wrapper; RefundController uses the real one.
- Fee services sit at the root; accounts services are under `Accounts/`.
- "create" verbs: `collect`, `request`, `create`, `createDraft`.

**Tables and columns**
- `fee_adjustments` = "waiver" in routes, UI and permissions.
- Actor columns: `recorded_by`, `requested_by`, `claimant_id`, `created_by`, `recorder` for expenses.
- Reference columns: `reference_no`, `execution_reference`, `payment_reference`; input `reference` vs `payment_reference`.
- Numbers: `invoice_no`, `receipt_no`, `refund_receipt_no`, `voucher_no`, `po_number`.
- `fee_receipts.is_reversed` vs `fee_payments.status='reversed'`.

**Number formats**
- `INV/{sessionId}/00001` (DB id, not session name; per session).
- `RCP|RFD|RMB|PO/{short}-{year}/00001` (calendar year in the label, but the sequence never resets).
- `APR-{id}`.
- In FCS:264-269, variable `$sessionName` holds the school short name and `$sessionId` is unused.

**Statuses**
| Entity | Pending / done words |
|---|---|
| Refund | pending → pending_execution → executed (+cancelled, unused) |
| Reimbursement | pending, pending_approval → approved → **paid** |
| Expense | pending (never used), pending_approval → approved → **paid** |
| Purchase | draft, submitted → pending_approval → approved → **executed** (means "PO issued") |
| Adjustment | pending → **active** (`approved` unused) |
| Plan | draft, pending_approval, published, archived |
| Approval | `pending_verify`, `pending_recommend` (spec: Under Verification, Pending Principal Recommendation); extra `pending`, `submitted` |

Views print raw `pending_approval` / `admission_cancel` (refund, reimbursement, expense, purchase lists) while others use the status pill.

**Permissions**
- `accounts.reimburse.approve` / `accounts.purchase.approve` are labelled "Recommend".
- `accounts.expense.manage` also gates reimbursement payment and PO issue.
- `fees.collect` also gates reversal and day closing.
- Unused or unreachable: `fees.refund.verify`; `fees.structure.approve`, `fees.waiver.approve`, `fees.refund.approve` (management only by bypass).
- `reimburse` vs "reimbursement".

**UI labels**
- "Waivers" / "Concessions" / "Request fee waiver" for one screen.
- "Fee hub" vs "Fee Management"; "Accounts hub" vs "Accounts".
- "defaulters" vs "Outstanding dues".
- "Execute · generate PO" then flash "Purchase order issued."
- Refund subtitle typo "Linked to an posted fee payment".
- Approvals subtitle omits reimbursement, purchase, expense.
- Success text "Request approved." even for recommend or first of two approvals.
- Ledger view uses `subtitle="Admission {{ … }}"` while other pages bind with `:subtitle`.
- No Hindi on any finance screen (heads store `name_hi` but it is not displayed).

**Money**
- Rupees in `decimal(12,2)`; PHP uses `float` with `round()` and 0.009 tolerances.
- `Money::format` vs raw `'₹'.number_format` (FCS:58, fee-estimate-card).
- Fee defaulter CSV writes formatted `₹1,23,456.00` text (FeeReportController:67); report-hub CSV writes unsymbolled but comma-grouped.

---

### 4. Bugs and security findings, ranked

#### Critical

**1. Parents (and teachers, office) can read any student's finances.** [RT]
- web:157 group admits `fees.ledger.view|…|students.view`.
- web:181 ledger has no further check; FeeLedgerController::show has no ownership check.
- web:183 reports and CSV admit `fees.ledger.view`, which parents hold.
- Scenario: a parent logs in, sees "Fee Management" in the sidebar, opens `/fees/ledger/students/{1..n}` and downloads `/fees/reports/export` (names, classes and dues of all defaulters).
- Teacher and office: any ledger (200).

**2. Unlimited over-refund.** [RT]
- RfS:34 and 49-63.
- Three executed ₹1,000 refunds against one ₹1,000 payment.
- The amount is never reduced by prior refunds; no ledger effect.
- Splitting also dodges the dual threshold.

**3. Any `approvals.act` holder can reject anything open, including management-approved refunds awaiting execution.** [RT]
- AE:123-129 has no role check; assertOpen treats `pending_execution` as open.
- web:199-204; ApprovalController:126-163.
- Principal rejected an approved refund; accountant rejected a waiver and a management-submitted fee structure.
- The same hole covers reimbursement, expense, purchase, leave and salary types [CR].

**4. Publishing a second plan for the same class double-bills every student.** [RT]
- FSS:175-181 de-duplicates by instalment id only, and nothing blocks or supersedes another published plan.
- ₹9,000 became ₹18,500 outstanding. Archiving the old plan first does not cancel its invoices [CR].

#### High

**5. An approved waiver that cannot be applied wedges permanently.** [RT]
- FWS:122-131: `approve` commits, then `execute` rolls back.
- Result: approval=`approved` (closed), adjustment=`pending`; cannot retry or reject.
- Triggers: amount above dues (accepted at request time), an invoice of another account or a paid invoice, or payments made while pending.
- The same two-step pattern is in FSS:117-121.

**6. Refund executes on a reversed payment, and a refunded payment can be reversed.** [RT]
- RfS:133-180 never re-checks `isPosted`.
- FCS:98-102 ignores refunds.
- Money leaves twice, or dues are restored for money already returned.

**7. Accountant can reverse their own receipts with no approval, even after day close.** [RT]
- web:179; FCS:98-147.
- Cash theft scenario: collect, issue receipt, close, reverse. The parent holds a receipt, the ledger shows dues, and the saved closing keeps the old total with nothing flagging it.

**8. Concurrency: no locks on state checks.** [CR, not load-tested]
- Numbering `count()+1` with no lock: FCS:264-271, FSS:252-257, RfS:195-202, RbS:188-195, PRS:203-210. Two cashiers at once give a unique violation (a `QueryException`, not caught, so 500 and payment lost).
- `reverse` checks `isPosted` outside the transaction and never locks (FCS:98-118): a double click can subtract `paid_amount` twice.
- Refund execute (RfS:137, AE:140), reimbursement/expense pay (RbS:142, ExS:104), PO execute and approve counters (AE:96) check in-memory state. Parallel requests can both succeed and overwrite the reference.
- Collection validates outstanding before locking; the allocation lock limits over-allocation, but a double submit posts two payments (no idempotency key).

**9. Fee collection stops working past 200 accounts.** [CR]
- FeeCollectController:39-50 lists the first 200 by admission number; the admission lookup only preselects an option if it is in that list.
- Student number 201 cannot be paid.

**10. Waiver is written against the wrong invoice line.** [CR]
- FWS:186-191 puts the whole amount on the first item.
- Admission ₹500 + tuition: a ₹2,000 waiver gives `payable_amount = -1500` on the admission line.

**11. Teachers, office and accountant are blocked from their own workflows; no pay UI.** [RT] See §0 items 1-2.

**12. Upload handling.** [RT / CR]
- PublicUploadService:37 keeps the client extension. A JPEG-magic file named `evil.html` is stored as `.html` under public/uploads (stored XSS on the app origin) [RT].
- PHP extensions are denied by `public/uploads/.htaccess` (Apache only; `.pht` not listed).
- Bills and quotes are publicly reachable by URL with no auth [CR].
- A disallowed type throws `InvalidArgumentException`, which is not caught: HTTP 500 [RT]. For purchases the draft is already saved and left orphaned [CR].

**13. Dashboard widget API has no authorisation.** [RT]
- web:89; DashboardWidgetController::show.
- Student, parent and teacher fetch `kpi.collection_today` and `kpi.dues`.
- The cache key omits the session, so values can be from another session [CR].

#### Medium

**14. Duplicate or stale fee-plan approvals can publish a rejected plan.** [RT] FSS:78 allows resubmit while pending; approveAndPublish never checks plan status. An archived plan can be re-published the same way [CR].

**15. Dual-approval bypasses.**
- Estimate ₹100 with a ₹500,000 quote: single approval (PRS:78-84) [RT].
- Expense linked to a PO has no amount cap and can be linked repeatedly (ExS:33-39) [CR].
- Two users of the same authority count (#2 in §1.1) [RT].
- Full waivers never need two (FWS:66).

**16. Reimbursement resubmitted with the same bill number after rejection: DB unique violation, 500.** [RT] RbS:37-45 vs the `reimb_claimant_bill_unique` index.

**17. No evidence requirement** for reimbursements (RbS:59). [RT]

**18. Payment dates unrestricted** (back and future dating) and **UPI references reusable**. [RT]

**19. Day closing** can be future-dated, re-closed (crash or overwrite) and keeps no prior values in audit (FCS:181-195). [RT / UNVERIFIED on MySQL]

**20. Accounts verification skipped** for principal-created waivers (FWS:54-56). [CR]

**21. Cheques count as collected** with no clear/bounce handling (FCS:69). [CR]

#### Low
- CSV formula injection: student names are written raw to CSV (FeeReportController:62-69, ReportExportController). [CR]
- Fee defaulter export is not audit-logged. [CR]
- `Cache::flush()` on every payment and waiver clears the whole application cache (FCS:275, FWS:208). [CR]
- Reimbursement, expense and purchase lists show all users' records to anyone with access; purchase `show` has no object check. [CR]
- Payment reversal audit has no old values (FCS:136). [CR]
- Amounts have no upper bound or `decimal:0,2`; values beyond decimal(12,2) would fail on MySQL. [UNVERIFIED]
- Outside my scope, worth a check: the root `.htaccess` serves any existing file (`RewriteCond !-f`), so under XAMPP `.env` and `storage/logs` may be downloadable. [UNVERIFIED]

**Controls that hold:** self-approval is blocked on every approve path; the same user cannot approve twice; rounding in instalment splitting puts the remainder on the last part; over-payment is rejected.

---

### 5. Test coverage gaps

**Existing finance tests:** FeeCollectionTest (3), FeeStructurePublishTest (2), FeeWaiverApprovalTest (5), RefundFlowTest (3), ApprovalEngineTest (4), ReimbursementTest (3), PurchaseRequestTest (2), plus FeeEstimateTest.

They mostly call services directly, so routes, middleware, controllers, validation and views are largely untested. That is why the 403s and missing pay forms pass CI. ApprovalEngineTest and RefundFlowTest also overlap heavily.

**Not tested**
- Object-level access to ledgers and reports for parent, teacher, office; widget API.
- Payment reversal (no test at all), double reversal, reversal after closing or refund.
- Cumulative refunds; refund on a reversed payment; reject after approval; unauthorised reject.
- ExpenseService entirely (create, approve, reject, pay).
- Reimbursement and purchase rejection; duplicate bill; uploads (size, type, extension).
- Dual approval by two distinct authorities for reimbursements and expenses; same user approving twice.
- Waiver over dues, on a specific invoice, multi-head; verify step; scholarship application.
- Republish / second plan; late fees; instalment generation from the controller (rounding).
- UPI/cheque requirements; over-payment; receipt numbering; concurrency (needs MySQL).
- Every HTTP form submit for collect, waiver, refund, reimbursement, purchase, expense, closing.
- Report exports' content.
- SQLite-only test runs hide MySQL differences (date comparison in closing, locking).

---

### 6. Suggested fix order
1. Add ownership and role checks on ledger, reports, plans and widget API; take `fees.ledger.view` school-wide access away from parents.
2. Refund ceiling (payment minus all non-rejected refunds, with row lock), ledger entry, block reversal/refund crossovers.
3. Permission checks inside `ApprovalEngine::reject`; disallow reject after approval.
4. One published plan per class/session.
5. Make approve + apply one transaction; validate waiver amount and invoice at request time.
6. Fix the accounts route group; add pay forms; show request details and attachments on the approval page.
7. Reversal approval, day lock, sequence-table numbering.

## Part D: Staff, portals, communication, documents, reports, deployment

Project: `C:\xampp\htdocs\newschool`. Spec: `plan.txt`. Date: 2026-12-24. Evidence is code only.

#### 0. Method

- Code read: routes, controllers, services, views, migrations, seeders, tests.
- **[P]** = behaviour confirmed by a throwaway test (not kept in the project; sqlite `:memory:`, public path redirected outside the project). 5/5 probe tests ran.
- **[H]** = confirmed by HTTP HEAD against `http://localhost/newschool/` (static files only; no bodies or secret values read).
- **[C]** = confirmed by reading the code path, not executed.
- **[U]** = unverified (inference, or needs a browser or device).
- The full suite was **not** re-run by me: `PayrollRunTest` and `CertificateIssueTest` write into the real `public/uploads` (see T-1). The "82 pass" figure is the caller's.
- Nothing in the project was modified, and MySQL was not touched. `git status` is unchanged.

Paths are relative to the project root. Abbreviations: `LS`=app/Services/Staff/LeaveService.php, `StS`=app/Services/Staff/StaffService.php, `SaS`=app/Services/Staff/SalaryService.php, `PS`=app/Services/Staff/PayrollService.php, `RPS`=database/seeders/RolesAndPermissionsSeeder.php.

---

### 1. Ranked bugs and security findings

#### Critical

| ID | Finding | Evidence | Failure scenario |
|---|---|---|---|
| S-1 | **Project root is the web root: `.env`, `.git/`, `storage/logs/laravel.log`, `database/database.sqlite`, `composer.json`, `storage/app/pdf_extract*.txt` are downloadable.** | `.htaccess` sends only non-existing files to `index.php` (`RewriteCond !-f`) and denies nothing. **[H]** all returned 200; `.env` Content-Length = 1178 = file size. | Anyone who can reach the server downloads `GET /newschool/.env` (APP_KEY, DB and mail config) or clones `.git`. Exposure beyond localhost depends on firewall/Apache binding **[U]**. Rotate APP_KEY after fixing. |
| S-2 | **Payslips, report cards, certificates, staff/student documents, homework files and import CSVs are public static files with no authentication.** Several names are predictable. | PS:56-79 `uploads/payslips/{Y}-{n}/EMP-{Y}-{00001}.html`; app/Services/Exams/ReportCardService.php:48 `{studentId}-{examId}.html`; CertificateService.php:128-134 `TC-2025-26-00001.html`; `public/uploads/.htaccess` blocks scripts only. **[H]** an existing payslip returned 200 with no session. | A logged-out visitor counts through URLs and reads every salary slip and report card. Certificate HTML also prints the verify token. Cancelled certificates stay downloadable. |
| S-3 | **Parents, students and teachers can read school-wide data (acceptance tests 19 and 4 fail).** No ownership scoping exists anywhere. | RPS:145-155 gives parent `fees.ledger.view, attendance.view, exams.view`; routes/web.php:157,181-187,146,150,242,252-253; app/Http/Controllers/Api/DashboardWidgetController.php:24 has **no** permission check. **[P]** parent got 200 on any student's ledger, fee reports, **defaulter CSV export**, fee hub, attendance reports, dues/collection widgets. Teacher got 200 on any ledger, widgets, student CSV export. Student got 200 on attendance reports and widgets. Report cards: ReportCardController.php:30-52 has no ownership check **[C]**. | A parent downloads the list of every child in arrears with names and amounts. |
| S-4 | **Default password `password` for auto-created parent accounts and all demo accounts; login form is pre-filled with a management account.** | app/Services/AdmissionService.php:206,214,277-281 (email `parent.<mobile>@school.test`); database/seeders/DemoUsersSeeder.php:14,30 (in DatabaseSeeder with no env guard; re-seeding resets passwords); resources/views/auth/login.blade.php:29,33,44. No password change or reset screen exists **[C]**. | Anyone who knows a parent's mobile logs in as them (then S-3). On a seeded production server, pressing Login signs in as Management Authority 1. |
| S-5 | **Salary can be changed with no approval.** "Set structure" replaces the active salary immediately. | SaS:25-60; routes/web.php:307-311; `salary.manage` is held by principal and accountant (RPS). **[P]** accountant set 999999; principal set their **own** salary to 500000. | Accountant raises any salary (including their own) and then runs payroll. Violates 1.2, 1.3, 1.5 and the Module 14 workflow. |
| S-6 | **Approval reject has no authorisation for leave, staff appointment and salary revision.** | app/Http/Controllers/Approvals/ApprovalController.php reject(); LS:118-133; StS:189-209; SaS:153-169; engine only blocks the creator. **[P]** accountant rejected the principal's leave and reset a staff appointment to draft. | Anyone with `approvals.act` (accountant included) vetoes management or principal decisions. |
| F-1 | **No way to create teacher/staff logins or allocate teachers to classes.** | `/modules/users` is a placeholder (routes/web.php:397); `TeacherAllocation` is written only by database/seeders/AttendanceDemoSeeder.php; `staff.user_id` only by StaffDemoSeeder. **[C]** | On a real install, teachers cannot log in; a manually created teacher sees "No markable sections". The teacher portal is unusable without seeded data. |
| F-2 | **In-app notifications are queued with no worker; dispatch rows are marked "sent" anyway.** | app/Notifications/DispatchInAppNotification.php:9, StudentAbsentNotification.php:11 (`ShouldQueue`); `QUEUE_CONNECTION=database`; MessageDispatchService::deliverInApp sets SENT right after `notify()`; routes/console.php has no schedule. **[C]** (tests use `sync`). | Under Apache/XAMPP the inbox stays empty while the ERP reports delivery. |

#### High

| ID | Finding | Evidence | Failure scenario |
|---|---|---|---|
| S-7 | Notice audience is ignored. | app/Services/Communication/NoticeService.php:36-45,56-58; NoticeController.php:17-20. **[P]** parent received and can read a `staff` notice. | Internal staff notice reaches every parent. `expires_at` is also ignored. |
| S-8 | Complaint "Internal note" is visible to the complainant. | resources/views/communication/complaints/show.blade.php:23-31 renders all messages. **[P]** | Staff's private remark about a parent is shown to that parent. |
| S-9 | Teacher can view every colleague's profile, phone, email and documents; all staff leave requests are unscoped. | RPS teacher has `staff.view`, `staff.leave.request`; routes/web.php:279-285; StaffProfileController.php:67-72; LeaveController.php:16-23. Documents **[P]**, leave list **[C]**. | A teacher opens another teacher's ID proof. |
| S-10 | Anyone with `staff.leave.request` can file leave for any staff member, with any type and any length. | LeaveController.php:39-50; LS:26-32; resources/views/staff/leave/create.blade.php lists all staff. **[P]** teacher filed leave for the principal; type "anything", 59 days accepted. | Forged leave; balances can be overdrawn; overlapping requests allowed. |
| S-11 | Uploaded file keeps the client's extension while only the sniffed MIME is checked. | app/Services/PublicUploadService.php:26-39. **[P]** a `%PDF` + `<script>` file was stored as `.html`. Served as HTML by Apache **[U]** (by extension, standard config). | Stored XSS on the ERP origin via staff document, student document or homework attachment. |
| S-12 | Global search injects names into `innerHTML` unescaped. | resources/js/app.js:175-177; GlobalSearchController.php returns raw names. **[C]**, not run in a browser. | A name containing `<img onerror=…>` (enquiry or CSV import) runs script in staff browsers. |
| S-13 | Dashboard shows the last 12 audit events to every role. | DashboardController.php:37-48; dashboard/index.blade.php "Recent Activity" unconditional. Parent dashboard 200 **[P]**, content **[C]**. | Parents see staff names and actions (payroll, salary, waiver). |
| S-14 | Teacher can mark attendance for students outside the allocated section. | app/Services/AttendanceService.php:72-85 checks the section, not that each `student_id` belongs to it. **[P]** | Crafted POST marks any child absent and triggers parent alerts (acceptance test 3, adjacent scope). |
| B-1 | Editing a notification template is silently reverted when the list loads (the save redirects to the list). | NotificationTemplateController::index → `ensureDefaults()`; NotificationTemplateService.php:44-59 `updateOrCreate`. **[P]** | Templates cannot be customised; disabled ones re-enable. |
| B-2 | Alert rules cannot be disabled, and no code ever evaluates them. | AlertRuleService.php:51-53 forces `is_active=true` on every index load. **[P]** | "Disable" flips back on redirect; no alert is ever raised. |
| B-3 | Most report exports return the wrong data. | app/Http/Controllers/Reports/ReportExportController.php:62-105: only `academic.student_strength`, `academic.enrollment_pipeline`, `fees.defaulters`, `staff.headcount`; the other 19 fall to `default` = student list. **[P]** `staff.payroll_summary` header = `Admission,Student,Class,Status`. | "Payroll summary", "Refund register" etc. download a student list under that report's name. It also lets HR-only roles pull student data. |
| B-4 | Salary `effective_from` is ignored. | SaS:52 and approveRevision (SaS:112-150) activate immediately; PS uses whatever is active. **[P]** a 2030-dated revision became active at once. | A next-April raise is paid this month; back-month payroll uses today's salary. |

#### Medium

| ID | Finding | Evidence / scenario |
|---|---|---|
| B-5 | Payroll month with no salaried staff is still set "processed" and can never be rerun; future months (to 2100) allowed. | PS:27-34,92 **[C]**. Run before entering salaries → that month is locked. |
| B-6 | No payroll approval, correction or reversal; net pay may be negative (deductions > gross). | SaS computeAmounts; PS **[C]**. |
| B-7 | Staff archive has no state check, no exit clearance, and leaves the user account active. | StS:227-240 **[C]**. Resigned teacher keeps logging in; a pending approval is orphaned. |
| B-8 | Staff attendance accepts any date, overwrites without history (audit old value null); the Save dropdown always defaults to "present". | StaffAttendanceController.php:35-45; StaffAttendanceService.php:38-49; staff/attendance/index.blade.php **[C]**. Re-saving an absent row without touching the list flips it to present. |
| B-9 | Leave approval does not override an existing attendance row; days include Sundays/holidays; no balance check; year-spanning leave charged to start year. | LS:40,157-194 **[C]**. |
| B-10 | Absent alert is re-sent on every re-save of the same day. | AttendanceService.php:122-132 **[C]**. Duplicate SMS to parents. |
| B-11 | Certificate `purpose` validates to 500 chars, column is VARCHAR(255). | CertificateController.php:60 vs migration 2026_11_17_161506 `string('purpose')` **[C]**. MySQL strict error (500) for 256-500 chars. |
| B-12 | Certificate student list is the first 500 **active** students. | CertificateController.php:47 **[C]**. Above 500 students some are missing; a withdrawn student cannot be given a TC from the UI. |
| B-13 | TC is issued to an active student with no approval or dues check; duplicates allowed; student stays active. | CertificateService.php:56-86 **[P]**. |
| S-15 | CSV formula injection; no UTF-8 BOM (Hindi garbles in Excel **[U]**). | ReportExportController.php:47-55, FeeReportController.php:56-70, StudentController.php:501-518 **[C]**. |
| S-16 | Defaulter export and student export are not logged; `export_logs` has no viewer and is not in the audit log. | FeeReportController.php:50; StudentController.php:492 **[C]**. Violates the Module 20 export rule. |
| S-17 | No ownership check on homework edit/publish; any `homework.manage` user (every teacher, office) acts on any class. Teachers can also approve their own marks (`exams.marks`). | HomeworkController.php edit/update/publish; MarksService.php:104-118; MarksController::approve has no section check **[C]**. |
| S-18 | Homework attachment with a disallowed type throws an uncaught exception (500) after the homework row is created. | app/Services/Academic/HomeworkService.php create() **[C]**. |
| S-19 | Complaint `student_id` accepted for any student; `category` free text. | ComplaintController.php:34-35 **[C]**. |
| B-14 | App timezone is UTC. | config/app.php:68 **[C]**. Certificate issue date is the previous day before 05:30 IST; notice, complaint and dispatch times show 5.5 h behind. |
| B-15 | PWA service worker install fails under `/newschool/`. | public/sw.js:3,7 caches `./offline.html`; **[H]** `/newschool/offline.html` = 404 (only `/newschool/public/offline.html` = 200). `addAll` rejects → no offline page. |
| S-20 | Production hardening absent: `APP_DEBUG=true`, `APP_ENV=local`, `LOG_LEVEL=debug`, DB `root` with empty password, no HTTPS or secure-cookie flag. | `.env` non-secret keys; `.env.example` defaults the same **[C]**. |

#### Low

- Principal detection is by designation substring (`Vice Principal` matches). app/Models/Staff.php `isPrincipalRole()`.
- Self-approval check for leave via `staff.user_id` is ineffective because nothing sets it (F-1).
- Certificate and ticket numbers use read-max-then-insert (race → unique violation). CertificateService.php:31-54; ComplaintService nextTicketNo.
- Dashboard shows a demo "Delete alert" button and admin shortcuts to all roles; hard-coded "LIVE" badge.
- Notice publish writes one row per user synchronously inside the request (1,000+ parents).
- `/communication/whatsapp` (bridge URL) visible to parents and teachers **[P]** (200).
- Staff CSV import commit: IT has `imports.commit` but not `staff.manage`, so StaffService rejects it. ImportService.php:455-465 **[C]**.

---

### 2. Requirement tables

Status: **Done / Partial / Missing**. A column with no UI is Partial.

#### Module 06: Staff attendance and leave

| Requirement | Status | Evidence | Missing |
|---|---|---|---|
| Staff profile | Partial | StaffProfileController.php:34-103 | Several fields have no input (section 3); no photo |
| Daily attendance | Partial | StaffAttendanceController.php:16-52 | Today only, one row per submit, no bulk, no remarks input, no history |
| Present/absent/late | Done | StaffAttendanceService.php:22-36 (+leave, half_day) | |
| Leave application | Partial | LeaveController.php:26-56 | Unrestricted target/type (S-10); no attachment, half day, overlap check or cancel |
| Leave balance | Partial | StS:152-160, LS:157-168 | Never displayed; never enforced; allocations hard-coded 12/6; no yearly rollover |
| Leave approval | Partial | LS:80-116 | Works; no note input on the leave list |
| Leave rejection | Partial | LS:118-133 | No authorisation (S-6) |
| Leave history | Partial | staff/leave/index.blade.php | One flat list of everyone; no filter, per-staff view, reason or approver shown |
| Monthly attendance report | **Missing** | none (only `todaySummary`) | Screen and export |
| WF: staff submits request | Partial | as above | Staff have no linked login (F-1) |
| WF: principal reviews, approves or rejects | Partial | LS:88-99; approvals screen | S-6 |
| WF: staff receives notification | **Missing** | no notify call in LS | |
| WF: attendance calendar updated | Partial | LS:170-194 | Existing rows untouched; no calendar view |
| Principal's leave needs Management | Partial | LS:66,86-91 (tests pass) | Designation heuristic; accountant can reject it **[P]** |
| Management-defined exceptional leave rules | **Missing** | none | No leave types or rules configuration |

#### Module 14: Staff and HR

| Requirement | Status | Evidence | Missing |
|---|---|---|---|
| Staff registration | Partial | StaffProfileController.php:39-65; StS:29-57 | Create form lacks gender, DOB, address, qualifications, employment type |
| Staff profile | Partial | staff/profiles/show.blade.php | Shows 4 fields + documents only |
| Qualification | Partial | free-text column, edit form only; not shown | Structured records, create input |
| Documents | Partial | StS:242-253 | No type list, delete/archive, versions; public URLs (S-2); upload not audited |
| Designation | Partial | free text | Master list |
| Department | Partial | free text, default "Academic" | Master list |
| Joining date | Partial | create only | Not editable or displayed |
| Employment status | Partial | `status` workflow; `employment_type` column has no input | `inactive` never set; no restore |
| Teacher allocation | **Missing** | F-1 | No UI |
| Leave / Attendance | Partial | Module 06 | |
| Salary details | Partial | SaS; staff/salary/show.blade.php | S-5; no history shown (loaded, not rendered) |
| Salary revision requests | Partial | SaS:65-108 | No rejection note UI on salary page; history hidden |
| Resignation | **Missing** | none | |
| Exit clearance | **Missing** | none | |
| WF: Office creates profile | Done | routes/web.php:281-282 | |
| WF: documents uploaded | Partial | optional, not required to submit | |
| WF: Principal verifies | Done | StS:88-112 | |
| WF: Management approves appointment | Done | StS:136-172; StaffAppointmentTest | Reject is unguarded (S-6) |
| WF: Management/IT authorises account | **Missing** | | |
| WF: login created | **Missing** | | |
| WF: role and permissions assigned | **Missing** | | |
| WF: staff activated | Partial | status `appointed` | No account activation |
| Revision: Principal/Management initiates | Partial | SaS:73 (`salary.manage`; accountant too) | |
| Revision: proposed salary and reason | Partial | salary/show.blade.php | Reason optional |
| Revision: Management reviews | Done | SaS:112-121; approvals screen | Approval screen shows title and net only **[U]** for detail |
| Revision: approval recorded | Done | ApprovalEngine | |
| Revision: effective date set | Partial | stored, not honoured (B-4) | |
| Revision: staff record updated | Done | new active structure | |
| Payroll (later phase) | Partial (extra) | PS; HTML payslips | B-5, B-6, S-2; no staff self-view; no PDF; no attendance/LOP |

#### Module 15: Parent portal and student login

There is **no parent portal**: no parent routes, controllers, views or child scoping. Parents get the staff layout with filtered sidebar.

| Requirement | Status | Evidence / missing |
|---|---|---|
| Parent login | Partial | Shared email/password login; default password (S-4); no mobile/OTP login |
| Parent verification | **Missing** | no OTP, activation or forced password change |
| Multiple children under one account | Partial | data only: AdmissionService.php:199-228 reuses the user by email; a new Guardian row per admission. No UI |
| Child selection | **Missing** | |
| Student profile | **Missing** | parent lacks `students.view` |
| Attendance | **Missing** (leaks all) | only school-wide `/attendance/reports` (S-3) |
| Fee invoice | Partial | `/fees/ledger/students/{id}` works for any id; no link to own child |
| Fee payment | **Missing** | no online payment |
| Receipt download | **Missing** | receipts are DB rows only; no receipt page or file |
| Scholarship/concession status | **Missing** | |
| Report cards | **Missing** (leaks all) | reachable through exams screens, any student |
| Homework | **Missing** | `/homework` shows all classes' homework; no sidebar link |
| Timetable | **Missing** | parent 403 **[P]** |
| Notices | Partial | all published notices, audience ignored (S-7), English only |
| Leave request (student) | **Missing** | |
| Complaint | Partial | communication/complaints/*; no child selector |
| Profile update request | **Missing** | correction requests are staff-only (routes/web.php:124) |
| Communication history | Partial | notification inbox only (and F-2) |
| WF: login → verify guardian → select child → dashboard → only that child | **Missing** | |
| Profile changes enter a request queue | **Missing** for parents | |
| Parent never accesses another child (1.7) | **Failed** | S-3 **[P]** |
| Student login (optional) | **Missing** | role and permissions seeded, no user creation or student link; if a student user were created it would see all attendance and report cards |

#### Module 16: Teacher portal

| Requirement | Status | Evidence / missing |
|---|---|---|
| Teacher dashboard | Partial | generic dashboard; only attendance widget and PWA banner are teacher-specific; admin buttons shown |
| Assigned classes | Partial | listed only inside attendance hub (AttendanceService.php:32-52); no allocation UI (F-1) |
| Student list | Partial | `students.view` shows **all** students; no "my students"; teacher can export all **[P]** |
| Attendance | Done* | AttendanceController; *S-14 and F-1 |
| Timetable | Partial | read-only, pick any section; no "my timetable"; no sidebar link (only via exams/index.blade.php:12) |
| Homework | Partial | create/edit/publish; no allocation restriction; no submission status; attachments never shown in list; link only via exams hub |
| Marks entry | Partial | exams/marks/edit.blade.php; allocation checked on edit/store/submit, not approve (S-17) |
| Academic reports | **Missing** | teacher gets 403 on reports hub **[P]**; only attendance list |
| Leave request | Partial | can submit, for anyone (S-10); sees all requests (S-9) |
| Notices | Partial | notice board; audience ignored |
| Class communication | **Missing** | |
| WF: login → role and assignment verification → classes displayed | Partial | only attendance and marks verify assignment |
| WF: system validates permissions | Partial | S-14, S-17 |
| WF: authority notified if approval required | **Missing** | no notification on leave, correction or marks submit |
| 1.6: submit attendance correction requests | Partial | from reports table; not limited to own classes **[C]** |
| 1.6: no school-wide finance | **Failed** | S-3 |

#### Module 18: Communication and notifications

##### Channels

| Channel | Status | Real or stub | Evidence / missing |
|---|---|---|---|
| In-app | Partial | real (database), queued with no worker | F-2 |
| WhatsApp Business | **Missing** | log stub returning fake id; nothing ever dispatches on it | Providers/WhatsAppLogProvider.php; no API, QR or webhook |
| SMS | **Missing** (stub) | log stub returns `ok` → row shows **sent** | Providers/SmsLogProvider.php:18-35; setting `sms.provider` is just a label; no UI to enable |
| Email | **Missing** | stub, never invoked; saved SMTP settings are never applied to the mailer | Providers/EmailLogProvider.php; SchoolSettingsController::updateSmtp; `MAIL_MAILER=log` |

Scheduled: **nothing** (routes/console.php has only `inspire`). Queued: only the two notification classes. No listeners, jobs, mailables.

##### Trigger events

| Event | Status | Channels actually fired | Evidence / missing |
|---|---|---|---|
| Admission confirmation | Partial | in-app, only wizard path with linked parent user | EnquiryApplicationService.php:357-366; English literal, no template, no dispatch row; direct admission sends nothing |
| Fee invoice generated | **Missing** | | |
| Payment receipt generated | **Missing** | | |
| Payment failure | **Missing** | | no gateway |
| Attendance marked absent | Partial | in-app; SMS stub if enabled | CommunicationService.php:19-55; in-app ignores templates and language; B-10 |
| Homework published | **Missing** | | template exists (NotificationTemplateService), never dispatched |
| Exam schedule published | **Missing** | | |
| Results published | **Missing** | | |
| Fee waiver approved/rejected | **Missing** | | |
| Scholarship approved/rejected | **Missing** | | |
| Refund approved/executed | **Missing** | | |
| Leave approved/rejected | **Missing** | | |
| Important school notices | Partial | in-app to every active user | NoticeService.php:47-79; S-7 |
| Complaint opened (extra) | **Missing** | | template only |

##### Rules

| Rule | Status | Evidence / missing |
|---|---|---|
| Delivery status stored | Partial | `message_dispatches` for SMS and notices only; absent/admission in-app not logged; "sent" is not delivery; `queued` never used |
| Failed messages visible | Partial | communication/dispatches + retry (IT, management); queue failures (`failed_jobs`) have no UI |
| No sensitive info in previews | Partial | current texts carry child name and admission status; no policy or masking; no financial messages exist yet |
| ERP is official record | Done | records saved independently; note: notifications are sent inside the attendance DB transaction |
| Hindi and English templates | Partial | `student.absent`, `notice.published`, `homework.published`, `complaint.opened` seeded hi+en; editing reverted (B-1); no create; no UI to set user locale, so Hindi is never selected; notice `title_hi/body_hi` never displayed |

Notices: draft/edit/publish works; archive has a service method but no route; publish does not require draft status.

#### Module 19: Documents and certificates

| Requirement | Status | Evidence / missing |
|---|---|---|
| Upload student documents | Done | StudentController.php:303-330 (public files, S-2) |
| Upload staff documents | Done | StS:242-253 (public, S-11) |
| Organise by student and session | Partial | `academic_session_id` stored; no session grouping or filter **[C]** |
| Fee receipts | **Missing** | number only; no printable receipt |
| Report cards | Partial | minimal unstyled HTML: subject and result only (ReportCardService.php); no max marks, totals, grade, attendance, class, signature, Hindi |
| Transfer certificates | Partial | two-line template; no parents' names, DOB, class last attended, leaving date, reason, conduct, dues, signature |
| Bonafide certificates | Partial | works; no DOB, father's name, signature or seal |
| Admission letters | Partial | basic bilingual template |
| Student ID card | Partial | name/number/class only; no photo, DOB, contact, blood group; full-page layout |
| Certificate numbers | Done | CertificateService.php:31-54 |
| Issue dates | Done | `issued_on` (UTC, B-14) |
| Version history | **Missing** | no reissue or versions; report cards are overwritten (`updateOrCreate`) |
| Verify by reference/QR | Partial | token URL works (CertificateTest); **no QR image**; no lookup by certificate number |
| WF: request | Partial | issuer creates directly; no request record |
| WF: details loaded / data validated | Partial | only type and student validated |
| WF: required approval | **Missing** | |
| WF: generated, numbered | Done | |
| WF: issuance logged | Done | AuditLogger `certificate.issue` |
| WF: download/print | Partial | HTML download; no PDF, no print button |

No PDF library is installed (composer.json), so **no PDF exists anywhere**.

#### Module 20: Reports

Formats: **CSV only**. PDF: none. Excel: none. "Hub CSV" below means the hub button; "wrong" means it downloads the generic student list (B-3).

| Report | Status | What exists / missing |
|---|---|---|
| Student register | Partial | students/export CSV (7 columns, status filter); not logged |
| Class-wise strength | Done (CSV only) | hub `academic.student_strength`; no on-screen view, no section split |
| Admission report | Partial | hub `enrollment_pipeline`: enquiries, last 500, no date filter |
| Withdrawal report | Partial | only student export with `status=withdrawn`; no date/reason columns |
| Student promotion report | **Missing** | |
| Daily attendance | Partial | /attendance/reports screen; hub `attendance_daily` **wrong**; no export |
| Monthly attendance register | **Missing** | |
| Class-wise attendance | Partial | class filter on screen (summary cards ignore it); no percentage; hub `attendance.section_wise` **wrong** |
| Student-wise attendance | **Missing** | profile tab is just a link |
| Staff attendance | **Missing** | hub `staff.attendance` **wrong** |
| Attendance correction history | Partial | /attendance/corrections list; no export or filters |
| Daily fee collection | Partial | today's totals on /fees/reports; no date choice or line register; hub `collection_daily` **wrong** |
| Monthly fee collection | **Missing** | only 14-day trend bars; hub `collection_trend` **wrong** |
| Cash collection | Partial | today's total only |
| UPI collection | Partial | today's total only |
| Outstanding dues | Done (CSV only) | defaulters screen, two CSV exports, aging chart; hub `dues_aging` **wrong** |
| Student ledger | Partial | screen; no print/export |
| Class-wise collection | **Missing** | |
| Scholarship report | **Missing** | per-student tab only |
| Fee waiver report | Partial | waivers list screen; hub `waiver_summary` **wrong** |
| Refund report | Partial | refunds list; hub `refund_register` **wrong** |
| Reimbursement report | Partial | list; hub **wrong** |
| Expense report | Partial | list; hub `expense_ledger` **wrong** |
| Daily cash closing | Partial | save form only (FeeReportController.php:76); no view of past closings |
| Payment reconciliation | **Missing** | |
| Examination performance | **Missing** | hub `exam_results` **wrong** |
| Subject-wise results | **Missing** | |
| Class-wise results | **Missing** | |
| Student progress | **Missing** | |
| Report card history | Partial | per-exam list only |
| Approval pending | Partial | /approvals list; no export; needs `approvals.act` |
| Approved/rejected requests | **Missing** | index filters to pending only |
| Management decision history | **Missing** | per-request history only on show page |
| User activity | Partial | /activity with user/module/date filters; no login report or export |
| Audit log | Partial | /activity shows when/user/module/action only; no old/new values, record id, reason, IP; no export |
| Data export history | **Missing** | `export_logs` written for hub only; no screen |
| PDF and Excel exports, permission-controlled and audited | **Missing / Partial** | no PDF/Excel; hub checks permission and writes `export_logs`; two other exports unlogged |

Other hub entries with no implementation (all **wrong**): `academic.attendance_summary`, `homework_status`, `timetable_coverage`, `staff.leave_balance`, `staff.payroll_summary`, `communication.notice_reach`, `dispatch_failures`, `complaints_sla`. Hub definitions exist only after seeding (`ensureDefaults` is not called by the controller).

#### Hindi/English localisation

| Item | Status | Evidence |
|---|---|---|
| Translation files | **Missing** | `resources/lang/en` and `hi` are empty directories; only two `__()` calls (LoginController.php:29,41) |
| Language switcher | **Missing** | no route or UI |
| Locale middleware | **Missing** | bootstrap/app.php appends only SetAcademicSession; `users.locale` never applied to `app()->setLocale` |
| User locale editable | **Missing** | set to `en` by seeders/AdmissionService only |
| Sidebar labels | Partial | `label_hi` used if `users.locale=hi` (SidebarService.php); editable in settings |
| Data with `_hi` fields | Partial | captured for classes, sections, subjects, sessions, heads, exams, holidays, notices, school name; displayed only in holidays list, report hub cards, certificate header |
| Certificates | Partial | bilingual headings and sentences (both always printed) |
| Verify and offline pages | Partial | small Hindi lines |
| Everything else (all screens, validation and error messages, login) | **Missing** | hard-coded English; `<html lang>` = en |
| Devanagari font | **[U]** | Manrope/Source Serif have no Devanagari; relies on OS fallback |

#### Mobile responsiveness / PWA

| Item | Status | Evidence |
|---|---|---|
| Viewport meta, off-canvas sidebar, responsive grids | Done | layouts/app.blade.php, app.js:65-100 |
| Attendance marking on mobile | Partial **[U]** | chips + sticky bar; not device-tested |
| Tables on narrow screens | Partial | staff profiles/attendance/leave/payroll, complaints, dispatches, templates use `erp-card overflow-hidden` with no horizontal scroll → columns likely clipped **[U]**; `x-data-table` screens scroll correctly |
| Manifest | Done | ManifestController.php (SVG icons only; installability on iOS **[U]**) |
| Service worker / offline | **Broken** | B-15 |
| Install prompt | Partial | teachers only, dashboard only |

#### Deployment readiness: **not ready**

| Item | Status | Evidence |
|---|---|---|
| Serve from XAMPP subfolder | Partial | root index.php + `.htaccess` with hard-coded `RewriteBase /newschool/`; `ASSET_URL=…/public`; build assets present |
| Secrets protected | **Failed** | S-1 |
| Uploads protected | **Failed** | S-2, S-11 |
| APP_DEBUG/ENV | **Failed** | S-20 |
| Production env template | **Missing** | `.env.example` is dev defaults (sqlite, debug) |
| Queue worker / scheduler | **Missing** | F-2 |
| Backups and restore, backup monitoring | **Missing** | none found |
| Log rotation | **Missing** | `LOG_STACK=single` |
| Demo-data separation | **Missing** | S-4 |
| Deployment docs | **Missing** | README is Laravel's default |
| Cleanup | Partial | junk scripts and extracts in `storage/app`; `.mcp.json`, `.grok`, `.cursor` in web root |
| Health check | Partial | `/up` and /health page |

#### Developer acceptance tests

| # | Test | Verdict | Evidence |
|---|---|---|---|
| 4 | Teacher cannot view financial reports | **FAIL** | `/fees/reports` and `/reports` are 403, but teacher gets any student ledger, collection and dues widgets **[P]** |
| 19 | Parents access only linked children | **FAIL** | S-3 **[P]**; no linkage check exists |
| 24 | Critical workflows work on mobile and desktop | **NOT DEMONSTRATED** | responsive shell exists; clipped tables likely; no device/browser tests |
| 25 | Hindi and English interfaces display correctly | **FAIL** | no Hindi interface |

---

### 3. Form field inventory

Legend: Req = HTML / server. "—" = none. Every POST form has CSRF. Date inputs with `js-datepicker` submit `Y-m-d` (app.js:12).

#### 3.1 Login: POST /login

| Input | Label | Type | Req | Rule | Column | Flags |
|---|---|---|---|---|---|---|
| email | Email | email | Y/Y | required,email | users.email | pre-filled demo account |
| password | Password | password | Y/Y | required,string | users.password | pre-filled `password` |
| remember | Remember me | checkbox | N/— | boolean() | remember_token | |

Session switch (topbar): POST /session/switch, `academic_session_id` select, no required / required,integer,exists. Available to every role.

#### 3.2 Staff profiles

**Filter** GET /staff/profiles: `q` (placeholder "Search name or code", code/first/last only, not middle); `status` select draft, pending_verify, pending_approval, appointed, archived (`inactive` constant missing).

**Create** POST /staff/profiles

| Input | Label | Type | Req | Rule | Column | Flags |
|---|---|---|---|---|---|---|
| first_name | First name | text | Y/Y | string,max:80 | first_name | |
| last_name | Last name | text | N/N | max:80 | last_name | |
| designation | Designation | text | N/N | max:80 | designation | drives principal logic |
| department | Department | text (default Academic) | N/N | max:80 | department | dashboard compares literal "Academic" |
| phone | Phone | text | N/N | max:20 | phone | no format |
| email | Email | email | N/N | email,max:120 | email | not unique |
| joining_date | Joining date | datepicker | N/N | date | joining_date | |

Validated but **no input**: middle_name, gender (max:20, no list), date_of_birth, employment_type (max:30), address, qualifications, notes. Columns never set by any UI: photo_path, user_id.

**Edit** PUT /staff/profiles/{staff} (draft or appointed)

| Input | Label | Type | Req | Rule | Column |
|---|---|---|---|---|---|
| first_name | First name | text | Y/Y | max:80 | first_name |
| middle_name | Middle name | text | N/N | max:80 | middle_name |
| last_name | Last name | text | N/N | max:80 | last_name |
| designation | Designation | text | N/N | max:80 | designation |
| department | Department | text | N/N | max:80 | department |
| phone | Phone | text | N/N | max:20 | phone |
| email | Email | email | N/N | email,max:120 | email |
| address | Address | textarea | N/N | string (no max) | address |
| qualifications | Qualifications | textarea | N/N | string (no max) | qualifications |

Flags: gender, DOB, joining_date, employment_type, notes cannot be edited (or entered at all for gender/DOB/type/notes).

**Workflow buttons:** submit, verify, approve, archive (confirm). No note textarea, no reject button (only via /approvals). Route `profiles.recommend` exists with no button; status pending_recommend is never set.

**Document upload** POST /staff/profiles/{staff}/documents (multipart)

| Input | Label | Type | Req | Rule | Column | Flags |
|---|---|---|---|---|---|---|
| doc_type | placeholder "Type" | text | Y/Y | max:60 | doc_type | free text; no label |
| title | placeholder "Title" | text | N/N | max:120 | title | |
| file | none | file | Y/Y | file,max:5120 (+MIME in service) | path | no `accept`; no label |

#### 3.3 Attendance and leave

**Staff attendance** POST /staff/attendance (one form per row)

| Input | Label | Type | Req | Rule | Column | Flags |
|---|---|---|---|---|---|---|
| staff_id | — | hidden | —/Y | exists | staff_id | |
| attendance_date | — | hidden (today) | —/Y | date | attendance_date | any date accepted server-side |
| status | column "Mark" | select present, absent, late, leave, half_day | —/Y | string,max:20 (list enforced in service) | status | not preselected to current |
| (none) | | | | nullable,max:200 | remarks | **validated, no input** |

**Leave apply** POST /staff/leave

| Input | Label | Type | Req | Rule | Column | Flags |
|---|---|---|---|---|---|---|
| staff_id | Staff | select | Y/Y | exists | staff_id | any staff |
| leave_type | Leave type | select casual, sick | N/Y | string,max:30 | leave_type | **no in:** rule; old() not restored |
| starts_on | From | datepicker | Y/Y | date | starts_on | label/name differ |
| ends_on | To | datepicker | Y/Y | after_or_equal:starts_on | ends_on | |
| reason | Reason | textarea | N/N | max:1000 | reason | never displayed on list |

**Approve/Reject** (leave list): no inputs; controller accepts `note` (max:500) with no field.

**Approvals screen** (approvals/show.blade.php): approve `note` textarea "Optional note"; reject `note` textarea "Reason", not required; rule nullable,max:500 → approval_actions.decision_note.

#### 3.4 Salary and payroll

**Set structure** POST /staff/salary/{staff}/structure

| Input | Label | Type | Req | Rule | Column | Flags |
|---|---|---|---|---|---|---|
| basic | Basic | number .01 | Y/Y | numeric,min:0 | basic | no max (decimal 12,2 overflow) |
| hra | Hra | number | N/N | numeric,min:0 | hra | label casing |
| allowances | Allowances | number | N/N | same | allowances | |
| deductions | Deductions | number | N/N | same | deductions | may exceed gross |
| (none) | | | | nullable,date | effective_from | **no input** |

**Request revision** POST …/revision: basic, hra, allowances, deductions as above; `effective_from` "Effective from" datepicker Y/Y date; `reason` placeholder only, N/N, max:1000 → salary_revisions.reason.

**Payroll run** POST /staff/payroll/run: `year` "Year" number Y/Y integer 2000-2100 (no HTML min/max); `month` "Month" number 1-12 Y/Y.

#### 3.5 Communication

**Notice create/edit** POST /communication/notices, PUT /{notice}

| Input | Label | Type | Req | Rule | Column | Flags |
|---|---|---|---|---|---|---|
| title | Title (EN) | text | Y/Y | max:200 | title | |
| title_hi | Title (HI) | text | N/N | max:200 | title_hi | never displayed |
| body | Body (EN) | textarea | Y/Y | string | body | |
| body_hi | Body (HI) | textarea | N/N | string | body_hi | never displayed |
| audience | Audience | select all, staff, parents, students | N/Y | in: (matches) | audience | **not enforced** |
| expires_at | Expires on | create: `type=date`; edit: `type=text` | N/N | date | expires_at | **not enforced**; inconsistent type |

**Complaint create** POST /communication/complaints

| Input | Label | Type | Req | Rule | Column | Flags |
|---|---|---|---|---|---|---|
| subject | Subject | text | Y/Y | max:200 | subject | |
| category | Category | select general, fees, transport, academic, staff | N/N | max:40 | category | no in: rule |
| body | **Details** | textarea | Y/Y | string | body | label/name differ |
| (none) | | | | exists:students | student_id | **no input** |

Columns with no UI: priority (not validated either), assigned_to, status `closed`.

**Reply:** `body` (placeholder "Reply…", Y/Y) → complaint_messages.body; `is_internal` "Internal note" checkbox → is_internal.
**Resolve:** button only; `resolution_notes` validated, **no input**, column resolution_notes.
**Template edit** PUT: `subject` "Subject" N/N max:255; `body` "Body" Y/Y; `is_active` hidden 0 + checkbox "Active". No placeholder help or validation; key/event/channel/locale read-only. Saves are reverted (B-1).
**Dispatch filter:** `status` pending, queued, sent, failed (`queued` never occurs); `failed_only` accepted with no input; no channel/event/date filter. **Retry** button.
**Alert toggle**, **mark read**, **mark all read**, **notice publish**: buttons only. Alert threshold, roles and channels have no UI.

**SMTP** POST /settings/smtp: host, port (number, 1-65535), encryption (free text, max:20), username, password (blank keeps), from_name, from_address (email). All optional. Saved, never used. No inputs for `sms.*`, `email.enabled`, `whatsapp.*`.
**Identity** POST /settings/identity: name_en (Y/Y,180), name_hi, short_name (40), address (500), phone (30), email, logo (file image/*, 2048 KB).
**Sidebar** POST /settings/sidebar: items[n][id|label_en (Y/Y,80)|label_hi|sort_order (N in HTML / Y server)|is_active].

#### 3.6 Certificates

| Form | Input | Label | Type | Req | Rule | Column | Flags |
|---|---|---|---|---|---|---|---|
| Filter | type | "All types" | select | — | — | type | `student_id` filter accepted, no input; no status/date/number filter |
| Issue | student_id | Student | select | Y/Y | exists | student_id | 500 active only |
| Issue | type | Type | select (4) | Y/Y | in: (matches) | type | |
| Issue | purpose | Purpose (optional) | text maxlength 500 | N/N | max:500 | purpose (255) | B-11; not printed on ID card or admission letter |
| Cancel | cancel_reason | placeholder | textarea | Y/Y | max:1000 | cancel_reason | |

`payload` column: no input (TC details cannot be captured).

#### 3.7 Teacher portal and report filters

**Homework create/edit** POST /homework, PUT /{homework}

| Input | Label | Type | Req | Rule | Column | Flags |
|---|---|---|---|---|---|---|
| title | Title | text | Y/Y | max:160 | title | |
| school_class_id | Class | select | Y/Y | exists | school_class_id | not limited to allocation; old() lost on create |
| section_id | Section (optional) | select | N/N | exists | section_id | need not belong to class |
| subject_id | Subject | select | N/N | exists | subject_id | need not belong to class |
| due_on | create "Due date" / edit "Due on" | date / text | Y/Y | date (past allowed) | due_on | label and type differ |
| description | Description | textarea | N/N | string | description | never shown in list |
| attachments[] | Attachments | file multiple | N/N | file,max:5120 | homework_attachments | create only; never listed |

**Attendance sheet select** GET /attendance/mark: section_id (Y/Y exists), date (Y/Y date).
**Attendance submit** POST: section_id, date (hidden), rows[n][student_id] (exists, not tied to section), rows[n][status] in:present,absent,late,leave; lock_now checkbox.
**Correction request** (reports rows): new_status select (N in HTML), `reason` placeholder "Reason" Y. The `@selected($st !== status)` expression selects several options, so the last non-current one wins.
**Marks entry:** marks[id][marks_obtained] number .01, or [grade] + [descriptive_remark]; no Request validation in controller (rules live in MarksService **[U]**, outside scope); section_id hidden.
**Timetable slot** (hidden from teachers): section_id, school_class_id, day_of_week number 1-7 (no day names), period_number 1-12, subject_id, teacher_id (exists:users, any role accepted), starts_at, ends_at (H:i).
**Attendance report filter:** from, to (placeholders only, unvalidated), school_class_id.
**Activity filter:** module, user_id (first 200 users), from, to.
**Cash closing** POST /fees/closing: closing_date "Close day" N/N date; notes "Notes" N/N max:500.

---

### 4. Naming inconsistencies

1. File column: `staff_documents.path`, `student_documents.file_path`, `certificates.file_path`, `payslips.pdf_path`, `report_cards.pdf_path`. The two `pdf_path` columns hold HTML.
2. Upload input: `file` (staff), `document` (student), `attachments[]` (homework).
3. Free-text remark: `note`, `notes`, `remarks`, `reason`, `cancel_reason`, `resolution_notes`, `decision_note`.
4. `phone` (users, staff, school) vs `mobile` (guardians).
5. Date ranges: `starts_on/ends_on`, `holiday_date/ends_on`, `expires_at` (entered as a date), `due_on`, `issued_on`.
6. Labels vs names: From/To → starts_on/ends_on; Details → body; "Due date" vs "Due on"; "Expires on" → expires_at.
7. `accounts.reimburse.approve` and `accounts.purchase.approve` are labelled "Recommend …"; `salary.revise.approve` breaks the `salary.manage` pattern.
8. LeaveService: `approve(ApprovalRequest)` vs `approveByLeave(LeaveRequest)`.
9. School brand: "MAPMV" (app), "MAPMVS" (SMS), "SPS" (sidebar fallback logo).
10. Widget `kpi.dues`: "Fees Pending" (seeder) vs "Total Fees Pending" (API).
11. Sidebar "Staff & Payroll" gated on `staff.view`; route group also admits other permissions.
12. Report keys use module `attendance` under category `academic`; "Homework submission status" though submissions do not exist.
13. Notification keys: `admission.completed` has no template; `complaint.opened` and `homework.published` templates are never used.
14. Unused constants/states: Staff `inactive`, LeaveRequest `cancelled`, dispatch `queued`, complaint `closed`, notice `archived`.
15. Audience `students` offered though students cannot log in.
16. Permission "Enter and approve marks" bundles two duties the spec separates.

---

### 5. Test coverage gaps

**Existing in scope:** LeaveApprovalTest (3), StaffAppointmentTest (2), PayrollRunTest (1), AbsentDispatchTest (2), NoticeBoardTest (1), ComplaintFlowTest (1), FailedDispatchVisibilityTest (1), CertificateIssueTest (3), ReportsHubTest (2), PwaManifestTest (2). Mostly service-level happy paths.

- **T-1 (test hygiene):** tests write into the real `public/uploads` (`payslips/2026-6/EMP-2026-00042.html` and certificate HTML are present). They should use `usePublicPath()`; delete the leftovers before deployment.
- No tests for: parent/child isolation (acceptance 19); teacher finance isolation (4); Hindi (25); mobile (24).
- No tests for: staff attendance (any), salary structure/revision, leave rejection authority, leave HTTP routes and validation, leave balance, staff profile HTTP/authorisation, document uploads, upload type/extension, public access to files.
- No tests for: template edit persistence, alert toggle (both broken today), notice audience/expiry, internal notes, notification delivery with a database queue, SMS failure and retry.
- No tests for: any export content or format, export logging, certificate permissions for download/cancel, TC rules, payslip download authorisation, payroll rerun/empty month.
- The service-worker test only checks `/sw.js` returns 200, not that its cached URL exists.

#### Suggested fix order

1. S-1, S-2, S-11, S-4, S-20 (before any network exposure).
2. S-3, S-13, S-9 (ownership scoping), S-5, S-6.
3. F-1 (user management and teacher allocation), F-2 (queue worker or remove `ShouldQueue`).
4. B-1, B-2, B-3, S-7, S-8.
5. Parent portal, receipts, PDF/Excel, localisation, remaining reports.
