MAHARANI AVANTIBAI POORV 
MADHYAMIK VIDYALAYA 
SCHOOL ERP – FUNCTIONAL REQUIREMENTS & 
WORKFLOW SPECIFICATION 
Project: School Management ERP 
Location: Ramnagar, Chitrakoot, Uttar Pradesh 
Classes: Nursery to Class 8 
Expected Students: 500–1,000 
Languages: Hindi and English 
Platforms: Responsive web application, management dashboard, principal dashboard, 
accounts dashboard, teacher portal and parent portal. 
Current scope exclusions: Biometric attendance. Mobile/web-based attendance will be used 
initially. 
PART 1 – CORE SYSTEM 
GOVERNANCE 
1.1 User roles 
The system must support the following roles: 
1. Management Authority 1 – Owner / Management 
2. Management Authority 2 – Owner / Management 
3. Principal 
4. IT Administrator / School IT Operator  
5. Accountant / Accounts Operator 
6. Office Administrator 
7. Teacher 
8. Parent / Guardian 
9. Student (optional) 
Management Authority 1 and Management Authority 2 must have equivalent ultimate 
management permissions but must use separate login accounts. 
1.2 Management authority 
Both management accounts can: 
• View every module and record. 
• Create, edit and manage student and staff records. 
• View all financial information. 
• Approve and reject financial requests. 
• Approve scholarships and fee waivers. 
• Approve refunds and reimbursements. 
• Approve fee concessions and financial adjustments. 
• Approve expenses and purchase requests. 
• Approve fee structure changes. 
• Approve staff salary changes. 
• Approve sensitive record corrections. 
• Manage user roles and permissions. 
• View all reports and audit logs. 
• Manage academic sessions and school settings. 
• Authorise archival and restoration operations. 
Management approval rules 
• Routine financial requests: approval by either Management Authority 1 OR 
Management Authority 2. 
• High-risk or exceptional financial requests: configurable requirement for approval by 
BOTH authorities. 
• A request cannot receive the same approval twice. 
• The initiator cannot approve their own request where maker-checker control applies. 
• Management accounts cannot erase or modify historical audit logs. 
• Approval requirements must be configurable without changing application code. 
1.3 Principal authority 
The Principal is the highest operational and academic authority. 
The Principal can: 
• Manage admissions. 
• Manage student profiles and school records. 
• Manage classes, sections and academic sessions. 
• Allocate teachers. 
• Manage timetable. 
• Manage attendance. 
• Approve attendance corrections. 
• Manage examinations and report cards. 
• Approve academic results. 
• Manage homework. 
• Manage staff attendance and leave. 
• Manage notices and communication. 
• Manage complaints and parent requests. 
• Manage student promotions and transfers. 
• View fees and pending dues. 
• Initiate or recommend financial requests. 
• Approve routine non-financial administrative requests. 
• View school reports and dashboards. 
The Principal cannot: 
• Approve or execute refunds independently. 
• Approve or execute reimbursements independently. 
• Approve scholarships independently. 
• Approve fee waivers independently. 
• Approve concessions or discounts independently. 
• Change approved fee structures independently. 
• Approve financial write-offs. 
• Modify approved financial transactions. 
• Permanently delete school records. 
• Delete or modify audit history. 
• Change management permissions or accounts. 
• Bypass the approval engine. 
1.4 IT Operator authority 
Can: 
• Create accounts based on approved user requests. 
• Reset passwords. 
• Manage approved imports and exports. 
• Configure classes and academic sessions where authorised. 
• Manage technical settings. 
• Monitor backups. 
• Monitor system health. 
• Manage approved templates. 
• View technical logs. 
• Maintain user access. 
Cannot: 
• Approve financial requests. 
• Change financial transactions. 
• Approve fee waivers or scholarships. 
• Permanently delete records. 
• Bypass approval workflows. 
• Modify audit logs. 
1.5 Accountant authority 
Can: 
• Create fee invoices. 
• Record cash payments. 
• Record verified UPI payments. 
• Generate receipts. 
• View student fee ledgers. 
• Prepare financial reports. 
• Verify refund requests. 
• Prepare reimbursement requests. 
• Record approved refunds and expenses. 
• Reconcile payments. 
• Prepare daily collection reports. 
Cannot: 
• Approve their own refund or reimbursement. 
• Approve fee waivers. 
• Approve scholarships. 
• Independently change fee structures. 
• Delete receipts or financial transactions. 
• Change approved financial entries without an authorised reversal. 
1.6 Teacher authority 
Can: 
• View assigned classes. 
• View assigned students. 
• Mark attendance. 
• Submit attendance correction requests. 
• Enter marks. 
• Submit examination results. 
• Assign homework. 
• View timetable. 
• Submit leave requests. 
• View authorised student information. 
Cannot access school-wide financial data or administrative settings. 
1.7 Parent authority 
Can: 
• View linked children. 
• View attendance. 
• View fees and pending dues. 
• Pay fees when online payment is enabled. 
• Download receipts. 
• View report cards. 
• View homework. 
• View notices. 
• Submit leave requests. 
• Submit complaints. 
• Submit requests for profile corrections. 
A parent must never access another parent's child records. 
PART 2 – FUNCTIONAL MODULES 
AND WORKFLOWS 
MODULE 01 – MANAGEMENT 
DASHBOARD 
Functions 
Display: 
• Total active students. 
• Class-wise student strength. 
• New admissions. 
• Student withdrawals. 
• Daily attendance. 
• Staff attendance. 
• Fee collection today. 
• Monthly fee collection. 
• Outstanding fees. 
• Pending financial approvals. 
• Pending scholarships. 
• Pending fee waivers. 
• Pending refunds. 
• Pending reimbursements. 
• Approved and rejected requests. 
• Monthly expenses. 
• Examination performance. 
• Important notices and alerts. 
Workflow 
User Login → Role Verification → Load Role-Specific Dashboard → Display Permitted 
Data → User Opens Module. 
Management must see the complete school overview. 
Principal must see academic and operational information, with financial information 
restricted to permitted viewing. 
Accountant must see collection, dues, expenses and financial transactions. 
Teachers must see their assigned classes, attendance and academic work. 
IT Operator must see system health, pending technical tasks and user-management tasks. 
MODULE 02 – ADMISSION AND 
ENQUIRY MANAGEMENT 
Functions 
1. Create admission enquiry. 
2. Register applicant. 
3. Upload documents. 
4. Verify application. 
5. Record parent/guardian information. 
6. Select academic session. 
7. Select class and section. 
8. Record admission decision. 
9. Generate permanent admission number. 
10. Create student profile. 
11. Generate admission fee invoice. 
12. Confirm admission. 
13. Maintain waiting list. 
14. Record rejected applications. 
15. Convert enquiry into admission. 
Workflow 
Enquiry Created 
→ Application Submitted 
→ Office Administrator Checks Details 
→ Documents Verified 
→ Principal Reviews Application 
→ Principal Approves or Rejects Admission 
→ Student Admission Number Generated 
→ Student Profile Created 
→ Fee Account Created 
→ Parent Notified 
→ Admission Completed. 
Management may override or review exceptional admissions. 
Rules 
• Admission number must be unique and permanent. 
• Admission numbers must never be reused. 
• Duplicate student records should be detected using available identifying details. 
• Rejected applications must remain in history. 
• Student records must not be permanently deleted. 
MODULE 03 – STUDENT 
INFORMATION MANAGEMENT 
Student profile fields 
• Admission number. 
• Student name. 
• Date of birth. 
• Gender, where needed for school records. 
• Class. 
• Section. 
• Academic session. 
• Admission date. 
• Parent/guardian details. 
• Mobile numbers. 
• Address. 
• Emergency contact. 
• Previous school. 
• Documents. 
• Student photograph. 
• Academic history. 
• Attendance history. 
• Fee history. 
• Examination history. 
• Scholarship history. 
• Transfer and withdrawal details. 
Functions 
• Create student profile. 
• View profile. 
• Edit permitted information. 
• Upload documents. 
• Update parent details. 
• Change class or section. 
• Promote student. 
• Mark student inactive. 
• Initiate withdrawal. 
• Generate student ID card. 
• View complete history. 
Workflow for routine corrections 
Authorised User Opens Profile 
→ Edits Permitted Field 
→ Saves Changes 
→ System Records Before-and-After Values 
→ Audit Log Updated. 
Workflow for sensitive corrections 
User Submits Correction Request 
→ Reason and Supporting Document Added 
→ Principal Verifies 
→ Management Approval Required for Designated Sensitive Fields 
→ Approved Change Applied 
→ Audit History Updated. 
Sensitive fields should be configurable. Admission number, date of birth and identity-related 
corrections should require additional verification. 
MODULE 04 – ACADEMIC SESSION, 
CLASS AND SECTION MANAGEMENT 
Functions 
• Create academic session. 
• Set session start and end dates. 
• Create Nursery to Class 8. 
• Create sections. 
• Assign class teachers. 
• Assign subjects. 
• Allocate students. 
• Transfer students between sections. 
• Promote students. 
• Record detention/repetition. 
• Close academic session. 
• Reopen a closed session with authorisation. 
Workflow: New academic session 
Management/Principal Creates Session Request 
→ Session Details Entered 
→ Classes and Sections Configured 
→ Teacher Assignments Completed 
→ Student Promotion/Allocation Completed 
→ Principal Reviews 
→ Session Activated 
→ Parent/Staff Notifications Sent. 
Important rules 
• Previous sessions must remain available. 
• Promotion must create a new enrollment record. 
• Previous class and examination history must not be overwritten. 
• Finalised sessions must not be edited silently. 
MODULE 05 – STUDENT ATTENDANCE 
Biometric functionality is excluded from the current release. 
Functions 
• Daily attendance. 
• Class-wise attendance. 
• Mobile attendance. 
• Web attendance. 
• Present. 
• Absent. 
• Late. 
• Approved leave. 
• Attendance correction. 
• Monthly attendance register. 
• Attendance percentage. 
• Parent notifications. 
Workflow 
Teacher Login 
→ Select Assigned Class 
→ Select Date 
→ View Student List 
→ Mark Attendance 
→ Review Attendance 
→ Submit Attendance 
→ System Saves Records 
→ Parent Notifications Triggered According to Settings. 
Correction workflow 
Teacher Requests Correction 
→ Provides Reason 
→ Principal Reviews 
→ Principal Approves or Rejects 
→ Attendance Updated if Approved 
→ Before-and-After Values Recorded. 
Rules 
• Teachers can edit attendance only within the configured editing window. 
• After submission or closure, changes must go through correction approval. 
• Attendance history must not be deleted. 
• Duplicate submissions must be prevented. 
MODULE 06 – STAFF ATTENDANCE 
AND LEAVE 
Functions 
• Staff profile. 
• Daily attendance. 
• Present/absent/late. 
• Leave application. 
• Leave balance, if applicable. 
• Leave approval. 
• Leave rejection. 
• Leave history. 
• Monthly attendance report. 
Workflow 
Staff Submits Leave Request 
→ Principal Reviews 
→ Principal Approves or Rejects 
→ Staff Receives Notification 
→ Attendance Calendar Updated. 
For the Principal's own leave, approval must come from Management. 
Management may define exceptional leave rules. 
MODULE 07 – FEE MANAGEMENT 
This module must have a proper student-wise financial ledger. 
Fee configuration 
• Admission fee. 
• Tuition fee. 
• Annual fee. 
• Examination fee. 
• Development fee. 
• Other authorised charges. 
• Class-wise fee structures. 
• Student-specific fee structures. 
• Installments. 
• Due dates. 
• Late fees. 
• Sibling concessions. 
• Approved discounts. 
• Academic-session-wise fee structures. 
Fee collection 
• Cash. 
• UPI. 
• Online payment gateway (future activation). 
• Partial payments. 
• Advance payments. 
• Outstanding balances. 
• Payment references. 
• Receipts. 
• Daily collection reports. 
• Payment reconciliation. 
Workflow: Fee setup 
Management/Authorised Principal Creates Fee Structure Draft 
→ Fee Details Entered 
→ Management Reviews 
→ Management Approves 
→ Fee Structure Published 
→ Student Fee Invoices Generated 
→ Parents Notified. 
Principal may prepare a proposed fee structure but cannot activate a new financial structure 
without management approval. 
Workflow: Cash payment 
Parent Pays Cash 
→ Accountant Opens Student Fee Account 
→ Selects Invoice/Installment 
→ Enters Amount 
→ System Validates Outstanding Balance 
→ Accountant Confirms Payment 
→ Receipt Number Generated 
→ Student Ledger Updated 
→ Parent Receives Receipt. 
Workflow: UPI payment 
Parent Pays Through UPI 
→ Payment Reference Entered or Received 
→ Accountant Verifies Payment 
→ Payment Confirmed 
→ Receipt Generated 
→ Ledger Updated. 
When an online gateway is introduced, confirmation must use verified gateway 
callbacks/webhooks rather than trusting a browser success message. 
Rules 
• Every payment must have a unique transaction ID. 
• Receipts must have unique numbers. 
• Partial payments must update the outstanding balance. 
• A receipt must never be silently edited or deleted. 
• Incorrect entries must be corrected through reversal/adjustment. 
• Daily cash closing must be supported. 
• Fee data must be session-wise and student-wise. 
MODULE 08 – FEE WAIVER, 
CONCESSION AND SCHOLARSHIP 
This must be a separate module connected to the fee ledger. 
Functions 
• Full fee waiver. 
• Partial fee waiver. 
• Temporary concession. 
• Merit scholarship. 
• Need-based scholarship. 
• Management scholarship. 
• Sibling concession. 
• Special concession. 
• Scholarship renewal. 
• Scholarship cancellation. 
• Scholarship expiry. 
• Student-wise concession history. 
Required request information 
• Request number. 
• Student ID. 
• Student name. 
• Academic session. 
• Fee category. 
• Requested amount or percentage. 
• Reason. 
• Supporting documents. 
• Requesting user. 
• Principal recommendation. 
• Management decision. 
• Effective start and end date. 
• Approval date. 
• Approval comments. 
Workflow 
Request Created by Principal / Accounts / Parent (where enabled) 
→ Supporting Details Attached 
→ Accounts Verifies Student Ledger and Financial Impact 
→ Principal Recommends or Provides Comments 
→ Request Sent to Management 
→ Management Authority 1 or 2 Reviews 
→ Approve / Reject / Return for Correction 
→ If Approved, Fee Ledger Updated 
→ Revised Outstanding Balance Generated 
→ Parent Notified 
→ Audit Record Created. 
If the Principal initiates the request, the Principal's own recommendation stage must be 
skipped. 
Important rules 
• No waiver is active before management approval. 
• Every waiver must have a defined effective period. 
• The original fee amount must remain visible. 
• The waived amount must be recorded separately. 
• The system must calculate the remaining payable amount. 
• Renewal must require a new approval. 
• Cancellation must preserve the original history. 
MODULE 09 – REFUND MANAGEMENT 
Functions 
• Admission cancellation refund. 
• Duplicate payment refund. 
• Excess fee refund. 
• Withdrawal-related refund. 
• Other authorised refund. 
• Refund calculation. 
• Refund verification. 
• Approval. 
• Payment execution. 
• Refund receipt. 
• Refund history. 
Workflow 
Refund Request Created 
→ Reason Selected 
→ Student and Payment Details Attached 
→ Accounts Verifies Original Transaction 
→ Refund Amount Calculated 
→ Principal Provides Recommendation Where Applicable 
→ Management Reviews 
→ Management Approves or Rejects 
→ Accountant Executes Approved Refund 
→ Payment Reference Entered 
→ Refund Receipt Generated 
→ Student Ledger Updated 
→ Parent Notified 
→ Audit History Updated. 
Rules 
• A refund cannot exceed the eligible refundable balance. 
• Duplicate refund requests must be detected. 
• The original payment must remain unchanged. 
• An approved refund cannot be edited silently. 
• Refund execution must be recorded separately from refund approval. 
• The same user should not create, approve and execute the same refund. 
MODULE 10 – REIMBURSEMENT 
MANAGEMENT 
Functions 
• Staff reimbursement request. 
• Teacher reimbursement. 
• Travel expense. 
• Purchase reimbursement. 
• Event expense. 
• Emergency expenditure. 
• Bill/document upload. 
• Verification. 
• Approval. 
• Payment execution. 
• Voucher generation. 
• Reimbursement history. 
Workflow 
Staff/Teacher/Principal Creates Request 
→ Expense Category Selected 
→ Amount and Reason Entered 
→ Supporting Bills Uploaded 
→ Principal Verifies (where applicable) 
→ Management Reviews 
→ Management Approves or Rejects 
→ Accountant Executes Payment 
→ Voucher Generated 
→ Expense Ledger Updated 
→ Applicant Notified. 
Special rules 
• Principal's own reimbursement must be submitted directly to Management. 
• The applicant cannot approve their own request. 
• No reimbursement is payable without the configured supporting evidence or an 
authorised exception. 
• Duplicate bill/claim detection should be supported. 
• All reimbursements must have a unique reference number. 
MODULE 11 – EXPENSE AND 
PURCHASE MANAGEMENT 
Functions 
• Create purchase request. 
• Vendor management. 
• Quotation upload. 
• Purchase comparison. 
• Purchase approval. 
• Purchase order generation. 
• Goods received. 
• Expense voucher. 
• Payment status. 
• Asset registration. 
• Stock management (later phase). 
Workflow 
Requester Creates Purchase Request 
→ Principal Verifies Operational Need 
→ Quotations Attached Where Required 
→ Management Reviews Amount and Purpose 
→ Management Approves/Rejects 
→ Purchase Order Generated 
→ Goods/Service Received 
→ Receipt Verified 
→ Accountant Records Payment 
→ Expense Report Updated. 
Emergency purchases must have a separate exceptional approval process and supporting 
records. 
MODULE 12 – EXAMINATION AND 
REPORT CARDS 
Functions 
• Create examination. 
• Define subjects. 
• Define assessment types. 
• Define maximum marks. 
• Enter marks. 
• Save draft marks. 
• Submit marks. 
• Verify marks. 
• Approve results. 
• Generate report cards. 
• Publish results to parents. 
• Correct published results. 
Workflow 
Principal Creates Examination 
→ Subjects and Assessment Rules Configured 
→ Teacher Enters Marks 
→ Teacher Submits Marks 
→ Principal Verifies 
→ Principal Approves Results 
→ Report Cards Generated 
→ Results Published 
→ Parents Notified. 
Correction workflow 
Teacher Requests Result Correction 
→ Reason and Evidence Submitted 
→ Principal Reviews 
→ Management Approval Required for Results Already Published or Finalised, according to 
policy 
→ Corrected Result Saved 
→ New Report Card Version Generated 
→ Audit Trail Updated. 
Nursery assessment should support grades and descriptive observations instead of requiring 
conventional marks in every subject. 
MODULE 13 – HOMEWORK AND 
TIMETABLE 
Homework 
• Create homework. 
• Assign class/section. 
• Assign subject. 
• Add description. 
• Upload attachments. 
• Set due date. 
• Edit before publication. 
• Publish. 
• Parent/student viewing. 
• Submission status, if enabled. 
Workflow: 
Teacher Creates Homework 
→ Selects Class and Subject 
→ Adds Details and Due Date 
→ Publishes 
→ Parent/Student Notified 
→ Homework Appears in Portal. 
Timetable 
• Create timetable. 
• Assign periods. 
• Assign subjects. 
• Assign teachers. 
• Assign classrooms, if applicable. 
• Detect teacher conflicts. 
• Detect period conflicts. 
• Publish timetable. 
Principal has final academic control over the published timetable. 
MODULE 14 – STAFF AND HR 
MANAGEMENT 
Functions 
• Staff registration. 
• Staff profile. 
• Qualification. 
• Documents. 
• Designation. 
• Department. 
• Joining date. 
• Employment status. 
• Teacher allocation. 
• Leave. 
• Attendance. 
• Salary details. 
• Salary revision requests. 
• Resignation. 
• Exit clearance. 
Workflow: Staff onboarding 
Office Administrator Creates Staff Profile 
→ Documents Uploaded 
→ Principal Verifies 
→ Management Approves Appointment 
→ Management/IT Authorises Account 
→ Login Created 
→ Role and Permissions Assigned 
→ Staff Activated. 
Salary revision workflow 
Principal/Management Initiates Proposal 
→ Proposed Salary and Reason Entered 
→ Management Reviews 
→ Approval Recorded 
→ Effective Date Set 
→ Staff Record Updated. 
Payroll may be developed later. 
MODULE 15 – PARENT PORTAL 
Functions 
• Parent login. 
• Parent verification. 
• Multiple children under one account. 
• Child selection. 
• Student profile. 
• Attendance. 
• Fee invoice. 
• Fee payment. 
• Receipt download. 
• Scholarship/concession status. 
• Report cards. 
• Homework. 
• Timetable. 
• Notices. 
• Leave request. 
• Complaint. 
• Profile update request. 
• Communication history. 
Workflow 
Parent Login 
→ Identity and Linked Guardian Verification 
→ Select Child 
→ Dashboard Loads 
→ Parent Accesses Only That Child's Permitted Records. 
Parent profile changes requiring school verification must enter a request queue rather than 
immediately changing official student records. 
MODULE 16 – TEACHER PORTAL 
Functions 
• Teacher dashboard. 
• Assigned classes. 
• Student list. 
• Attendance. 
• Timetable. 
• Homework. 
• Marks entry. 
• Academic reports. 
• Leave request. 
• Notices. 
• Class communication. 
Workflow 
Teacher Login 
→ Role and Assignment Verification 
→ Assigned Classes Displayed 
→ Teacher Selects Required Function 
→ Data Submitted 
→ System Validates Permissions 
→ Record Saved 
→ Relevant Authority Notified if Approval Is Required. 
MODULE 17 – OFFICE 
ADMINISTRATION 
Functions 
• Enquiry register. 
• Admission records. 
• Student documents. 
• Parent information. 
• Certificate applications. 
• Transfer certificates. 
• Bonafide certificates. 
• Student ID cards. 
• General notices. 
• Parent complaints. 
• School correspondence. 
• Record verification. 
The Office Administrator can prepare documents and requests but cannot override 
management approvals. 
MODULE 18 – COMMUNICATION AND 
NOTIFICATIONS 
Channels 
• In-app notifications. 
• WhatsApp Business notifications. 
• SMS, if enabled. 
• Email, if configured. 
Events that trigger notifications 
• Admission confirmation. 
• Fee invoice generated. 
• Payment receipt generated. 
• Payment failure. 
• Attendance marked absent. 
• Homework published. 
• Examination schedule published. 
• Results published. 
• Fee waiver approved/rejected. 
• Scholarship approved/rejected. 
• Refund approved/executed. 
• Leave approved/rejected. 
• Important school notices. 
Rules 
• Notification delivery status must be stored. 
• Failed messages must be visible to authorised operators. 
• Sensitive financial or student information should not be exposed in unsecured 
message previews. 
• ERP remains the official record even if WhatsApp delivery fails. 
• Support Hindi and English templates. 
MODULE 19 – DOCUMENT AND 
CERTIFICATE MANAGEMENT 
Functions 
• Upload student documents. 
• Upload staff documents. 
• Organise documents by student and academic session. 
• Generate fee receipts. 
• Generate report cards. 
• Generate transfer certificates. 
• Generate bonafide certificates. 
• Generate admission letters. 
• Maintain certificate numbers. 
• Record issue dates. 
• Maintain document version history. 
• Verify certificates through a unique reference or QR code, if implemented. 
Workflow 
Authorised User Requests Certificate 
→ Student Details Loaded 
→ Data Validated 
→ Required Approval Obtained 
→ Certificate Generated 
→ Unique Certificate Number Assigned 
→ Issuance Logged 
→ Certificate Made Available for Download/Print. 
MODULE 20 – REPORTS AND 
ANALYTICS 
Student reports 
• Student register. 
• Class-wise strength. 
• Admission report. 
• Withdrawal report. 
• Student promotion report. 
Attendance reports 
• Daily attendance. 
• Monthly attendance. 
• Class-wise attendance. 
• Student-wise attendance. 
• Staff attendance. 
• Attendance correction history. 
Financial reports 
• Daily fee collection. 
• Monthly fee collection. 
• Cash collection. 
• UPI collection. 
• Outstanding dues. 
• Student ledger. 
• Class-wise collection. 
• Scholarship report. 
• Fee waiver report. 
• Refund report. 
• Reimbursement report. 
• Expense report. 
• Daily cash closing. 
• Payment reconciliation. 
Academic reports 
• Examination performance. 
• Subject-wise results. 
• Class-wise results. 
• Student progress. 
• Report card history. 
Management reports 
• Approval pending report. 
• Approved/rejected requests. 
• Management decision history. 
• User activity. 
• Audit log. 
• Data export history. 
PDF and Excel exports must be permission-controlled and recorded in the audit log. 
MODULE 21 – USER AND PERMISSION 
MANAGEMENT 
Functions 
• Create user. 
• Assign role. 
• Assign individual permissions. 
• Activate/deactivate account. 
• Reset password. 
• Lock/unlock account. 
• View login history. 
• View last login. 
• Manage sessions. 
• Revoke sessions. 
• Configure access restrictions. 
• Manage approval delegation. 
Workflow 
Management/Authorised Administrator Requests User Creation 
→ Role Selected 
→ Permissions Validated 
→ Account Created 
→ User Receives Activation Instructions 
→ User Sets Password 
→ Account Activated 
→ Login and Activity Recorded. 
Management account permissions must not be changeable by the Principal or IT Operator. 
MODULE 22 – AUDIT AND SYSTEM 
SECURITY 
Every important action must record: 
• Unique audit event ID. 
• User ID. 
• User role. 
• Action performed. 
• Module. 
• Record ID. 
• Previous value. 
• New value. 
• Reason. 
• Date and time. 
• Approval reference, where applicable. 
• IP/device information where appropriate. 
Protected records 
• Student records. 
• Staff records. 
• Attendance. 
• Examination results. 
• Fee invoices. 
• Payments. 
• Receipts. 
• Refunds. 
• Reimbursements. 
• Scholarships. 
• Waivers. 
• Approvals. 
• Audit logs. 
No normal ERP user should have a permanent delete permission. 
Use archive, deactivate, correction and reversal workflows. 
The audit system should be tamper-resistant and separated from ordinary application-level 
editing permissions. 
PART 3 – CENTRAL APPROVAL 
ENGINE 
All sensitive operations must use a common approval engine. 
3.1 Standard request statuses 
1. Draft 
2. Submitted 
3. Under Verification 
4. Pending Principal Recommendation 
5. Pending Management Approval 
6. Pending Second Management Approval 
7. Returned for Correction 
8. Approved 
9. Rejected 
10. Pending Execution 
11. Executed 
12. Cancelled 
13. Archived 
Not every workflow needs every status. 
3.2 Approval engine functions 
• Create request. 
• Submit request. 
• Assign verifier. 
• Add recommendation. 
• Approve. 
• Reject. 
• Return for correction. 
• Re-submit. 
• Request second approval. 
• Execute approved action. 
• Cancel request. 
• View complete history. 
• Notify concerned users. 
• Apply approval limits. 
• Support dual approval. 
• Prevent self-approval. 
3.3 Approval record fields 
Each request must store: 
• Request ID. 
• Request type. 
• Requesting user. 
• Student/staff/vendor reference. 
• Requested amount, where relevant. 
• Reason. 
• Attachments. 
• Verification status. 
• Recommendation status. 
• Approver IDs. 
• Approval decisions. 
• Decision comments. 
• Decision timestamps. 
• Execution status. 
• Execution reference. 
• Audit event references. 
3.4 Important technical rule 
Approval and execution must be separate operations. 
Example: 
Management approves refund → Refund becomes Pending Execution → Accountant 
executes refund → Refund becomes Executed. 
Approval must never automatically mean that money has been transferred. 
PART 4 – AUTHORITY MATRIX 
Legend: 
• Full: Can view and manage. 
• Create/Edit: Can create or edit permitted records. 
• Recommend: Can recommend but not approve. 
• Approve: Can give final approval. 
• Execute: Can carry out an already approved action. 
• View: Read-only access. 
• Restricted: Access only to specified records. 
• No Access: No permission. 
Function 
All school 
records 
Admissions 
Student 
profiles 
Manage
ment 1 
Full 
Full 
Full 
Manage
ment 2 Principal 
Full 
Full 
Full 
IT 
Operation
al 
Techni
cal 
Approve Suppor
t 
Manage 
Suppor
t 
Accounta
nt 
Financial 
View 
Limited 
Teach
er 
Assig
ned 
No 
Assig
ned 
Pare
nt 
Own 
child 
Appl
y 
Own 
child 
Class 
management Full Full Full Config
ure No View No 
Student 
attendance Full Full Full Suppor
t No Assig
ned 
Own 
child 
Attendance 
corrections Full Full Approve No No Reque
st 
Requ
est 
Examination Full Full Approve Suppor
t No Enter 
marks View 
Fee 
configuration Approve Approve Propose/
View No Prepare No No 
Fee collection Full Full View No Execute No Pay 
Fee waiver Approve Approve Recomme
nd No Verify No Requ
est 
Scholarship Approve Approve Recomme
nd No Verify No Requ
est 
Refund Approve Approve Recomme
nd No Verify/Exe
cute No Requ
est 
Reimburseme
nt Approve Approve Recomme
nd No Verify/Exe
cute No No 
Expenses/pur
chases Approve Approve Recomme
nd No Record/Ex
ecute 
Reque
st No 
Staff 
appointment Approve Approve Recomme
nd 
Create 
accoun
t 
No No No 
Salary 
changes Approve Approve Recomme
nd No Record No No 
Staff leave Full Full Approve No No Reque
st No 
Parent 
communicatio
n 
Full Full Full Suppor
t 
Financial 
messages 
Assig
ned 
Recei
ve 
Reports Full Full Operation
al 
Techni
cal Financial Assig
ned 
Own 
child 
User 
permissions Full Full No Limite
d No No No 
Audit logs Full Full View 
permitted 
Techni
cal 
logs 
only 
Own 
permitted 
activity 
Own 
activit
y 
No 
Permanent 
deletion 
Not 
available 
in normal 
ERP 
Not 
available 
in normal 
ERP 
No No No No No 
Management can view and control everything, but the system must still preserve an 
independent, protected audit history. 
PART 5 – RECORD CORRECTION, 
ARCHIVAL AND DELETION POLICY 
The ERP must not provide ordinary permanent-delete buttons. 
Use the following actions: 
1. Edit 
For permitted routine field changes before a record is finalised. 
2. Correction Request 
For sensitive or finalised information. Requires the appropriate approval. 
3. Reverse 
For reversing an incorrect payment, financial entry or transaction without erasing its history. 
4. Cancel 
For stopping a pending request or operation. 
5. Archive 
For removing inactive records from routine screens while retaining them in historical records. 
6. Restore 
For returning an archived record to active visibility after authorisation. 
7. Permanent deletion 
Not available to ordinary ERP users. Any exceptional legal or retention-based disposal 
process must be separately authorised, documented and implemented with safeguards. Audit 
evidence must be retained where legally required. 
DEVELOPER ACCEPTANCE TESTS 
The application must not be considered complete until the following scenarios work: 
1. Principal can admit a student but cannot independently approve a fee waiver. 
2. Principal can manage student attendance but cannot delete attendance history. 
3. Teacher can mark attendance only for assigned classes. 
4. Teacher cannot view financial reports. 
5. Accountant can record a payment but cannot approve their own refund. 
6. Principal can recommend a scholarship but cannot approve it. 
7. Management Authority 1 can approve a routine waiver. 
8. Management Authority 2 can approve a routine waiver. 
9. A dual-approval request cannot be executed until both management approvals are 
recorded. 
10. An approved refund cannot be executed twice. 
11. A rejected waiver must not change the student's fee balance. 
12. An approved waiver must update the ledger with the original and waived amounts 
separately. 
13. A refund must preserve the original payment history. 
14. Reimbursement cannot be approved by its claimant. 
15. IT Operator cannot bypass approval requirements. 
16. Principal cannot change management permissions. 
17. No normal user can permanently delete student or financial records. 
18. Every sensitive correction records the previous and new values. 
19. Parents can access only their linked children. 
20. Previous academic sessions remain accessible. 
21. Published results cannot be silently altered. 
22. Daily cash collection can be reconciled with the recorded receipts. 
23. Every financial approval has a user, timestamp and decision record. 
24. All critical workflows work on mobile and desktop. 
25. Hindi and English interfaces display correctly. 