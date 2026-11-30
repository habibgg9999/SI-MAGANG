<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CDCController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DailyLogbookController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentPrintController;
use App\Http\Controllers\DPLEvaluationController;
use App\Http\Controllers\EmergencyComplaintController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\InternshipReportController;
use App\Http\Controllers\LoaSubmissionController;
use App\Http\Controllers\MentorEvaluationController;
use App\Http\Controllers\StudentDocumentController;
use App\Http\Controllers\TuController;
use App\Http\Controllers\KaprodiController;
use Illuminate\Support\Facades\Route;

// Redirect root to radar instansi (Publik)
Route::get('/', [CompanyController::class, 'index'])->name('home');

// =========================================================================
// AUTENTIKASI PENGGUNA (Login, Register, Logout, Profile)
// =========================================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profile', [AuthController::class, 'showProfile'])->name('profile.show');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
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
        ->middleware(['auth', 'idempotent', 'throttle:application-submission'])
        ->name('apply');
});

// Manajemen Kelompok & Anggota (Modul 3)
Route::prefix('groups')->name('groups.')->group(function () {
    Route::get('/', [GroupController::class, 'index'])->name('index');
    Route::get('/create', [GroupController::class, 'create'])->middleware('auth')->name('create');
    Route::post('/', [GroupController::class, 'store'])
        ->middleware(['auth', 'throttle:group-creation'])
        ->name('store');
    Route::get('/{group}', [GroupController::class, 'show'])->name('show');
    Route::post('/{group}/members', [GroupController::class, 'addMember'])->middleware('auth')->name('members.add');
    Route::delete('/{group}/members/{user}', [GroupController::class, 'removeMember'])->middleware('auth')->name('members.remove');
    Route::post('/{group}/join', [GroupController::class, 'join'])->middleware('auth')->name('join');
    Route::post('/{group}/toggle-open', [GroupController::class, 'toggleOpen'])->middleware('auth')->name('toggle-open');
});

// Manajemen Pengajuan Magang & Update Status (Modul 3)
Route::prefix('applications')->name('applications.')->group(function () {
    Route::post('/', [ApplicationController::class, 'store'])
        ->middleware(['auth', 'idempotent', 'throttle:application-submission'])
        ->name('store');
    Route::patch('/{application}/status', [ApplicationController::class, 'updateStatus'])
        ->middleware(['auth', 'idempotent'])
        ->name('update-status');
});

// Forum Pencarian Tim / Matchmaking & WhatsApp Link (Modul 4)
Route::prefix('forum')->name('forum.')->group(function () {
    Route::get('/', [ForumController::class, 'index'])->name('index');
    Route::get('/create', [ForumController::class, 'create'])->middleware('auth')->name('create');
    Route::post('/', [ForumController::class, 'store'])
        ->middleware(['auth', 'throttle:forum-post'])
        ->name('store');
    Route::patch('/{post}/toggle', [ForumController::class, 'toggleFulfilled'])->middleware('auth')->name('toggle');
    Route::delete('/{post}', [ForumController::class, 'destroy'])->middleware('auth')->name('destroy');
});

// Modul 5: Dashboard Koordinator (Admin Kampus)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'koordinator'])->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\AdminCoordinatorController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard', [\App\Http\Controllers\Admin\AdminCoordinatorController::class, 'dashboard']);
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

    // LOA Approval & Mentor Binding
    Route::post('/applications/{application}/approve-loa', [LoaSubmissionController::class, 'approveLoa'])->name('applications.approve-loa');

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
    Route::get('/upload', [StudentDocumentController::class, 'showUploadForm'])->name('upload');
    Route::post('/upload', [StudentDocumentController::class, 'upload']);
    Route::post('/submit', [StudentDocumentController::class, 'submit'])->name('submit');
    Route::get('/{document}/download-letter', [CDCController::class, 'downloadLetter'])->name('letter.download');
});

// Portal CDC
Route::prefix('cdc')->name('cdc.')->middleware(['auth', 'role:cdc,koordinator'])->group(function () {
    Route::get('/dashboard', [CDCController::class, 'dashboard'])->name('dashboard');
    Route::post('/documents/{document}/issue-letter', [CDCController::class, 'issueIntroductionLetter'])->name('issue-letter');
    Route::get('/documents/{document}/download-letter', [CDCController::class, 'downloadLetter'])->name('download-letter');
});

// LOA Upload (Mahasiswa)
Route::prefix('applications')->name('applications.')->middleware('auth')->group(function () {
    Route::get('/{application}/upload-loa', [LoaSubmissionController::class, 'showLoaForm'])->name('loa.form');
    Route::post('/{application}/upload-loa', [LoaSubmissionController::class, 'uploadLoa'])->name('loa.upload');
});

// Verifikasi QR Publik
Route::get('/verify-letter/{code}', [CDCController::class, 'verifyLetter'])->name('letters.verify');


