<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CDCController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DailyLogbookController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentPrintController;
use App\Http\Controllers\DplConsultationController;
use App\Http\Controllers\DPLEvaluationController;
use App\Http\Controllers\EmergencyComplaintController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\InternshipReportController;
use App\Http\Controllers\LoaSubmissionController;
use App\Http\Controllers\MentorEvaluationController;
use App\Http\Controllers\StudentDocumentController;
use App\Http\Controllers\CompanyRequestController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\StudentEvaluationController;
use App\Http\Controllers\TuController;
use App\Http\Controllers\KaprodiController;
use Illuminate\Support\Facades\Route;

// Redirect root to radar instansi (Publik)
Route::get('/', [CompanyController::class, 'index'])->name('home');
Route::view('/help', 'help.index')->name('help.index');

// =========================================================================
// AUTENTIKASI PENGGUNA (Login, Register, Logout, Profile)
// =========================================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:login');
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:login')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->middleware('throttle:login')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [AuthController::class, 'showProfile'])->name('profile.show');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');

    // Notifikasi In-App
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/{notification}/accept-invite', [NotificationController::class, 'acceptInvite'])->middleware('role:mahasiswa')->name('notifications.accept-invite');
    Route::post('/notifications/{notification}/decline-invite', [NotificationController::class, 'declineInvite'])->middleware('role:mahasiswa')->name('notifications.decline-invite');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Usulan Instansi Mitra Baru (Mahasiswa) + Unduh Surat Penawaran (Pengusul / Koordinator)
    Route::get('/company-requests', [CompanyRequestController::class, 'index'])->middleware('role:mahasiswa')->name('company-requests.index');
    Route::get('/company-requests/create', [CompanyRequestController::class, 'create'])->middleware('role:mahasiswa')->name('company-requests.create');
    Route::post('/company-requests', [CompanyRequestController::class, 'store'])->middleware(['role:mahasiswa', 'throttle:10,1'])->name('company-requests.store');
    Route::get('/company-requests/{companyRequest}/offer-letter', [CompanyRequestController::class, 'downloadOfferLetter'])->name('company-requests.offer-letter');

    // Nilai & Transkrip Magang Mahasiswa
    Route::get('/my-evaluations', [StudentEvaluationController::class, 'index'])->middleware('role:mahasiswa')->name('student.evaluations.index');
    Route::get('/my-evaluations/{evaluation}/transcript', [StudentEvaluationController::class, 'downloadTranscript'])->name('student.evaluations.transcript');
});

// Dashboard Mahasiswa (Dilindungi Auth)
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

// Radar Kuota Instansi (Modul 2)
Route::prefix('companies')->name('companies.')->group(function () {
    Route::get('/', [CompanyController::class, 'index'])->name('index');
    Route::get('/{company}', [CompanyController::class, 'show'])->name('show');
    Route::post('/{company}/apply', [ApplicationController::class, 'store'])
        ->middleware(['auth', 'role:mahasiswa', 'idempotent', 'throttle:application-submission'])
        ->name('apply');
});

// Manajemen Kelompok & Anggota (Modul 3)
Route::prefix('groups')->name('groups.')->group(function () {
    Route::get('/', [GroupController::class, 'index'])->name('index');
    Route::get('/create', [GroupController::class, 'create'])->middleware(['auth', 'role:mahasiswa'])->name('create');
    Route::post('/', [GroupController::class, 'store'])
        ->middleware(['auth', 'role:mahasiswa', 'throttle:group-creation'])
        ->name('store');
    Route::get('/{group}', [GroupController::class, 'show'])->name('show');
    Route::post('/{group}/members', [GroupController::class, 'addMember'])->middleware(['auth', 'role:mahasiswa'])->name('members.add');
    Route::delete('/{group}/members/{user}', [GroupController::class, 'removeMember'])->middleware(['auth', 'role:mahasiswa'])->name('members.remove');
    Route::post('/{group}/transfer-leader/{user}', [GroupController::class, 'transferLeader'])->middleware(['auth', 'role:mahasiswa'])->name('transfer-leader');
    Route::post('/{group}/dissolve', [GroupController::class, 'dissolve'])->middleware(['auth', 'role:mahasiswa'])->name('dissolve');
    Route::post('/{group}/join', [GroupController::class, 'join'])->middleware(['auth', 'role:mahasiswa'])->name('join');
    Route::post('/{group}/toggle-open', [GroupController::class, 'toggleOpen'])->middleware(['auth', 'role:mahasiswa'])->name('toggle-open');
});

