# School ERP — Master Architecture, Design & Delivery Plan

**Project:** Maharani Avantibai Poorv Madhyamik Vidyalaya — School Management ERP  
**Location:** Ramnagar, Chitrakoot, Uttar Pradesh  
**Classes:** Nursery → Class 8  
**Expected scale:** 500–1,000 students  
**Languages:** Hindi + English (UI, templates, certificates, SMS/WhatsApp)  
**Platforms:** Responsive web — Management, Principal, Accounts, Teacher, Parent (+ optional Student)  
**Currency / locale:** INR (₹), Indian number format (lakhs/crores), Asia/Kolkata timezone  
**Source requirements:** `School_ERP_Plan.pdf` / `pdf.md` + permissions matrix image + Bharati ERP–style dashboard reference  
**Stack baseline:** Laravel 13 (PHP 8.4), XAMPP-friendly local deploy  
**Non‑negotiable priorities:** **Speed first**, security, audit integrity, no silent deletes, maker‑checker finance  

---

## 0. Executive Verdict (Read This First)

This ERP is **not** a simple CRUD school website. It is a **governance‑grade school operating system** with:

1. **Role‑scoped portals** and a **permission matrix down to each action** (not only “role = teacher”).
2. A **central Approval Engine** (draft → verify → recommend → dual management approve → execute).
3. **Student‑wise fee ledgers** with Indian fee heads, instalments, late fees, sibling/staff concessions, cash/UPI/cheque, receipts that are never silently edited.
4. **Soft lifecycle** only: Edit / Correction Request / Reverse / Cancel / Archive / Restore — **no normal permanent delete**.
5. **Dynamic school OS settings**: school name, logo, SMTP, sidebar labels, menu order, dashboard widgets, alerts, notification templates.
6. **Public‑folder media** (`public/uploads/...`) — **not** Laravel `storage` for school photos/documents in v1 (simpler XAMPP hosting, faster static serves).
7. **Rich, role‑dynamic dashboards** with live date/time, KPI cards, charts, quick actions, activity feed, in‑app notifications, global modals, confirm‑delete alerts.
8. **Performance by design**: cached settings/sidebar/permissions, eager loading, indexed queries, queued mail/SMS/WhatsApp/PDF/export, Redis when available, skeleton UI + deferred widget loads.

Build in **phases**. Ship a fast, secure core (auth, RBAC, students, attendance, fees, dashboards) before library/transport/hostel “nice‑to‑haves”.

---

## 1. Goals, Constraints & Success Metrics

### 1.1 Business goals

| Goal | Measure |
|------|---------|
| Run daily school ops without paper registers | Attendance, fees, notices, certificates online |
| Protect money with maker‑checker | Zero self‑approved refunds/waivers; dual approve for high‑risk |
| Parent trust | Portal: fees, attendance, homework, results, receipts |
| Management visibility | One screen: collection, dues, approvals, attendance, alerts |
| Hindi‑first rural usability | Full bilingual UI + message templates |
| Audit / compliance readiness | Every sensitive change has before/after + actor + time + IP |

### 1.2 Hard constraints (from PDF + stakeholder images)

- Biometric attendance **out of v1** (web/mobile attendance only).
- Online payment gateway **future** (cash + UPI verification first).
- Payroll can start as **salary structure + revision approvals**; full PF/ESI/PT later.
- Permanent deletion **not available** to normal ERP users.
- Management 1 & Management 2 = **equal ultimate authority**, separate logins; dual‑approval configurable.
- Principal is highest **operational/academic** authority; **cannot** approve money alone.
- Images/files → **`public/`**, not `storage/app`.
- **Speed is the #1 non‑functional requirement.**

### 1.3 Success metrics (engineering)

| Metric | Target |
|--------|--------|
| Dashboard TTFB (cached KPIs) | < 200 ms server |
| Dashboard fully interactive | < 1.5 s on school LAN |
| Attendance submit (40 students) | < 500 ms |
| Fee receipt create | < 400 ms |
| Global search first results | < 300 ms |
| Permission check (cached) | < 1 ms |
| Failed job rate (notifications) | < 1% with retry |
| Critical acceptance tests (PDF list of 25) | 100% pass |

### 1.4 Explicitly deferred (later phases)

- Biometrics / RFID / face recognition  
- Live bus GPS  
- Full hostel / library / inventory depth  
- Digital bell hardware bridge  
- Multi‑campus SaaS tenancy  
- Native iOS/Android apps (PWA first)  
- Payment gateway webhooks (Razorpay/PhonePe/Easebuzz) — stub architecture early  

---

## 2. Personas, Roles & Portals

### 2.1 Roles (must exist as first‑class)

| # | Role code | Display | Portal |
|---|-----------|---------|--------|
| 1 | `management_1` | Management Authority 1 | Full management |
| 2 | `management_2` | Management Authority 2 | Full management |
| 3 | `principal` | Principal | Ops + academic |
| 4 | `it` | IT Administrator / Operator | Technical |
| 5 | `accountant` | Accountant / Accounts Operator | Finance execute |
| 6 | `office` | Office Administrator | Admissions/docs |
| 7 | `teacher` | Teacher | Assigned classes |
| 8 | `parent` | Parent / Guardian | Own children |
| 9 | `student` | Student (optional) | Own profile |

### 2.2 Authority summary (PDF Part 1)

- **Management 1/2:** View all, approve finance, scholarships, refunds, expenses, salary, permissions, sessions, archival. Cannot erase audit logs. Dual‑approve when configured. Cannot self‑approve where maker‑checker applies.
- **Principal:** Admissions, academics, attendance approvals, exams, homework, staff leave, notices, recommend finance — **cannot** independently approve refunds/waivers/scholarships/fee structure activation.
- **IT:** Accounts from approved requests, password reset, imports/exports, technical settings, backups/health, templates, limited permissions — **no** finance approvals.
- **Accountant:** Invoices, cash/UPI record, receipts, ledgers, verify refunds, execute approved payouts, daily closing — **no** self‑approve refund, no delete receipts.
- **Teacher:** Assigned class attendance, marks, homework, leave request — **no** school‑wide finance.
- **Parent:** Linked children only — never another family’s child.
- **Office Admin:** Enquiry, documents, certificates prep — cannot override management approvals.

### 2.3 Permissions matrix (from stakeholder image + PDF Part 4)