// =========================================================================
// SPRINT 3: LOGBOOK, EVALUASI, PORTAL MENTOR & DPL, EMERGENCY
// =========================================================================

// E-Logbook Mahasiswa
Route::prefix('logbook')->name('logbook.')->middleware('auth')->group(function () {
    Route::get('/', [DailyLogbookController::class, 'index'])->name('index');
    Route::post('/', [DailyLogbookController::class, 'store'])->name('store');
    Route::delete('/{logbook}', [DailyLogbookController::class, 'destroy'])->name('destroy');
    Route::get('/applications/{application}/export-pdf', [DailyLogbookController::class, 'exportPdf'])->name('export-pdf');
});

// Emergency Complaints (Mahasiswa)
Route::prefix('emergency')->name('emergency.')->middleware('auth')->group(function () {
    Route::get('/create', [EmergencyComplaintController::class, 'create'])->name('create');
    Route::post('/', [EmergencyComplaintController::class, 'store'])->name('store');
});

// Portal Mentor Mitra
Route::prefix('mentor')->name('mentor.')->middleware(['auth', 'role:mentor_mitra'])->group(function () {
    Route::get('/dashboard', [MentorEvaluationController::class, 'dashboard'])->name('dashboard');
    Route::get('/applications/{application}/students/{student}/evaluate', [MentorEvaluationController::class, 'showEvaluationForm'])->name('evaluate');
    Route::post('/applications/{application}/students/{student}/evaluate', [MentorEvaluationController::class, 'submitEvaluation'])->name('evaluate.submit');
    Route::post('/logbooks/{logbook}/acknowledge', [MentorEvaluationController::class, 'acknowledgeLogbook'])->name('logbook.acknowledge');
    Route::post('/reports/{report}/review', [InternshipReportController::class, 'mentorReview'])->name('reports.review');
});

// Portal DPL
Route::prefix('dpl')->name('dpl.')->middleware(['auth', 'role:dpl'])->group(function () {
    Route::get('/dashboard', [DPLEvaluationController::class, 'dashboard'])->name('dashboard');
    Route::get('/applications/{application}/students/{student}/evaluate', [DPLEvaluationController::class, 'showEvaluationForm'])->name('evaluate');
    Route::post('/applications/{application}/students/{student}/evaluate', [DPLEvaluationController::class, 'submitEvaluation'])->name('evaluate.submit');
    Route::post('/reports/{report}/review', [InternshipReportController::class, 'dplReview'])->name('reports.review');
});

// Admin: Emergency & Evaluations (Koordinator Only)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:koordinator,admin'])->group(function () {
    Route::get('/emergencies', [EmergencyComplaintController::class, 'adminIndex'])->name('emergencies.index');
    Route::post('/emergencies/{complaint}/respond', [EmergencyComplaintController::class, 'respond'])->name('emergencies.respond');
    Route::get('/evaluations', [\App\Http\Controllers\Admin\InternalEvaluationController::class, 'index'])->name('evaluations.index');
    Route::get('/evaluations/export-excel', [\App\Http\Controllers\Admin\InternalEvaluationController::class, 'exportExcel'])->name('evaluations.export-excel');
    Route::get('/evaluations/export-csv', [\App\Http\Controllers\Admin\InternalEvaluationController::class, 'exportCsv'])->name('evaluations.export-csv');
    Route::get('/evaluations/export-pdf', [\App\Http\Controllers\Admin\InternalEvaluationController::class, 'exportBeritaAcaraPdf'])->name('evaluations.export-pdf');

    // Penjadwalan Sidang Magang (Sprint 4)
    Route::get('/defenses', [InternshipReportController::class, 'adminDefenses'])->name('defenses.index');
    Route::post('/defenses/{report}/schedule', [InternshipReportController::class, 'scheduleDefense'])->name('defenses.schedule');

    // Print dokumen resmi PDF (QR SVG, anti-crash Dompdf)
    Route::get('/documents/{document}/print-surat-pengantar', [DocumentPrintController::class, 'suratPengantar'])->name('documents.print.surat-pengantar');
    Route::get('/applications/{application}/print-surat-tugas-dpl', [DocumentPrintController::class, 'suratTugasDpl'])->name('applications.print.surat-tugas-dpl');
});

// =========================================================================
// SPRINT 4: LAPORAN AKHIR MAGANG & PENDAFTARAN SIDANG (Mahasiswa)
// =========================================================================
Route::prefix('reports')->name('reports.')->middleware('auth')->group(function () {
    Route::get('/', [InternshipReportController::class, 'index'])->name('index');
    Route::post('/', [InternshipReportController::class, 'store'])->name('store');
    Route::post('/{report}/register-defense', [InternshipReportController::class, 'registerDefense'])->name('register-defense');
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