// Manajemen Pengajuan Magang & Update Status (Modul 3)
Route::prefix('applications')->name('applications.')->group(function () {
    Route::post('/', [ApplicationController::class, 'store'])
        ->middleware(['auth', 'role:mahasiswa', 'idempotent', 'throttle:application-submission'])
        ->name('store');
    Route::patch('/{application}/status', [ApplicationController::class, 'updateStatus'])
        ->middleware(['auth', 'idempotent'])
        ->name('update-status');
});

// Forum Pencarian Tim / Matchmaking & WhatsApp Link (Modul 4)
Route::prefix('forum')->name('forum.')->group(function () {
    Route::get('/', [ForumController::class, 'index'])->name('index');
    Route::get('/create', [ForumController::class, 'create'])->middleware(['auth', 'role:mahasiswa'])->name('create');
    Route::post('/', [ForumController::class, 'store'])
        ->middleware(['auth', 'role:mahasiswa', 'throttle:forum-post'])
        ->name('store');
    Route::patch('/{post}/toggle', [ForumController::class, 'toggleFulfilled'])->middleware('auth')->name('toggle');
    Route::delete('/{post}', [ForumController::class, 'destroy'])->middleware('auth')->name('destroy');
});

// Modul 5: Dashboard Koordinator (Admin Kampus)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'koordinator'])->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\AdminCoordinatorController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard', [\App\Http\Controllers\Admin\AdminCoordinatorController::class, 'dashboard'])->name('dashboard.home');
    Route::get('/export-csv', [\App\Http\Controllers\Admin\AdminCoordinatorController::class, 'exportCsv'])->name('export.csv');

    // Review Usulan Instansi Mahasiswa
    Route::get('/requests', [\App\Http\Controllers\Admin\AdminCoordinatorController::class, 'reviewRequests'])->name('requests.index');
    Route::post('/requests/{companyRequest}/approve', [\App\Http\Controllers\Admin\AdminCoordinatorController::class, 'approveRequest'])->name('requests.approve');
    Route::post('/requests/{companyRequest}/reject', [\App\Http\Controllers\Admin\AdminCoordinatorController::class, 'rejectRequest'])->name('requests.reject');

    // CRUD Instansi & Penetapan Kuota
    Route::get('/companies', [\App\Http\Controllers\Admin\AdminCompanyController::class, 'index'])->name('companies.index');
    Route::get('/companies/create', [\App\Http\Controllers\Admin\AdminCompanyController::class, 'create'])->name('companies.create');
    Route::post('/companies', [\App\Http\Controllers\Admin\AdminCompanyController::class, 'store'])->name('companies.store');
    Route::get('/companies/{company}/edit', [\App\Http\Controllers\Admin\AdminCompanyController::class, 'edit'])->name('companies.edit');
    Route::put('/companies/{company}', [\App\Http\Controllers\Admin\AdminCompanyController::class, 'update'])->name('companies.update');
    Route::delete('/companies/{company}', [\App\Http\Controllers\Admin\AdminCompanyController::class, 'destroy'])->name('companies.destroy');
    Route::post('/companies/{company}/toggle-active', [\App\Http\Controllers\Admin\AdminCompanyController::class, 'toggleActive'])->name('companies.toggle-active');

    // Verifikasi Dokumen Mahasiswa (dari sisi koordinator)
    Route::post('/documents/{document}/verify', [StudentDocumentController::class, 'verifyByKoordinator'])->name('documents.verify');
    Route::post('/documents/{document}/reject', [StudentDocumentController::class, 'rejectByKoordinator'])->name('documents.reject');

    // LOA Approval, Rejection & Mentor Binding
    Route::post('/applications/{application}/approve-loa', [LoaSubmissionController::class, 'approveLoa'])->name('applications.approve-loa');
    Route::post('/applications/{application}/reject-loa', [LoaSubmissionController::class, 'rejectLoa'])->name('applications.reject-loa');

    // Plotting DPL
    Route::get('/plotting-dpl', [\App\Http\Controllers\Admin\DplPlottingController::class, 'index'])->name('plotting-dpl.index');
    Route::post('/plotting-dpl/{application}/assign', [\App\Http\Controllers\Admin\DplPlottingController::class, 'assign'])->name('plotting-dpl.assign');
    Route::get('/plotting-dpl/{application}/download-letter', [\App\Http\Controllers\Admin\DplPlottingController::class, 'downloadDplLetter'])->name('plotting-dpl.download-letter');
});