| Function | Mgmt 1/2 | Principal | IT | Accountant | Teacher | Parent |
|----------|----------|-----------|----|------------|---------|--------|
| All school records | Full | Operational | Technical | Financial | Assigned | Own child |
| Admissions | Full | Approve | Support | View | No | Apply |
| Student profiles | Full | Manage | Support | Limited | Assigned | Own child |
| Class management | Full | Full | Configure | No | View | No |
| Student attendance | Full | Full | Support | No | Assigned | Own child |
| Attendance corrections | Full | Approve | No | No | Request | Request |
| Examination | Full | Approve | Support | No | Enter marks | View |
| Fee configuration | Approve | Propose/View | No | Prepare | No | No |
| Fee collection | Full | View | No | Execute | No | Pay |
| Fee waiver | Approve | Recommend | No | Verify | No | Request |
| Scholarship | Approve | Recommend | No | Verify | No | Request |
| Refund | Approve | Recommend | No | Verify/Execute | No | Request |
| Reimbursement | Approve | Recommend | No | Verify/Execute | No | No |
| Expenses/purchases | Approve | Recommend | No | Record/Execute | Request | No |
| Staff appointment | Approve | Recommend | Create account | No | No | No |
| Salary changes | Approve | Recommend | No | Record | No | No |
| Staff leave | Full | Approve | No | No | Request | No |
| Parent communication | Full | Full | Support | Financial msgs | Assigned | Receive |
| Reports | Full | Operational | Technical | Financial | Assigned | Own child |
| User permissions | Full | No | Limited | No | No | No |
| Audit logs | Full | View permitted | Technical | Own permitted | Own activity | No |
| Permanent deletion | **Not in normal ERP** | No | No | No | No | No |

**Implementation rule:** Matrix cells map to **atomic permissions** (e..g. `fees.waiver.approve`, `attendance.correction.approve`). Roles get defaults; Management can override **per role** and optionally **per user**.

---

## 3. Product Vision — Modern School ERP (2025–2026)

Beyond the PDF, include contemporary Indian school OS capabilities (researched from Edniro, Schoolites, MySchoolOS, Micron, ProEMS, fee‑ops guides):

### 3.1 Must‑have modern capabilities (this project)

- Role‑based **dynamic dashboards** (widget registry + permission filter + per‑user layout)
- **Dynamic sidebar** (labels, icons, order, visibility by permission, rename from settings)
- **Global search** (`Ctrl+/`) — students, adm‑no, mobile, menu routes
- **Live clock** (date + time) in header; academic **session switcher**
- **In‑app notifications** + optional SMS / WhatsApp / Email
- **Activity monitor** (recent actions feed on dashboard)
- **Custom alerts** (low attendance, high dues, pending approvals, cheque bounce)
- **Confirm‑delete / confirm‑archive** global modal (never silent remove)
- **Global modal system** (one Alpine/Livewire/Vue modal host)
- **Import / Export** Excel+CSV+PDF with audit of who exported what
- **INR formatting** everywhere (`₹48,270`, Indian grouping)
- **Indian fee system** (heads, class plans, instalments, late fee, sibling/staff/RTE concessions)
- Attendance modes: **one‑time session**, **manual daily**, **bulk**, **correction workflow**
- Staff HR + leave + attendance; payroll path (structure → revision → slips)
- Certificates with numbered series + optional QR verify
- Holiday calendar, notices, complaints
- Bug / health monitor for IT (failed jobs, error rate, backup status)

### 3.2 Nice‑to‑have (phased)

- WhatsApp Business API bridge status (“LIVE / NOT LINKED”)
- UDISE+ export helpers  
- RTE 25% tracking  
- NEP‑aligned assessment descriptors for Nursery  
- Transport routes (without GPS first)  
- Library issue/return  
- Inventory / assets  
- Digital bell schedule UI  
- Voice call / IVR stubs  

### 3.3 UI reference (dashboard screenshot)

Match the **information density and layout language** of the Bharati ERP–style reference:

- Dark left sidebar, light content canvas  
- Top: global search, session, **live date/time**, notifications, settings, LIVE badge, user chip  
- KPI row: Students, Staff, Today Tasks, Total Collection (₹), Fees Pending (₹)  
- Fee collection breakdown: Cash / UPI / Bank / Cheque  
- Income vs expense / net today  
- Quick access icon grid  
- Student + staff attendance charts + unmarked counts  
- Right rail: activity / notifications  
- Footer status: WhatsApp bridge, etc.

**Design note:** Keep the **density and utility**, but apply a **distinct brand look** for this school (avoid generic purple‑AI defaults). Prefer deep school‑green / indigo‑navy / warm paper canvas with clear semantic colors (green present, red pending/dues, blue info, amber collection).

---

## 4. Technology Architecture

### 4.1 Recommended stack

| Layer | Choice | Why |
|-------|--------|-----|
| Backend | Laravel 13 / PHP 8.4 | Already in repo; Boost‑ready |
| Auth | Laravel session auth (+ optional 2FA later) | Simple, secure for school LAN/cloud |
| Authorization | Spatie Permission **or** custom `roles` + `permissions` + `role_permission` + `user_permission` | Per‑role + per‑user grants |
| Frontend | Blade + Vite + Alpine.js + Tailwind CSS **or** Livewire 3 | Fast UX without SPA complexity; great for forms/modals |
| Charts | Chart.js or ApexCharts (lazy‑loaded) | Dashboard widgets |
| Tables | Server‑side DataTables / Livewire tables | Large student lists |
| Queue | Database queue first → Redis | Notifications, PDF, imports |
| Cache | File/database → Redis | Settings, sidebar, permissions, KPIs |
| DB | MySQL 8 (XAMPP) | Familiar ops |
| PDF | DomPDF / Snappy (wkhtml) | Receipts, report cards |
| Excel | Maatwebsite Excel / OpenSpout | Import/export speed |
| Search | MySQL FULLTEXT + cached menu index | Global search without Elastic at this scale |
| Realtime (optional) | Laravel Echo + Reverb/Pusher later | Live notifications; polling OK in v1 |

### 4.2 Architectural principles (20‑year‑dev rules)

1. **Thin controllers, fat domain services** — `FeeLedgerService`, `ApprovalEngine`, `AttendanceService`.
2. **Policies + Gates everywhere** — UI hide ≠ security; server enforces.
3. **Scope by assignment** — teachers: class_ids; parents: student_ids; never trust client IDs alone.
4. **Append‑only money** — payments, receipts, refunds use reverse/adjust; never UPDATE amount quietly.
5. **Settings as DB + cache** — zero redeploy for school name/SMTP/sidebar labels.
6. **Widgetized dashboards** — each widget is an independent, permission‑gated endpoint.
7. **Queue anything > 100 ms** that is not needed for the HTTP response.
8. **Indexes first** — every list filter gets a composite index plan.
9. **Soft delete / archive** — `deleted_at` / `archived_at` / `status`; forceDelete locked.
10. **Observability** — activity log + failed_jobs + bug_reports + health checks.

