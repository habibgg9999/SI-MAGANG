<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\User;
use App\Services\FileResponseService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TuController extends Controller
{
    /**
     * Cakupan Program Studi jika pengguna aktif adalah Kaprodi (TU/Koordinator melihat semua prodi).
     */
    private function kaprodiProdiScope(): ?string
    {
        $user = Auth::user();
        if ($user && $user->isKaprodi() && filled($user->prodi)) {
            return $user->prodi;
        }

        return null;
    }

    // ── Dashboard ───────────────────────────────────────────────────────────

    public function dashboard(): View
    {
        $prodiScope = $this->kaprodiProdiScope();

        $totalMahasiswa = User::where('role', 'mahasiswa')
            ->when($prodiScope, fn ($q) => $q->matchesProdi($prodiScope))
            ->count();

        $totalDokumenMasuk = InitialStudentDocument::forPrimaryApplicants()
            ->when($prodiScope, fn ($q) => $q->whereHas('user', fn ($u) => $u->matchesProdi($prodiScope)))
            ->whereIn('status', [
                InitialStudentDocument::STATUS_SUBMITTED,
                InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR,
                InitialStudentDocument::STATUS_APPROVED_CDC,
            ])->count();

        $dokumenPending = InitialStudentDocument::forPrimaryApplicants()
            ->when($prodiScope, fn ($q) => $q->whereHas('user', fn ($u) => $u->matchesProdi($prodiScope)))
            ->where('status', InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR)
            ->whereNull('tu_letter_issued_at')
            ->count();

        $totalInstansiAktif = Company::where('is_active', true)->where('is_approved', true)->count();

        // Hitung surat pengantar TU yang benar-benar telah diterbitkan TU (bukan hanya status approved_cdc)
        $mahasiswaSuratPengantar = InitialStudentDocument::forPrimaryApplicants()
            ->when($prodiScope, fn ($q) => $q->whereHas('user', fn ($u) => $u->matchesProdi($prodiScope)))
            ->whereNotNull('tu_letter_issued_at')
            ->count();

        $nilaiLengkap = InternshipEvaluation::whereNotNull('mentor_final_score')
            ->whereNotNull('dpl_final_score')
            ->when($prodiScope, fn ($q) => $q->whereHas('student', fn ($u) => $u->matchesProdi($prodiScope)))
            ->count();

        $stats = compact(
            'totalMahasiswa',
            'totalDokumenMasuk',
            'dokumenPending',
            'totalInstansiAktif',
            'mahasiswaSuratPengantar',
            'nilaiLengkap'
        );

        $pendingTuDocuments = InitialStudentDocument::forPrimaryApplicants()
            ->when($prodiScope, fn ($q) => $q->whereHas('user', fn ($u) => $u->matchesProdi($prodiScope)))
            ->with(['user', 'application.company'])
            ->where('status', InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR)
            ->whereNull('tu_letter_issued_at')
            ->latest()
            ->take(10)
            ->get();

        $recentDocuments = InitialStudentDocument::forPrimaryApplicants()
            ->when($prodiScope, fn ($q) => $q->whereHas('user', fn ($u) => $u->matchesProdi($prodiScope)))
            ->with(['user', 'application.company'])
            ->where('status', '!=', InitialStudentDocument::STATUS_DRAFT)
            ->orderByRaw('CASE WHEN tu_letter_path IS NOT NULL OR introduction_letter_path IS NOT NULL THEN 0 ELSE 1 END')
            ->latest('updated_at')
            ->latest('id')
            ->take(20)
            ->get();

        $recentApplications = InternshipApplication::with(['group.leader', 'company'])
            ->when($prodiScope, fn ($q) => $q->whereHas('group.activeUsers', fn ($u) => $u->matchesProdi($prodiScope)))
            ->latest()
            ->take(10)
            ->get();

        return view('tu.dashboard', compact('stats', 'pendingTuDocuments', 'recentDocuments', 'recentApplications'));
    }

    // ── Students ─────────────────────────────────────────────────────────────

    public function students(Request $request): View
    {
        $prodiScope = $this->kaprodiProdiScope();

        $query = User::where('role', 'mahasiswa')
            ->when($prodiScope, fn ($q) => $q->matchesProdi($prodiScope))
            ->with(['initialDocument', 'activeGroups.latestApplication.company']);

        // Search by name or NIM
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nim', 'like', "%{$search}%");
            });
        }

        // Filter by document status
        if ($docStatus = $request->input('doc_status')) {
            $query->whereHas('initialDocument', fn ($q) => $q->where('status', $docStatus));
        }

        $students = $query->orderBy('name')->paginate(20)->withQueryString();

        $docStatuses = [
            InitialStudentDocument::STATUS_DRAFT                => 'Draft',
            InitialStudentDocument::STATUS_SUBMITTED            => 'Menunggu Verifikasi',
            InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR => 'Terverifikasi Koordinator',
            InitialStudentDocument::STATUS_APPROVED_CDC         => 'Disetujui CDC',
            InitialStudentDocument::STATUS_REJECTED             => 'Ditolak',
        ];

        return view('tu.students', compact('students', 'docStatuses'));
    }

    // ── Student Detail ───────────────────────────────────────────────────────

    public function studentDetail(User $user): View
    {
        abort_if($user->role !== 'mahasiswa', 404);

        $prodiScope = $this->kaprodiProdiScope();
        if ($prodiScope && !User::matchesProdi($user->prodi, $prodiScope)) {
            abort(403, 'Anda hanya dapat mengakses data mahasiswa dari Program Studi Anda.');
        }

        $user->load([
            'initialDocument',
            'activeGroups.latestApplication.company',
            'activeGroups.latestApplication.dpl',
            'activeGroups.latestApplication.mentor',
            'internshipEvaluations',
        ]);

        $logbookCount = $user->logbooks()->count();

        $latestApplication = $user->activeGroups
            ->map(fn ($g) => $g->latestApplication)
            ->filter()
            ->first();

        $evaluation = $user->internshipEvaluations()->latest()->first();

        return view('tu.student_detail', compact('user', 'logbookCount', 'latestApplication', 'evaluation'));
    }

    // ── Documents ────────────────────────────────────────────────────────────

    public function documents(Request $request): View
    {
        $prodiScope = $this->kaprodiProdiScope();

        $query = InitialStudentDocument::forPrimaryApplicants()
            ->when($prodiScope, fn ($q) => $q->whereHas('user', fn ($u) => $u->matchesProdi($prodiScope)))
            ->with(['user', 'application.company']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->input('search')) {
            $query->whereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('nim', 'like', "%{$search}%"));
        }

        $documents = $query->orderByRaw('CASE WHEN tu_letter_path IS NOT NULL OR introduction_letter_path IS NOT NULL THEN 0 ELSE 1 END')
            ->latest('updated_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $docStatuses = [
            InitialStudentDocument::STATUS_DRAFT                => 'Draft',
            InitialStudentDocument::STATUS_SUBMITTED            => 'Menunggu Verifikasi',
            InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR => 'Terverifikasi Koordinator',
            InitialStudentDocument::STATUS_APPROVED_CDC         => 'Disetujui CDC',
            InitialStudentDocument::STATUS_REJECTED             => 'Ditolak',
        ];

        return view('tu.documents', compact('documents', 'docStatuses'));
    }

    /**
     * [ADMIN TU] Membuat Surat Pengantar ke CDC untuk berkas yang telah lulus Koordinator.
     */
    public function issueCdcLetter(InitialStudentDocument $document): \Illuminate\Http\RedirectResponse
    {
        if (!in_array(Auth::user()->role, ['tu', 'koordinator'], true)) {
            abort(403);
        }

        $errorMessage = null;
        $student = null;
        $activeGroup = null;
        $companyName = null;

        DB::transaction(function () use ($document, &$errorMessage, &$student, &$activeGroup, &$companyName): void {
            $lockedDoc = InitialStudentDocument::where('id', $document->id)->lockForUpdate()->firstOrFail();

            if ($lockedDoc->status !== InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR) {
                $errorMessage = 'Surat Pengantar ke CDC hanya bisa dibuat untuk berkas yang telah diverifikasi Koordinator.';
                return;
            }

            if ($lockedDoc->tu_letter_issued_at !== null) {
                $errorMessage = 'Surat Pengantar TU ke CDC untuk berkas ini sudah pernah diterbitkan sebelumnya.';
                return;
            }

            $student = $lockedDoc->user;
            if (!$student) {
                $errorMessage = 'Data mahasiswa pemilik berkas tidak ditemukan.';
                return;
            }

            $activeGroup = $student->currentActiveGroup();
            if ($activeGroup && (int) $activeGroup->leader_id !== (int) $student->id) {
                $errorMessage = 'Surat Pengantar TU hanya dapat diterbitkan untuk berkas pengaju utama / Ketua Kelompok.';
                return;
            }

            $activeApp = $lockedDoc->application ?: $activeGroup?->pendingApplication();
            if (!$activeApp || $activeApp->status !== 'menunggu' || !$activeApp->company) {
                $errorMessage = 'Surat Pengantar TU ke CDC tidak dapat diterbitkan karena mahasiswa belum memiliki pengajuan instansi magang aktif (status Menunggu).';
                return;
            }

            $groupMembers = $activeGroup
                ? $activeGroup->activeMembers()->with('user')->get()->pluck('user')->filter()
                    ->sortByDesc(fn ($member) => (int) $member->id === (int) $student->id)
                    ->values()
                : collect([$student])->filter()->values();
            $companyName = $activeApp->company->name;

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.surat_pengantar_cdc', [
                'student'      => $student,
                'document'     => $lockedDoc,
                'groupMembers' => $groupMembers,
                'companyName'  => $companyName,
                'issuedAt'     => now()->translatedFormat('d F Y'),
                'issuedBy'     => Auth::user()->name,
            ])->setPaper('a4', 'portrait');

            $safeNim     = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($student->nim ?? $student->id)) ?: (string) $student->id;
            $filename    = "surat-pengantar-cdc-{$safeNim}-app-{$activeApp->id}-" . now()->format('YmdHis') . '.pdf';
            $storagePath = "tu-letters/{$student->id}/{$filename}";

            if ($lockedDoc->tu_letter_path && $lockedDoc->tu_letter_path !== $storagePath) {
                FileResponseService::safeDelete($lockedDoc->tu_letter_path);
            }

            \Illuminate\Support\Facades\Storage::disk('local')->put($storagePath, $pdf->output());

            $lockedDoc->application_id = $activeApp->id;
            $lockedDoc->tu_letter_path = $storagePath;
            $lockedDoc->tu_letter_issued_at = now();
            $lockedDoc->save();
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        // Kirim notifikasi ke pemilik berkas serta seluruh anggota aktif kelompoknya
        $recipientIds = collect([$student->id]);
        if ($activeGroup) {
            $memberIds = $activeGroup->activeMembers()->pluck('user_id');
            $recipientIds = $recipientIds->merge($memberIds);
        }

        $recipientIds->filter()->unique()->each(function ($recipientId) use ($companyName) {
            \App\Models\AppNotification::notifyUser(
                (int) $recipientId,
                'Surat Pengantar TU Dikirim ke CDC',
                "Surat Pengantar TU ke CDC untuk pengajuan ke {$companyName} sudah diterbitkan dan dikirim ke CDC. Saat ini berkas Anda sedang menunggu verifikasi dan penerbitan Surat Permohonan Magang dari CDC.",
                'info',
                route('documents.upload')
            );
        });

        User::where('role', 'cdc')->pluck('id')->each(function ($cdcId) use ($student, $companyName) {
            \App\Models\AppNotification::notifyUser(
                $cdcId,
                'Proposal & Surat Pengantar TU Masuk',
                "TU mengirim Surat Pengantar untuk {$student->name} ({$companyName}). Silakan periksa ulang proposal dan terbitkan Surat Permohonan Magang.",
                'info',
                route('cdc.dashboard')
            );
        });

        return back()->with('success', "Surat Pengantar ke CDC untuk {$student->name} berhasil diterbitkan, dikirim ke CDC, dan notifikasi telah dikirim ke mahasiswa.");
    }

    /**
     * [ADMIN TU] Tolak / kembalikan berkas yang belum diterbitkan Surat Pengantar TU bila ada kekurangan administratif.
     */
    public function rejectDocument(Request $request, InitialStudentDocument $document): \Illuminate\Http\RedirectResponse
    {
        if (!in_array(Auth::user()->role, ['tu', 'koordinator'], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'rejection_note' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'rejection_note.required' => 'Alasan pengembalian berkas wajib diisi.',
            'rejection_note.min'      => 'Alasan pengembalian minimal 3 karakter.',
        ]);

        $errorMessage = null;
        $student = null;

        DB::transaction(function () use ($document, $validated, &$errorMessage, &$student): void {
            $lockedDoc = InitialStudentDocument::where('id', $document->id)->lockForUpdate()->firstOrFail();

            if ($lockedDoc->status !== InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR || $lockedDoc->tu_letter_issued_at !== null) {
                $errorMessage = 'Admin TU hanya dapat mengembalikan berkas yang berstatus Terverifikasi Koordinator dan belum diterbitkan Surat Pengantar TU.';
                return;
            }

            $lockedDoc->clearIssuedLetters();
            $lockedDoc->status = InitialStudentDocument::STATUS_REJECTED;
            $lockedDoc->rejection_note = '[TU] ' . $validated['rejection_note'];
            $lockedDoc->save();

            $student = $lockedDoc->user;
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        $activeGroup = $student?->currentActiveGroup();
        $recipientIds = collect([$document->user_id]);
        if ($activeGroup) {
            $recipientIds = $recipientIds->merge($activeGroup->activeMembers()->pluck('user_id'));
        }
        $recipientIds->filter()->unique()->each(function ($recipientId) use ($validated) {
            \App\Models\AppNotification::notifyUser(
                (int) $recipientId,
                'Revisi Administrasi dari Admin TU',
                "Admin Tata Usaha (TU) mengembalikan berkas untuk revisi: {$validated['rejection_note']}.",
                'warning',
                route('documents.upload')
            );
        });

        $studentName = $student?->name ?? 'Mahasiswa';
        User::where('role', 'koordinator')->pluck('id')->each(function ($coordId) use ($studentName, $validated) {
            \App\Models\AppNotification::notifyUser(
                $coordId,
                'Berkas Dikembalikan Admin TU',
                "Admin TU mengembalikan berkas {$studentName} ke tahap revisi. Alasan: {$validated['rejection_note']}",
                'warning',
                route('admin.dashboard')
            );
        });

        return back()->with('success', "Berkas {$studentName} dikembalikan oleh Admin TU untuk revisi.");
    }

    public function downloadCdcLetter(InitialStudentDocument $document): mixed
    {
        $user = Auth::user();
        if (!$document->isAccessibleBy($user, ['tu', 'cdc', 'koordinator', 'kaprodi'])) {
            abort(403);
        }

        if (!$document->tu_letter_path) {
            return back()->with('error', 'File Surat Pengantar TU belum tersedia.');
        }

        $nim = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($document->student?->nim ?? $document->user_id)) ?: (string) $document->user_id;

        return FileResponseService::streamFile($document->tu_letter_path, "Surat_Pengantar_TU_{$nim}")
            ?? back()->with('error', 'File Surat Pengantar TU belum tersedia.');
    }

    // ── Applications ─────────────────────────────────────────────────────────

    public function applications(Request $request): View
    {
        $prodiScope = $this->kaprodiProdiScope();

        $query = InternshipApplication::with([
            'group.leader',
            'group.activeMembers.user',
            'company',
            'dpl',
            'mentor',
        ])->when($prodiScope, fn ($q) => $q->whereHas('group.activeUsers', fn ($u) => $u->matchesProdi($prodiScope)));

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('group', fn ($sub) => $sub->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('group.leader', fn ($sub) => $sub->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('company', fn ($sub) => $sub->where('name', 'like', "%{$search}%"));
            });
        }

        $applications = $query->latest()->paginate(15)->withQueryString();

        $appStatuses = [
            'menunggu'   => 'Menunggu',
            'diterima'   => 'Diterima',
            'selesai'    => 'Selesai',
            'ditolak'    => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
        ];

        return view('tu.applications', compact('applications', 'appStatuses'));
    }

    // ── Export CSV ───────────────────────────────────────────────────────────

    public function exportStudentsCsv(Request $request): StreamedResponse
    {
        $prodiScope = $this->kaprodiProdiScope();

        $query = User::where('role', 'mahasiswa')
            ->when($prodiScope, fn ($q) => $q->matchesProdi($prodiScope))
            ->with([
                'initialDocument',
                'activeGroups.latestApplication.company',
                'activeGroups.latestApplication.dpl',
                'activeGroups.latestApplication.mentor',
                'internshipEvaluations' => fn ($q) => $q->latest('id'),
            ]);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nim', 'like', "%{$search}%");
            });
        }

        if ($docStatus = $request->input('doc_status')) {
            $query->whereHas('initialDocument', fn ($q) => $q->where('status', $docStatus));
        }

        $students = $query->orderBy('name')->get();

        $filename = 'rekap-mahasiswa-magang-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($students) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM
            fwrite($handle, "\xEF\xBB\xBF");

            // Header (tanpa kolom SKS Lulus karena kelayakan hanya minimal Semester 5)
            fputcsv($handle, [
                'No', 'NIM', 'Nama', 'Email', 'Prodi', 'Angkatan', 'Semester',
                'IPK', 'Status Dokumen', 'Status Magang',
                'Instansi', 'DPL', 'Mentor', 'Nilai Akhir', 'Huruf Mutu',
            ]);

            foreach ($students as $i => $student) {
                $doc     = $student->initialDocument;
                $group   = $student->activeGroups->first();
                $app     = $group?->latestApplication;
                $eval    = $student->internshipEvaluations->first();

                fputcsv($handle, \App\Helpers\ExportSanitizer::row([
                    $i + 1,
                    $student->nim ?? '-',
                    $student->name,
                    $student->email,
                    $student->prodi ?? '-',
                    $student->angkatan ?? '-',
                    $student->semester ?? '-',
                    $student->ipk ?? '-',
                    $doc?->status_label ?? 'Belum Upload',
                    $app?->status ?? 'Belum Mendaftar',
                    $app?->company?->name ?? '-',
                    $app?->dpl?->name ?? 'Belum Ditugaskan',
                    $app?->mentor?->name ?? 'Belum Ditugaskan',
                    $eval && $eval->final_combined_score !== null ? number_format($eval->final_combined_score, 2) : '-',
                    $eval?->grade_letter ?? '-',
                ]));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