// =========================================================================
// SPRINT 2: PRE-INTERNSHIP WORKFLOW
// =========================================================================

// Dokumen Persyaratan Mahasiswa
Route::prefix('documents')->name('documents.')->middleware('auth')->group(function () {
    Route::get('/upload', [StudentDocumentController::class, 'showUploadForm'])->middleware('role:mahasiswa')->name('upload');
    Route::post('/upload', [StudentDocumentController::class, 'upload'])->middleware('role:mahasiswa');
    Route::post('/submit', [StudentDocumentController::class, 'submit'])->middleware('role:mahasiswa')->name('submit');
    Route::post('/switch-company', [StudentDocumentController::class, 'switchCompanyForRevision'])->middleware('role:mahasiswa')->name('switch-company');
    Route::get('/{document}/file/{field}', [StudentDocumentController::class, 'downloadFile'])->name('file.download');
    Route::get('/{document}/download-letter', [CDCController::class, 'downloadLetter'])->name('letter.download');
});
Route::get('/tu/documents/{document}/download-cdc-letter', [TuController::class, 'downloadCdcLetter'])
    ->middleware('auth')
    ->name('tu.documents.download-cdc-letter');

// Print dokumen resmi PDF (diakses oleh staf berwenang & pemilik dokumen sesuai otorisasi controller)
Route::middleware('auth')->group(function () {
    Route::get('/admin/documents/{document}/print-surat-pengantar', [DocumentPrintController::class, 'suratPengantar'])->name('admin.documents.print.surat-pengantar');
    Route::get('/admin/applications/{application}/print-surat-tugas-dpl', [DocumentPrintController::class, 'suratTugasDpl'])->name('admin.applications.print.surat-tugas-dpl');
});

// Portal CDC
Route::prefix('cdc')->name('cdc.')->middleware(['auth', 'role:cdc,koordinator'])->group(function () {
    Route::get('/dashboard', [CDCController::class, 'dashboard'])->name('dashboard');
    Route::post('/documents/{document}/issue-letter', [CDCController::class, 'issueIntroductionLetter'])->name('issue-letter');
    Route::post('/documents/{document}/reject', [CDCController::class, 'rejectDocument'])->name('reject-document');
    Route::get('/documents/{document}/download-letter', [CDCController::class, 'downloadLetter'])->name('download-letter');
});

// LOA Upload (Mahasiswa) & Download (Terotorisasi)
Route::prefix('applications')->name('applications.')->middleware('auth')->group(function () {
    Route::get('/{application}/upload-loa', [LoaSubmissionController::class, 'showLoaForm'])->middleware('role:mahasiswa')->name('loa.form');
    Route::post('/{application}/upload-loa', [LoaSubmissionController::class, 'uploadLoa'])->middleware('role:mahasiswa')->name('loa.upload');
    Route::get('/{application}/loa', [LoaSubmissionController::class, 'downloadLoa'])->name('loa.download');
    Route::post('/{application}/request-cancel', [\App\Http\Controllers\ApplicationCancellationController::class, 'requestCancel'])->middleware('role:mahasiswa')->name('request-cancel');
});

// Verifikasi QR Publik
Route::get('/verify-letter/{code}', [CDCController::class, 'verifyLetter'])->middleware('throttle:30,1')->name('letters.verify');