### 4.3 Media strategy (CRITICAL)

**Store images and documents under `public/uploads/`, NOT `storage/`.**

```
public/
  uploads/
    school/
      logo/
      letterhead/
    students/
      {admission_no}/
        photo/
        documents/
    staff/
      {employee_code}/
        photo/
        documents/
    fees/
      receipts/          # optional PDF copies
    exams/
      report_cards/
    communication/
      attachments/
    imports/
      temp/              # short‑lived, cleaned by cron
```

Rules:

- Generate public URLs like `/uploads/students/ADM2025-001/photo/xyz.jpg`.
- Protect sensitive docs with **controller‑mediated download** + permission check even if file sits under `public/uploads/private/...` **or** use signed temporary routes; prefer `public/uploads/private` + PHP gate for TC/Aadhaar scans.
- Sanitize filenames; store original + hashed name; virus‑scan optional later.
- Resize student photos on upload (Intervention Image) for list thumbnails.
- `.htaccess` / nginx: deny PHP execution inside `uploads/`.
- Nightly prune `imports/temp`.

### 4.4 Simple folder structure (application)

Keep Laravel defaults; organize domain code clearly:

```
app/
  Actions/                 # single-purpose write actions
  DTOs/
  Enums/                   # AttendanceStatus, ApprovalStatus, FeeMode...
  Http/
    Controllers/
      Admin/
      Portal/Teacher/
      Portal/Parent/
      Api/                 # dashboard widgets, search, notifications
    Middleware/
      EnsurePermission.php
      SetAcademicSession.php
      ForceHttps.php
    Requests/
  Models/
  Policies/
  Services/
    Approval/
    Attendance/
    Fees/
    Payroll/
    Communication/
    Reports/
    Settings/
    Dashboard/
    Audit/
    ImportExport/
  Support/
    Money.php              # INR format
    IndianNumber.php
  Observers/
  Jobs/
  Notifications/
  Events/
  Listeners/
database/
  migrations/
  seeders/
    RolesAndPermissionsSeeder.php
    DemoSchoolSeeder.php
resources/
  views/
    layouts/
      app.blade.php
      portal.blade.php
    components/
      modal/
      alert/
      kpi-card/
      sidebar/
    dashboards/
    modules/
  js/
  css/
public/
  uploads/                 # ALL school media (see above)
  build/                   # Vite
config/
  school.php               # defaults; DB overrides
routes/
  web.php
  channels.php
tests/
  Feature/
  Unit/
docs/                      # optional later; this master plan stays at root
School_ERP_Master_Plan.md  # THIS FILE
pdf.md                     # extracted PDF requirements
```

### 4.5 Request flow (speed path)

```
Browser
  → CDN/static assets (Vite hashed)
  → Laravel route + auth middleware
  → SetAcademicSession (from session/cookie)
  → EnsurePermission (cached permission set)
  → Controller → Service (DB with indexes + eager load)
  → Cache::remember for settings/KPIs
  → JSON/HTML partial (widget) OR full Blade
  → Queue: NotifyParents / GeneratePdf / AuditWrite (heavy)
```

---

## 5. Dynamic System Data (School OS Settings)

Everything branded/configurable must be DB‑driven and cached.

### 5.1 Settings groups

| Group | Examples |
|-------|----------|
| **Identity** | School name (EN/HI), short name, address, UDISE code, phone, email, logo, favicon, letterhead |
| **Locale** | Default language, timezone `Asia/Kolkata`, date format `d-m-Y`, currency `INR`, number format Indian |
| **Academic** | Current session id, attendance edit window (hours), late mark cutoff time |
| **SMTP / Mail** | Host, port, encryption, username, password, from name/address, test button |
| **SMS** | Provider, API keys, sender ID, enable flag |
| **WhatsApp** | Bridge enabled, API credentials, template map, LIVE/NOT LINKED status |
| **Fee** | Receipt prefix, late fee rule, grace days, cash closing time, partial payment policy |
| **Sidebar** | Per‑item label EN/HI, icon, sort order, visible, permission key, parent menu |
| **Dashboard** | Widget catalog enable/disable per role; default layouts |
| **Alerts** | Thresholds (attendance %, dues age days, unmarked attendance after 10:30) |
| **Security** | Login throttle, password policy, session lifetime, dual‑approval amount threshold |
| **Notifications** | Event → channels matrix; Hindi/English templates |
| **Certificates** | Number series prefixes (TC, Bonafide, etc.) |
| **Integrations** | Payment gateway stubs |

### 5.2 Settings implementation

- Table `settings` (`group`, `key`, `value` JSON, `is_sensitive`).
- Service `Settings::get('smtp.host')` with `Cache::rememberForever` + tag/version invalidation on save.
- Sensitive values encrypted at rest (`Crypt`).
- UI: `/settings` tabs; only Management (full) / IT (technical subset).
- **Sidebar rename**: edit `sidebar_items.label_en` / `label_hi` without code deploy.
- **Dashboard contents**: toggle widgets; drag‑order saved in `user_dashboard_layouts` or `role_dashboard_layouts`.

### 5.3 Dynamic sidebar

Tables:

- `sidebar_items` — key, parent_id, route_name, icon, label_en, label_hi, sort, is_active  
- Visibility = `is_active` AND user has `permission` AND optional feature flag  

Render once per request from cache key `sidebar:{role_id}:{locale}:{version}`.

Modules from reference UI (map to permissions):

Dashboard, Students, Attendance, Fee Management, Exam Result System, Class & Subject, Staff & Payroll, Accounts, Library*, Transport*, Hostel*, Inventory*, Communication, WhatsApp*, SMS Portal*, Voice Calls*, Digital Bell*, Holiday Calendar, Certificates, Reports, Settings, Approvals, Activity Monitor, Bug Monitor  

`*` = phase‑gated feature flags.

### 5.4 Dynamic dashboards

**Widget registry** (code + DB enable flags):

| Widget key | Roles (default) | Data |
|------------|-----------------|------|
| `kpi.students` | Mgmt, Principal, Office, IT | Active students |
| `kpi.staff` | Mgmt, Principal, IT | Staff counts |
| `kpi.tasks` | All staff | Pending approvals/tasks for me |
| `kpi.collection_today` | Mgmt, Principal(view), Accountant | ₹ today |
| `kpi.dues` | Mgmt, Principal(view), Accountant | ₹ outstanding |
| `fees.collection_modes` | Finance roles | Cash/UPI/Bank/Cheque |
| `accounts.income_expense` | Finance roles | Net today |
| `quick_actions` | Role‑specific | Inquiry, New Student, Collect Fee… |
| `attendance.students_today` | Academic roles | Present/Absent/Late/Unmarked + chart |
| `attendance.staff_today` | Principal, Mgmt, HR | Same for staff |
| `approvals.pending` | Mgmt, Principal, Accountant | Queue counts |
| `activity.feed` | Staff (scoped) | Recent actions |
| `notifications.preview` | All | Latest unread |
| `exams.progress` | Principal, Teachers | Marks entry progress |
| `system.health` | IT, Mgmt | Queue, backup, WhatsApp bridge |