// =========================================================================
// SPRINT 3: LOGBOOK, EVALUASI, PORTAL MENTOR & DPL, EMERGENCY
// =========================================================================

// E-Logbook Mahasiswa
Route::prefix('logbook')->name('logbook.')->middleware('auth')->group(function () {
    Route::get('/', [DailyLogbookController::class, 'index'])->middleware('role:mahasiswa')->name('index');
    Route::post('/', [DailyLogbookController::class, 'store'])->middleware('role:mahasiswa')->name('store');
    Route::put('/{logbook}', [DailyLogbookController::class, 'update'])->middleware('role:mahasiswa')->name('update');
    Route::delete('/{logbook}', [DailyLogbookController::class, 'destroy'])->middleware('role:mahasiswa')->name('destroy');
    Route::get('/applications/{application}/export-pdf', [DailyLogbookController::class, 'exportPdf'])->name('export-pdf');
});

// Bimbingan DPL & Kartu Kendali Bimbingan (Mahasiswa + Cetak PDF Terotorisasi)
Route::prefix('consultations')->name('consultations.')->middleware('auth')->group(function () {
    Route::get('/', [DplConsultationController::class, 'studentIndex'])->middleware('role:mahasiswa')->name('index');
    Route::post('/', [DplConsultationController::class, 'store'])->middleware('role:mahasiswa')->name('store');
    Route::put('/{consultation}', [DplConsultationController::class, 'update'])->middleware('role:mahasiswa')->name('update');
    Route::delete('/{consultation}', [DplConsultationController::class, 'destroy'])->middleware('role:mahasiswa')->name('destroy');
    Route::get('/{consultation}/attachment', [DplConsultationController::class, 'downloadAttachment'])->name('attachment');
});
Route::get('/applications/{application}/students/{student}/consultation-card-pdf', [DplConsultationController::class, 'exportCardPdf'])
    ->middleware('auth')
    ->name('consultations.export-pdf');

// Emergency Complaints (Mahasiswa)
Route::prefix('emergency')->name('emergency.')->middleware(['auth', 'role:mahasiswa'])->group(function () {
    Route::get('/create', [EmergencyComplaintController::class, 'create'])->name('create');
    Route::post('/', [EmergencyComplaintController::class, 'store'])->middleware('throttle:10,1')->name('store');
});

// Portal Mentor Mitra
Route::prefix('mentor')->name('mentor.')->middleware(['auth', 'role:mentor_mitra'])->group(function () {
    Route::get('/dashboard', [MentorEvaluationController::class, 'dashboard'])->name('dashboard');
    Route::get('/logbooks', [MentorEvaluationController::class, 'logbooks'])->name('logbooks');
    Route::post('/logbooks/acknowledge-bulk', [MentorEvaluationController::class, 'acknowledgeBulkLogbooks'])->name('logbooks.acknowledge-bulk');
    Route::get('/evaluations', [MentorEvaluationController::class, 'evaluations'])->name('evaluations');
    Route::get('/evaluations/export-pdf', [MentorEvaluationController::class, 'exportEvaluationsPdf'])->name('evaluations.export-pdf');
    Route::get('/applications/{application}/students/{student}/attendance', [MentorEvaluationController::class, 'attendance'])->name('attendance');
    Route::get('/applications/{application}/students/{student}/evaluate', [MentorEvaluationController::class, 'showEvaluationForm'])->name('evaluate');
    Route::post('/applications/{application}/students/{student}/evaluate', [MentorEvaluationController::class, 'submitEvaluation'])->name('evaluate.submit');
    Route::post('/logbooks/{logbook}/acknowledge', [MentorEvaluationController::class, 'acknowledgeLogbook'])->name('logbook.acknowledge');
    Route::post('/applications/{application}/students/{student}/logbooks/acknowledge-all', [MentorEvaluationController::class, 'acknowledgeAllLogbooks'])->name('logbooks.acknowledge-all');
    Route::post('/reports/{report}/review', [InternshipReportController::class, 'mentorReview'])->name('reports.review');
});