Each widget:

- Own route `GET /api/widgets/{key}`  
- Own cache TTL (30–120 s for KPIs; 10 s for LIVE attendance optional)  
- Skeleton loader in UI  
- Permission denied → empty/hidden, not 500  

---

## 6. Design System — Modern UI/UX

### 6.1 Principles

- **Speed feel:** skeletons, optimistic toasts, deferred charts, pagination, virtualized long lists if needed.
- **One job per screen:** list → filter → action; detail → tabs (Profile / Fees / Attendance / Exams / Docs).
- **Dense but calm:** dashboard cards with clear hierarchy; avoid clutter badges on hero areas.
- **Bilingual:** every label via `__()` / JSON lang files `en.json` / `hi.json`.
- **Mobile‑first teacher attendance:** large tap targets, sticky submit bar.
- **Keyboard:** `Ctrl+/` search, `Esc` close modal.
- **Accessibility:** contrast, focus rings, aria on modals.

### 6.2 Visual tokens (suggested)

```css
:root {
  --brand: #0B3D2E;          /* deep school green */
  --brand-2: #1E4D7B;        /* navy accent */
  --accent: #C45C26;         /* warm terracotta ONLY for CTAs — use sparingly */
  --bg: #F3F6F4;             /* cool mist, not cream cliché */
  --surface: #FFFFFF;
  --sidebar: #0F1B24;
  --success: #1B7F4E;
  --danger: #C62828;
  --warning: #D97706;
  --info: #2563EB;
  --rupee: #B45309;
  --radius: 12px;
  --font-display: "Fraunces" or "Source Serif 4"; /* expressive */
  --font-body: "IBM Plex Sans" or "Manrope";
}
```

### 6.3 Global UX components (build once)

| Component | Behavior |
|-----------|----------|
| **AppShell** | Sidebar + header + content + footer status |
| **GlobalSearch** | Command palette |
| **LiveDateTime** | Client clock synced to server on load |
| **SessionSwitcher** | Changes academic context; clears unsafe caches |
| **NotificationBell** | Unread badge, dropdown, mark read |
| **GlobalModalHost** | Confirm, form, preview PDF |
| **ConfirmDeleteAlert** | “Archive / deactivate?” copy — never “permanent delete” for normal users |
| **CustomAlertBanner** | Role‑targeted system alerts |
| **Toast** | Success/error/info |
| **EmptyState** | Helpful next action |
| **PermissionGate** | Blade `@can` / Alpine hide |
| **INR** | Blade component `<x-money :amount="$v" />` → `₹1,23,456.00` |
| **ActivityTicker** | Dashboard right rail |
| **BugReportWidget** | IT + optional floating report |

### 6.4 Confirm‑delete / customer delete alert

For every destructive‑feeling action:

1. Open **Global Confirm Modal**.
2. Title: action name (Archive Student / Cancel Receipt / Reject Waiver).
3. Body: consequences + entity name + admission no.
4. Require typing reason for sensitive actions.
5. Primary button danger style; secondary Cancel.
6. On confirm → soft archive / reverse workflow — **not** `forceDelete`.
7. Toast + activity log entry.

Optional: “Customer delete alert” settings — custom message templates Management can edit (e.g. warn before withdrawing a student with dues).

---

## 7. Domain Modules (Detailed Spec)

### MODULE 01 — Management / Role Dashboards

**Purpose:** Role‑specific OS home.

**Management sees:** full KPIs, pending financial approvals, scholarships, refunds, reimbursements, expenses, attendance, exam health, alerts.  
**Principal:** academic/ops + permitted financial **view**.  
**Accountant:** collection, dues, expenses, reconciliation tasks.  
**Teacher:** assigned classes, unmarked attendance, homework due, marks pending.  
**IT:** health, failed jobs, pending account creations, backup.  
**Parent:** children switcher, attendance, dues, notices, homework.

**Workflow:** Login → role verify → load layout + widgets → open module.

---

### MODULE 02 — Admission & Enquiry

**Functions:** enquiry, applicant register, docs upload, verify, parents, session/class/section, decision, permanent admission no., profile, admission fee invoice, waiting list, reject history, convert enquiry→admission.

**Workflow:**  
Enquiry → Application → Office check → Docs verify → Principal approve/reject → Adm no. → Profile → Fee account → Parent notify → Complete.  
Management override for exceptions.

**Rules:** Unique permanent admission numbers; never reuse; duplicate detection (name+DOB+parent mobile); no hard delete; rejected kept in history.

**Reports:** Enquiry funnel, admission register, rejection reasons, class‑wise intake.

**Import/Export:** Enquiry CSV import; admission register Excel export.

---

### MODULE 03 — Student Information

**Fields:** adm no, name, DOB, gender, class, section, session, admission date, parents, mobiles, address, emergency, previous school, documents, photo, academic/attendance/fee/exam/scholarship history, transfer/withdrawal.

**Functions:** CRUD permitted fields, promote, inactive, withdrawal, ID card, full history.

**Correction workflows:**

- Routine edit → save → audit before/after.  
- Sensitive (adm no, DOB, identity) → correction request → Principal → Management if configured → apply → audit.

**Reports:** Student register, strength, withdrawals, profile completeness %.

---

### MODULE 04 — Academic Session, Class, Section

**Functions:** create session, dates, Nursery–8, sections, class teachers, subjects, allocate/transfer, promote, detention, close/reopen session.

**Rules:** Old sessions remain readable; promotion creates **new enrollment** row; never overwrite history; closed sessions not silently edited.

---

### MODULE 05 — Student Attendance (high priority)

**Modes to implement:**

| Mode | Description |
|------|-------------|
| **Manual daily** | Teacher marks Present/Absent/Late/Leave per day |
| **One‑time / first entry lock** | After submit + window expiry, only correction workflow |
| **Bulk mark** | Mark all Present then tweak absentees (speed) |
| **Mobile web** | Same UI responsive |
| **Period attendance** (optional later) | Per period |

**Statuses:** Present, Absent, Late, Approved Leave.  
**Features:** class‑wise, monthly register, %, parent notify on absent, unmarked dashboard alert.

**Correction:** Teacher request + reason → Principal approve/reject → before/after stored.

**Rules:** Edit only in configured window; no delete history; prevent duplicate submissions (unique `student_id+date` or `+period`).

**Reports:** Daily/monthly/class/student; correction history; low‑attendance alert list.

---

### MODULE 06 — Staff Attendance & Leave

**Functions:** staff daily attendance, leave apply/balance/approve/reject/history, monthly report.

**Rules:** Principal’s leave → Management approval.  
Integrate later with payroll deductions.

---

### MODULE 07 — Fee Management (Indian system)

#### Fee layers (best practice)

1. **Fee heads** — Tuition, Admission, Annual, Exam, Development, Transport (optional), Other.  
2. **Fee plans** — Class/session wise combination of heads + amounts.  
3. **Instalments** — Monthly / quarterly / term (Apr/Aug/Dec etc.) with due dates.  
4. **Student adjustments** — sibling, staff‑ward, scholarship, waiver, RTE — **never edit published plan silently**.

#### Collection

- Modes: Cash, UPI (reference + verify), Bank, Cheque (pending clearance), Gateway (future webhook).  
- Partial + advance payments.  
- Unique transaction ID + unique receipt no (`RCP/2025-26/00001`).  
- Student ledger: original, concessions, paid, outstanding, late fee.  
- Daily cash closing + reconciliation.

**Workflows:** Fee draft → Management approve → publish → generate invoices → notify.  
Cash: validate outstanding → confirm → receipt → ledger → notify.  
UPI: enter/verify reference → confirm → receipt.

**Rules:** No silent receipt edit/delete; reverse/adjust only; session‑wise + student‑wise; cheque bounce reverses cleanly.

**INR:** All UI/PDF use `₹` and Indian grouping; amounts in words on receipts (optional).

**Reports:** Daily/monthly collection by mode, dues, class‑wise, student ledger, defaulters, cash closing, reconciliation.

---

### MODULE 08 — Waiver, Concession, Scholarship

Types: full/partial waiver, temporary concession, merit/need/management scholarship, sibling, special; renewal/cancel/expiry; history.

**Workflow:** Create → Accounts verify impact → Principal recommend (skip if Principal initiator) → Management approve/reject/return → ledger update (original + waived separate) → notify → audit.

**Rules:** Inactive until approved; effective period required; renewal needs new approval.

---

### MODULE 09 — Refunds

Types: admission cancel, duplicate payment, excess, withdrawal, other.  
**Approve ≠ execute.** After approve → Pending Execution → Accountant executes → reference → refund receipt → ledger → notify.

**Rules:** Cap at refundable balance; duplicate detect; preserve original payment; no silent edit; segregation of duties.

---

### MODULE 10 — Reimbursements

Staff/teacher travel/purchase/event/emergency; bills; verify; approve; pay; voucher.

**Rules:** Principal’s own → Management; no self‑approve; evidence required; duplicate bill detect.

---

### MODULE 11 — Expenses & Purchases

Purchase request → Principal need‑check → quotations → Management approve → PO → goods received → payment → expense report. Emergency path with exception flags.

---

### MODULE 12 — Examinations & Report Cards

Create exam, subjects, assessment types, max marks; draft/submit marks; Principal verify/approve; publish; parent view; versioned corrections for published results.

Nursery: grades + descriptive observations (NEP‑friendly).

---

### MODULE 13 — Homework & Timetable

Homework CRUD + attachments + due + publish + notify.  
Timetable with conflict detection (teacher/period); Principal publishes.

---

### MODULE 14 — Staff, HR & Payroll

**HR:** profile, qualifications, docs, designation, department, joining, status, allocation, leave, attendance, resignation, exit clearance.

**Onboarding:** Office create → Principal verify → Management approve appointment → IT create login → roles → activate.

**Payroll path (phased):**

1. Salary structure (basic, allowances, deductions placeholders)  
2. Salary revision approval workflow  
3. Monthly payroll run (attendance‑linked later)  
4. Payslips PDF  
5. PF/ESI/PT/TDS (later compliance pack)  
6. Bank advice export  

---

### MODULE 15 — Parent Portal

Login, multi‑child, profile, attendance, invoices, pay (when enabled), receipts, concession status, report cards, homework, timetable, notices, leave, complaint, profile update **request**, communication history. Strict child scoping.

---

### MODULE 16 — Teacher Portal

Dashboard, assigned classes, students, attendance, timetable, homework, marks, limited reports, leave, notices, class communication.

---

### MODULE 17 — Office Administration

Enquiry register, admissions support, documents, certificates (TC, bonafide, ID), notices, complaints, correspondence — prepare only, no override of approvals.

---

### MODULE 18 — Communication & Notifications

**Channels:** In‑app (always), WhatsApp, SMS, Email.  
**Events:** admission, invoice, receipt, payment fail, absent, homework, exam schedule, results, waiver/scholarship/refund decisions, leave, notices.

**Rules:** Store delivery status; show failures to operators; no sensitive data in insecure previews; ERP is source of truth; HI/EN templates.

**In‑app model:** `notifications` table + bell + toast; mark read; filter by category.

---

### MODULE 19 — Documents & Certificates

Upload/organise by student+session; generate receipts, report cards, TC, bonafide, admission letter; certificate numbers; issue log; optional QR verification.

---

### MODULE 20 — Reports & Analytics (every module)

Cross‑cutting **Reports Hub** + **per‑module Reports tab**.

Analytics ideas:

- Admission funnel conversion  
- Attendance heatmaps  
- Collection vs target  
- Dues aging buckets (0–30, 31–60, 61–90, 90+)  
- Exam subject averages  
- Staff leave patterns  
- Approval SLA (time to approve)  

Exports: PDF/Excel permission‑gated + audit `export_logs`.

---

### MODULE 21 — Users, Roles & Permissions

Create user, assign role, **assign individual permissions**, activate/deactivate, reset password, lock, login history, revoke sessions, approval delegation.

**UI:** Matrix editor — checkboxes for each permission per role; copy role; compare roles.  
Management permissions immutable by Principal/IT.

---

### MODULE 22 — Audit, Activity Monitor, Security

Every important action stores: event id, user, role, action, module, record id, old/new, reason, datetime, approval ref, IP/device.

Protected: students, staff, attendance, results, invoices, payments, receipts, refunds, reimbursements, scholarships, waivers, approvals, audit logs themselves.

**Activity Monitor UI:** filter by module/user/date; dashboard feed subset.

**Bug Monitor (IT):**

- Laravel log tail (safe viewer)  
- Failed jobs retry  
- Health: DB, cache, queue lag, disk, backup last run  
- User‑submitted bug reports with screenshot upload to `public/uploads/bugs/`  

---

## 8. Central Approval Engine

### 8.1 Statuses