// Portal DPL
Route::prefix('dpl')->name('dpl.')->middleware(['auth', 'role:dpl'])->group(function () {
    Route::get('/dashboard', [DPLEvaluationController::class, 'dashboard'])->name('dashboard');
    Route::get('/consultations', [DplConsultationController::class, 'dplIndex'])->name('consultations.index');
    Route::get('/applications/{application}/students/{student}/consultations', [DplConsultationController::class, 'dplStudentShow'])->name('student.consultations');
    Route::post('/consultations/{consultation}/respond', [DplConsultationController::class, 'dplRespond'])->name('consultations.respond');
    Route::get('/applications/{application}/students/{student}/attendance', [DPLEvaluationController::class, 'attendance'])->name('attendance');
    Route::get('/applications/{application}/students/{student}/evaluate', [DPLEvaluationController::class, 'showEvaluationForm'])->name('evaluate');
    Route::post('/applications/{application}/students/{student}/evaluate', [DPLEvaluationController::class, 'submitEvaluation'])->name('evaluate.submit');
    Route::post('/reports/{report}/review', [InternshipReportController::class, 'dplReview'])->name('reports.review');
    Route::get('/applications/{application}/download-letter', [\App\Http\Controllers\Admin\DplPlottingController::class, 'downloadDplLetter'])->name('download-letter');
});