Draft → Submitted → Under Verification → Pending Principal Recommendation → Pending Management Approval → Pending Second Management Approval → Returned for Correction → Approved → Rejected → Pending Execution → Executed → Cancelled → Archived

### 8.2 Engine API (conceptual)

`create`, `submit`, `verify`, `recommend`, `approve`, `reject`, `return`, `resubmit`, `requestSecondApproval`, `execute`, `cancel`, `history`, `notify`, `applyLimits`, `preventSelfApproval`

### 8.3 Rules

- Approval and execution are **separate**.  
- Configurable dual approval for high‑risk / above amount threshold.  
- Same user cannot approve twice; initiator cannot approve own request when maker‑checker on.  
- Full history immutable.

### 8.4 Request types

FeeStructurePublish, FeeWaiver, Scholarship, Refund, Reimbursement, Purchase, SalaryRevision, StaffAppointment, AttendanceCorrection, ResultCorrection, SensitiveProfileCorrection, SessionCloseReopen, ArchiveRestore, Expense…

---

## 9. Record Lifecycle Policy

| Action | Use |
|--------|-----|
| Edit | Routine, pre‑final |
| Correction Request | Sensitive/finalised |
| Reverse | Bad payment/ledger entry |
| Cancel | Stop pending request |
| Archive | Hide from daily UI, keep history |
| Restore | Bring back with auth |
| Permanent delete | **Not in normal ERP** |

---

## 10. Notifications, Alerts, Modals

### 10.1 Custom alerts engine

Table `alert_rules`: event/threshold, severity, roles to notify, channels, active.  
Examples:

- Unmarked attendance after 10:30  
- Student attendance < 75%  
- Dues > ₹X or age > 30 days  
- Cheque pending > 7 days  
- Approval waiting > 48 hours  
- WhatsApp bridge disconnected  
- Disk / backup failure  

### 10.2 Global modals

Single host supports: confirm, form, multi‑step wizard, PDF preview, image lightbox, permission denied explanation.

### 10.3 In‑app notification categories

Academic, Attendance, Fees, Approvals, HR, System, Communication.

---

## 11. Import / Export Strategy

| Area | Import | Export |
|------|--------|--------|
| Students | Excel template | Excel/PDF register |
| Enquiry | CSV | Excel |
| Attendance | Optional bulk | Monthly register PDF/Excel |
| Fee dues | Opening balances (once) | Defaulters, ledgers |
| Marks | Grid Excel | Results Excel |
| Staff | Excel | Directory |
| Chart of fee heads | Excel | Excel |

All imports: validate → dry‑run preview → commit → error report download.  
All exports: permission + `export_logs` audit.

---

## 12. Performance Plan (Speed First)

### 12.1 Database

- Indexes: `(session_id, class_id, section_id)`, `(student_id, fee_month)`, `(attendance_date, class_id)`, `(status, created_at)` on approvals, unique attendance keys.
- Avoid `SELECT *`; API resources / explicit columns.
- `with()` / `withCount()`; `Model::preventLazyLoading()` in local.
- Partition/archive old audit rows yearly (retain, don’t delete).

### 12.2 Cache

| Key | TTL | Invalidate |
|-----|-----|------------|
| settings.* | forever + version | on save |
| sidebar.{role} | forever + version | on menu/permission change |
| permissions.{user} | 1h | on role/permission change |
| dashboard.kpi.{role}.{session} | 60–120s | on fee/attendance write (event) |
| school.identity | forever | on branding save |

### 12.3 Queue

Offload: mail, SMS, WhatsApp, PDF generation, Excel export, heavy imports, audit fan‑out, image resize.

### 12.4 Frontend

- Code‑split charts  
- Widget lazy load (IntersectionObserver / Alpine)  
- Persist table filters in query string  
- Debounce search  
- HTTP caching for static `/uploads` images  
- `npm run build` assets hashed  

### 12.5 Server (XAMPP → production)

- OPcache enabled  
- MySQL query cache not relied on; proper indexes instead  
- Redis when moving beyond single PC  
- Consider Octane only after query hygiene  

### 12.6 Permission check performance

Load user permission set once per request into memory/cache; O(1) `can('fees.collect')`.

---

## 13. Security Plan

1. CSRF on all state‑changing routes.  
2. Password hashing (bcrypt/argon2); login throttle.  
3. Session regenerate on login; revoke sessions.  
4. Policies for every model; IDOR tests for parent/teacher scopes.  
5. Mass assignment guarded; FormRequests everywhere.  
6. Encrypt SMTP passwords & API keys.  
7. Rate limit login, search, SMS send.  
8. Upload allowlist (jpg/png/pdf); no executable; store outside executable context rules.  
9. Audit log append‑only DB user permission (app role cannot UPDATE audit table — optional DB trigger).  
10. No permanent delete UI; `forceDelete` blocked in models for normal roles.  
11. HTTPS in production; secure cookies.  
12. 2FA optional for Management/Accountant later.  
13. Content Security Policy basic.  
14. Regular dependency updates (`composer audit`).  
15. Backup encrypted off‑machine; restore drill quarterly.

---

## 14. Bug Monitor & Quality

### 14.1 Bug monitor module

- Automatic: failed jobs, exception rate (Flare/Sentry optional), health checks.  
- Manual: “Report a bug” with steps + screenshot.  
- IT dashboard: open/closed bugs, severity, assignee.

### 14.2 Testing strategy

- Feature tests for all **25 PDF acceptance scenarios**.  
- Policy unit tests for each role × sensitive action.  
- Fee ledger math tests (partial pay, waiver, refund).  
- Attendance uniqueness & correction tests.  
- Browser smoke (Laravel Dusk optional) for dashboards.  
- Pint + PHPUnit in CI if Git used.

### 14.3 Definition of Done (per feature)

- Permission gated  
- Audit written  
- Mobile usable  
- HI/EN strings  
- Report or export where relevant  
- Confirm modal for destructive actions  
- No N+1  
- Feature test  

---

## 15. Data Model Overview (Core Tables)

> Illustrative — migrations will refine FKs/indexes.