// Admin: Emergency & Evaluations (Koordinator Only)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'koordinator'])->group(function () {
    Route::get('/emergencies', [EmergencyComplaintController::class, 'adminIndex'])->name('emergencies.index');
    Route::get('/emergencies/{complaint}/attachment', [EmergencyComplaintController::class, 'downloadAttachment'])->name('emergencies.attachment');
    Route::post('/emergencies/{complaint}/respond', [EmergencyComplaintController::class, 'respond'])->name('emergencies.respond');
    Route::get('/evaluations', [\App\Http\Controllers\Admin\InternalEvaluationController::class, 'index'])->name('evaluations.index');
    Route::get('/evaluations/export-excel', [\App\Http\Controllers\Admin\InternalEvaluationController::class, 'exportExcel'])->name('evaluations.export-excel');
    Route::get('/evaluations/export-csv', [\App\Http\Controllers\Admin\InternalEvaluationController::class, 'exportCsv'])->name('evaluations.export-csv');
    Route::get('/evaluations/export-pdf', [\App\Http\Controllers\Admin\InternalEvaluationController::class, 'exportBeritaAcaraPdf'])->name('evaluations.export-pdf');

    // Penjadwalan Sidang Magang (Sprint 4)
    Route::get('/defenses', [InternshipReportController::class, 'adminDefenses'])->name('defenses.index');
    Route::post('/defenses/{report}/schedule', [InternshipReportController::class, 'scheduleDefense'])->name('defenses.schedule');
    Route::post('/defenses/{report}/complete', [InternshipReportController::class, 'completeDefense'])->name('defenses.complete');

    // Manajemen Pengguna & Periode Magang
    Route::get('/users', [\App\Http\Controllers\Admin\AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [\App\Http\Controllers\Admin\AdminUserController::class, 'create'])->name('users.create');
    Route::post('/users', [\App\Http\Controllers\Admin\AdminUserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [\App\Http\Controllers\Admin\AdminUserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [\App\Http\Controllers\Admin\AdminUserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/toggle-active', [\App\Http\Controllers\Admin\AdminUserController::class, 'toggleActive'])->name('users.toggle-active');
    Route::post('/users/{user}/reset-password', [\App\Http\Controllers\Admin\AdminUserController::class, 'resetPassword'])->name('users.reset-password');

    Route::get('/periods', [\App\Http\Controllers\Admin\AdminPeriodController::class, 'index'])->name('periods.index');
    Route::post('/periods', [\App\Http\Controllers\Admin\AdminPeriodController::class, 'store'])->name('periods.store');
    Route::post('/periods/{period}/activate', [\App\Http\Controllers\Admin\AdminPeriodController::class, 'activate'])->name('periods.activate');
    Route::delete('/periods/{period}', [\App\Http\Controllers\Admin\AdminPeriodController::class, 'destroy'])->name('periods.destroy');

    // Audit Log & Pembatalan Magang
    Route::get('/audit-logs', [\App\Http\Controllers\Admin\AdminAuditLogController::class, 'index'])->name('audit-logs.index');
    Route::post('/applications/{application}/approve-cancel', [\App\Http\Controllers\ApplicationCancellationController::class, 'approveCancel'])->name('applications.approve-cancel');
    Route::post('/applications/{application}/reject-cancel', [\App\Http\Controllers\ApplicationCancellationController::class, 'rejectCancel'])->name('applications.reject-cancel');
});

// =========================================================================
// SPRINT 4: LAPORAN AKHIR MAGANG & PENDAFTARAN SIDANG (Mahasiswa)
// =========================================================================
Route::prefix('reports')->name('reports.')->middleware('auth')->group(function () {
    Route::get('/', [InternshipReportController::class, 'index'])->middleware('role:mahasiswa')->name('index');
    Route::post('/', [InternshipReportController::class, 'store'])->middleware('role:mahasiswa')->name('store');
    Route::get('/{report}/file', [InternshipReportController::class, 'downloadReport'])->name('download');
    Route::get('/{report}/repository', [InternshipReportController::class, 'repositoryPreview'])->name('repository');
    Route::post('/{report}/links', [InternshipReportController::class, 'updateLinks'])->name('links.update');
    Route::post('/{report}/register-defense', [InternshipReportController::class, 'registerDefense'])->middleware('role:mahasiswa')->name('register-defense');
});

// =========================================================================
// PORTAL TU (Tata Usaha)
// =========================================================================
Route::prefix('tu')->name('tu.')->middleware(['auth', 'role:tu,koordinator,kaprodi'])->group(function () {
    Route::get('/dashboard',           [TuController::class, 'dashboard'])->name('dashboard');
    Route::get('/students',            [TuController::class, 'students'])->name('students');
    Route::get('/students/{user}',     [TuController::class, 'studentDetail'])->name('students.show');
    Route::get('/student-detail/{user}', [TuController::class, 'studentDetail'])->name('student.detail');
    Route::get('/documents',           [TuController::class, 'documents'])->name('documents');
    Route::post('/documents/{document}/issue-cdc-letter', [TuController::class, 'issueCdcLetter'])->name('documents.issue-cdc-letter');
    Route::post('/documents/{document}/reject', [TuController::class, 'rejectDocument'])->name('documents.reject');
    Route::get('/applications',        [TuController::class, 'applications'])->name('applications');
    Route::get('/export-students-csv', [TuController::class, 'exportStudentsCsv'])->name('students.export-csv');
    Route::get('/export-csv',          [TuController::class, 'exportStudentsCsv'])->name('export-students-csv');
});

// =========================================================================
// PORTAL KAPRODI (Kepala Program Studi)
// =========================================================================
Route::prefix('kaprodi')->name('kaprodi.')->middleware(['auth', 'role:kaprodi'])->group(function () {
    Route::get('/dashboard',           [KaprodiController::class, 'dashboard'])->name('dashboard');
    Route::get('/academic-report',     [KaprodiController::class, 'academicReport'])->name('academic_report');
    Route::get('/academic-reports',    [KaprodiController::class, 'academicReport'])->name('academic-report');
    Route::get('/dpl-monitoring',      [KaprodiController::class, 'dplMonitoring'])->name('dpl_monitoring');
    Route::get('/dpls',                [KaprodiController::class, 'dplMonitoring'])->name('dpl-monitoring');
    Route::get('/company-analysis',    [KaprodiController::class, 'companyAnalysis'])->name('company_analysis');
    Route::get('/companies',           [KaprodiController::class, 'companyAnalysis'])->name('company-analysis');
    Route::get('/export-academic-pdf', [KaprodiController::class, 'exportAcademicPdf'])->name('export_pdf');
    Route::get('/export-pdf',          [KaprodiController::class, 'exportAcademicPdf'])->name('export-academic-pdf');
});