**Identity & access:** `users`, `roles`, `permissions`, `role_permission`, `user_permission`, `login_histories`, `sessions`  
**Settings:** `settings`, `sidebar_items`, `dashboard_widgets`, `role_dashboard_layouts`, `user_dashboard_layouts`, `alert_rules`, `notification_templates`  
**Academic:** `academic_sessions`, `classes`, `sections`, `subjects`, `class_subjects`, `enrollments`, `timetable_slots`, `holidays`  
**People:** `students`, `guardians`, `student_guardian`, `staff`, `teacher_allocations`  
**Attendance:** `student_attendances`, `staff_attendances`, `attendance_corrections`, `leave_requests`  
**Fees:** `fee_heads`, `fee_plans`, `fee_plan_items`, `fee_instalments`, `student_fee_accounts`, `fee_invoices`, `fee_invoice_items`, `fee_payments`, `fee_receipts`, `fee_adjustments`, `daily_cash_closings`  
**Approvals:** `approval_requests`, `approval_actions`, `approval_attachments`  
**Exams:** `examinations`, `exam_subjects`, `marks_entries`, `report_cards`  
**Homework:** `homeworks`, `homework_attachments`  
**Finance other:** `refunds`, `reimbursements`, `expenses`, `purchase_requests`, `vendors`  
**Payroll:** `salary_structures`, `salary_revisions`, `payroll_runs`, `payslips`  
**Comms:** `notifications`, `message_dispatches`, `notices`, `complaints`  
**Docs:** `documents`, `certificates`  
**Audit:** `audit_logs`, `export_logs`, `activity_events`  
**Ops:** `bug_reports`, `health_checks`, `failed_jobs` (framework)  

---

## 16. Phased Delivery Plan

### Phase 0 — Foundation (Week 1–2)

**Goal:** Secure, fast skeleton.

- Laravel auth, roles/permissions seed, middleware  
- Settings service + cache  
- AppShell: dynamic sidebar, header, live clock, session switcher, global search stub, notification bell stub, global modal, toasts  
- Public uploads pipeline + image rules  
- Audit logger + activity feed model  
- INR helpers, HI/EN lang files  
- Dashboard widget framework (empty KPIs)  
- Bug/health monitor stubs  
- CI/test harness; Acceptance test placeholders  

**Exit:** Login as each role → different sidebar; settings change school name/logo live.

---

### Phase 1 — Students, Academic Structure, Office (Week 3–5)

- Sessions, classes, sections, subjects  
- Enquiry + admission workflow + adm number engine  
- Student profiles + documents in `public/uploads/students`  
- Guardians / parent account link  
- Office certificate request stubs  
- Student reports + Excel export  
- Duplicate detection  

**Exit:** Admit student Nursery–8; parent user linked; profile photo via public uploads.

---

### Phase 2 — Attendance (Week 6–7)

- Manual daily + bulk present + one‑time lock window  
- Teacher assigned‑class scope  
- Parent absent notifications (in‑app + queue mail)  
- Correction approval workflow  
- Dashboard attendance widgets + unmarked alert  
- Attendance reports  

**Exit:** Teacher cannot mark other class; correction needs Principal; PDF acceptance #2–4.

---

### Phase 3 — Fees Core + Indian Ledger (Week 8–11)

- Heads, plans, instalments, late fee rules  
- Publish fee structure via Approval Engine  
- Invoices, cash/UPI/cheque, receipts, partials  
- Student ledger UI  
- Daily collection widget + mode breakdown  
- Dues KPI  
- Waiver/scholarship module (Approval Engine)  
- Fee reports + defaulters export  
- Confirm modals on reverse/cancel  

**Exit:** Acceptance tests #5–13, #22–23; ₹ formatting everywhere.

---

### Phase 4 — Refunds, Reimbursements, Expenses (Week 12–13)

- Full approve→execute separation  
- Dual management approval config  
- Purchase requests  
- Accounts dashboard widgets  

**Exit:** Tests #9–14; no self‑approval.

---

### Phase 5 — Exams, Homework, Timetable (Week 14–16)

- Exam setup, marks grid, approve/publish  
- Nursery descriptive grades  
- Report card PDF to public uploads  
- Homework + timetable + conflicts  
- Parent/teacher portal academic views  

**Exit:** Published results not silently editable; test #21.

---

### Phase 6 — Staff HR, Leave, Payroll v1 (Week 17–19)

- Staff profiles, onboarding approval  
- Staff attendance + leave  
- Salary structure + revision approvals  
- Simple payroll run + payslip PDF  
- Staff reports  

**Exit:** Appointment needs Management; Principal leave → Management.

---

### Phase 7 — Communication Suite (Week 20–21)

- Notification templates HI/EN  
- SMS/Email providers  
- WhatsApp bridge status UI  
- Custom alert rules  
- Notice board + complaints  

**Exit:** Absent → in‑app + optional SMS; failed dispatch visible to IT.

---

### Phase 8 — Reports Hub, Analytics, Imports (Week 22–23)

- Cross‑module reports library (30+ first)  
- Analytics charts (collection trend, attendance %, dues aging)  
- Import center with dry‑run  
- Export audit  

---

### Phase 9 — Certificates, Polish, PWA (Week 24–25)

- TC, bonafide, ID cards, QR optional  
- Holiday calendar  
- PWA install for teachers  
- Performance pass (indexes, cache, lighthouse)  
- Security pass (IDOR, throttle, upload)  
- Full acceptance suite green  
- Hindi UX review with school staff  

---

### Phase 10 — Extended Campus Modules (Post‑MVP)

Library, Transport (routes), Hostel, Inventory, Digital Bell, Voice stubs, Gateway payments, Biometrics integration points, UDISE helpers, multi‑branch.

---

## 17. Sprint‑Ready Work Breakdown (Phase 0–1 sample)

1. Migrations: users/roles/permissions/settings/sidebar/audit  
2. Seeders: 9 roles + full permission catalogue + matrix defaults  
3. `EnsurePermission` middleware + Blade `@can`  
4. Layout: sidebar from DB, LIVE clock, session dropdown  
5. Settings UI: Identity, SMTP test mail  
6. Upload service → `public/uploads/...`  
7. Widget API + 5 KPI cards  
8. Global Modal + Confirm Archive  
9. Activity logger observer base  
10. Student + Session + Class CRUD  
11. Admission number generator service  
12. Feature tests for parent scope isolation  

---

## 18. Permission Catalogue (Atomic Keys — Sample)

```
dashboard.view
students.view | students.create | students.update | students.archive
admissions.view | admissions.create | admissions.approve
attendance.mark | attendance.view | attendance.correct.request | attendance.correct.approve
fees.structure.prepare | fees.structure.approve | fees.collect | fees.ledger.view
fees.waiver.request | fees.waiver.verify | fees.waiver.recommend | fees.waiver.approve
fees.refund.request | fees.refund.verify | fees.refund.approve | fees.refund.execute
exams.marks.enter | exams.results.approve | exams.results.publish
staff.view | staff.appoint.approve | salary.revise.approve | payroll.run
users.manage | permissions.manage
settings.identity | settings.smtp | settings.sidebar | settings.dashboard
reports.academic | reports.financial | reports.export
audit.view | activity.view
notifications.manage
approvals.act
bugs.view | health.view
```

Map every matrix cell → one or more of these keys. UI matrix editor toggles them per role.

---

## 19. Acceptance Tests (Must Pass — from PDF)

1. Principal admits student but cannot approve fee waiver alone.  
2. Principal manages attendance but cannot delete attendance history.  
3. Teacher marks attendance only for assigned classes.  
4. Teacher cannot view financial reports.  
5. Accountant records payment but cannot approve own refund.  
6. Principal recommends scholarship but cannot approve.  
7. Management 1 can approve routine waiver.  
8. Management 2 can approve routine waiver.  
9. Dual‑approval request needs both before execute.  
10. Approved refund cannot execute twice.  
11. Rejected waiver does not change fee balance.  
12. Approved waiver shows original + waived separately.  
13. Refund preserves original payment history.  
14. Reimbursement cannot be approved by claimant.  
15. IT cannot bypass approvals.  
16. Principal cannot change management permissions.  
17. No normal user permanent‑deletes student/financial records.  
18. Sensitive corrections store previous and new values.  
19. Parents access only linked children.  
20. Previous academic sessions remain accessible.  
21. Published results not silently altered.  
22. Daily cash collection reconciles with receipts.  
23. Every financial approval has user, timestamp, decision.  
24. Critical workflows work mobile + desktop.  
25. Hindi and English interfaces display correctly.

**Extra engineering tests:**

26. Sidebar respects permission + rename from settings.  
27. Dashboard widgets hide without permission.  
28. Uploads land under `public/uploads` and are reachable/gated as designed.  
29. KPI endpoint uses cache; fee payment busts cache.  
30. Confirm modal required before archive.  

---

## 20. Risks & Mitigations

| Risk | Mitigation |
|------|------------|
| Scope explosion (54‑module syndrome) | Phased MVP; feature flags |
| Slow dashboards | Widget async + cache + indexes |
| Fee trust issues | Append‑only ledger + dual approve |
| Parent data leak | Forced guardian scope tests |
| XAMPP production limits | Document VPS migration; Redis optional |
| WhatsApp API instability | In‑app source of truth; retry queue |
| Staff resistance / Hindi gaps | Early bilingual QA with school |
| Audit table bloat | Partition/archive strategy |
| Permission complexity | Seeded matrix + UI copy‑role |

---

## 21. Hosting & Ops

**Local:** XAMPP Apache + MySQL + `php artisan queue:work`.  
**Production target:** Linux VPS, Nginx, PHP‑FPM, MySQL 8, Redis, Supervisor for queue, daily DB + `public/uploads` backup.  
**Monitoring:** health route, failed_jobs, disk, optional Uptime Kuma.  
**Backup:** DB dump + uploads tarball; test restore.

---

## 22. Documentation Deliverables

| Doc | Purpose |
|-----|---------|
| **This file** | Master plan for build |
| `pdf.md` | Legal/functional source |
| User manuals (later) | Role‑wise short guides HI/EN |
| API widget list | For frontend |
| Permission matrix spreadsheet | School sign‑off |

---

## 23. Implementation Order Reminder (Speed + Value)

```
Foundation → Students/Admissions → Attendance → Fees/Approvals
→ Money outflows → Exams → HR/Payroll → Comms → Analytics → Certificates → Extras
```

Do **not** start with Library/Hostel/Digital Bell. Those do not run the school’s daily cash or attendance.

---

## 24. Appendix A — Sidebar IA (Default EN)

1. Dashboard  
2. Approvals  
3. Students (Enquiry, Admission, Directory, Promotions, Withdrawals)  
4. Attendance (Students, Staff, Corrections, Registers)  
5. Fee Management (Heads, Structures, Collect, Ledgers, Dues, Waivers, Scholarships, Refunds, Closing)  
6. Accounts (Expenses, Purchases, Reimbursements, Income/Expense)  
7. Exam Results (Setup, Marks Entry, Report Cards)  
8. Class & Subject (Sessions, Classes, Sections, Subjects, Timetable, Homework)  
9. Staff & Payroll (Directory, Attendance, Leave, Salary, Payroll)  
10. Communication (Notices, SMS, WhatsApp, Templates)  
11. Certificates  
12. Holiday Calendar  
13. Reports & Analytics  
14. Activity Monitor  
15. User Permissions  
16. Settings (School, SMTP, Sidebar, Dashboards, Alerts, Security)  
17. Bug & Health Monitor  
18. (Later) Library / Transport / Hostel / Inventory / Digital Bell  

---

## 25. Appendix B — Dashboard Wireframe (Logical)

```
[Logo School] [=========== Search Ctrl+/ ===========] [Session] [Date Time LIVE] [🔔] [⚙] [User]

[KPI][KPI][KPI][KPI ₹][KPI ₹]

[Fees modes chart] [Income vs Expense]     [Activity feed]
[Quick actions grid]
[Student attendance + chart] [Staff attendance + chart]
[Pending approvals] [Custom alerts]

Footer: WhatsApp Bridge STATUS | Queue OK | Backup 02:00
```

---

## 26. Appendix C — Research Inputs Incorporated

- Indian fee ops: heads → plans → instalments; concessions as student adjustments; late fee with grace/cap; UPI with student‑tagged references; immutable receipts; weekly bank reconciliation.  
- Modern ERP UX: role widgets, notification inbox, activity feed, global search, session context.  
- Laravel scale: Redis cache/queue, eager load, permission cache, Module/settings registry once per request, prevent N+1.  
- Competitor feature sets (Edniro, Schoolites, Micron, ProEMS, MySchoolOS): used to ensure Phase 10 backlog is complete without blocking MVP.

---

## 27. Appendix D — Open Decisions (Confirm with School)

1. Dual‑approval amount threshold (₹)?  
2. Attendance edit window (hours)?  
3. Late fee: fixed vs per‑day vs none?  
4. Sibling concession % default?  
5. SMS provider preference?  
6. WhatsApp: official API vs bridge later?  
7. Parent self‑registration vs school‑created only?  
8. Student portal in MVP or defer?  
9. Cheque handling required at go‑live?  
10. Exact certificate templates (TC bilingual layout)?  

---

## 28. Final Build Creed

> **Fast. Auditable. Permissioned. Indian‑fee correct. Soft‑delete only. Dynamic without redeploy. Dashboards that answer “what needs me now?” in under two seconds.**

When a feature conflicts with speed or audit integrity, **choose speed of correct path + audit** — never silent data loss.

---

*Document version: 1.0*  
*Based on: School_ERP_Plan.pdf (`pdf.md`), permissions matrix image, dashboard reference screenshot, and 2025–2026 Indian School ERP market research.*  
*Status: Phases 0–9 implemented (MVP complete through certificates, holidays, PWA polish). Next optional: Phase 10 — Extended Campus Modules.*
