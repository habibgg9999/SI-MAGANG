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
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TuController extends Controller
{
    // ── Dashboard ───────────────────────────────────────────────────────────

    public function dashboard(): View
    {
        $totalMahasiswa = User::where('role', 'mahasiswa')->count();

        $totalDokumenMasuk = InitialStudentDocument::whereIn('status', [
            InitialStudentDocument::STATUS_SUBMITTED,
            InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR,
            InitialStudentDocument::STATUS_APPROVED_CDC,
        ])->count();

        $dokumenPending = InitialStudentDocument::where('status', InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR)
            ->whereNull('tu_letter_issued_at')
            ->count();

        $totalInstansiAktif = Company::where('is_active', true)->where('is_approved', true)->count();

        $mahasiswaSuratPengantar = InitialStudentDocument::where('status', InitialStudentDocument::STATUS_APPROVED_CDC)->count();

        $nilaiLengkap = InternshipEvaluation::whereNotNull('mentor_final_score')
            ->whereNotNull('dpl_final_score')
            ->count();

        $stats = compact(
            'totalMahasiswa',
            'totalDokumenMasuk',
            'dokumenPending',
            'totalInstansiAktif',
            'mahasiswaSuratPengantar',
            'nilaiLengkap'
        );

        $pendingTuDocuments = InitialStudentDocument::with('user')
            ->where('status', InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR)
            ->whereNull('tu_letter_issued_at')
            ->latest()
            ->take(10)
            ->get();

        $recentDocuments = InitialStudentDocument::with('user')
            ->where('status', '!=', InitialStudentDocument::STATUS_DRAFT)
            ->orderByRaw('CASE WHEN tu_letter_path IS NOT NULL OR introduction_letter_path IS NOT NULL THEN 0 ELSE 1 END')
            ->latest('updated_at')
            ->latest('id')
            ->take(20)
            ->get();

        $recentApplications = InternshipApplication::with(['group.leader', 'company'])
            ->latest()
            ->take(10)
            ->get();

        return view('tu.dashboard', compact('stats', 'pendingTuDocuments', 'recentDocuments', 'recentApplications'));
    }

    // ── Students ─────────────────────────────────────────────────────────────

    public function students(Request $request): View
    {
        $query = User::where('role', 'mahasiswa')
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
        $query = InitialStudentDocument::with('user');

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
        if (!in_array(Auth::user()->role, ['tu', 'koordinator'])) {
            abort(403);
        }

        if ($document->status !== InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR) {
            return back()->with('error', 'Surat Pengantar ke CDC hanya bisa dibuat untuk berkas yang telah diverifikasi Koordinator.');
        }

        $student = $document->user;
        if (!$student) {
            return back()->with('error', 'Data mahasiswa pemilik berkas tidak ditemukan.');
        }

        $activeGroup = $student->currentActiveGroup();
        $groupMembers = $activeGroup
            ? $activeGroup->activeMembers()->with('user')->get()->pluck('user')->filter()
                ->sortByDesc(fn ($member) => (int) $member->id === (int) $student->id)
                ->values()
            : collect([$student])->filter()->values();
        $companyName = $activeGroup?->latestApplication?->company?->name ?? 'Instansi Tujuan';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.surat_pengantar_cdc', [
            'student'      => $student,
            'document'     => $document,
            'groupMembers' => $groupMembers,
            'companyName'  => $companyName,
            'issuedAt'     => now()->translatedFormat('d F Y'),
            'issuedBy'     => Auth::user()->name,
        ])->setPaper('a4', 'portrait');

        $safeNim     = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($student->nim ?? $student->id)) ?: (string) $student->id;
        $filename    = "surat-pengantar-cdc-{$safeNim}-" . now()->format('YmdHis') . '.pdf';
        $storagePath = "tu-letters/{$student->id}/{$filename}";

        if ($document->tu_letter_path && $document->tu_letter_path !== $storagePath) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete($document->tu_letter_path);
            \Illuminate\Support\Facades\Storage::disk('public')->delete($document->tu_letter_path);
        }

        \Illuminate\Support\Facades\Storage::disk('local')->put($storagePath, $pdf->output());

        $document->tu_letter_path = $storagePath;
        $document->tu_letter_issued_at = now();
        $document->save();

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
        $query = InternshipApplication::with([
            'group.leader',
            'group.activeMembers.user',
            'company',
            'dpl',
            'mentor',
        ]);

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

    public function exportStudentsCsv(): StreamedResponse
    {
        $students = User::where('role', 'mahasiswa')
            ->with([
                'initialDocument',
                'activeGroups.latestApplication.company',
                'activeGroups.latestApplication.dpl',
                'activeGroups.latestApplication.mentor',
                'internshipEvaluations',
            ])
            ->orderBy('name')
            ->get();

        $filename = 'rekap-mahasiswa-magang-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($students) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM
            fwrite($handle, "\xEF\xBB\xBF");

            // Header
            fputcsv($handle, [
                'No', 'NIM', 'Nama', 'Email', 'Prodi', 'Angkatan', 'Semester',
                'SKS Lulus', 'IPK', 'Status Dokumen', 'Status Magang',
                'Instansi', 'DPL', 'Mentor', 'Nilai Akhir', 'Huruf Mutu',
            ]);

            foreach ($students as $i => $student) {
                $doc     = $student->initialDocument;
                $group   = $student->activeGroups->first();
                $app     = $group?->latestApplication;
                $eval    = $student->internshipEvaluations()->latest()->first();

                fputcsv($handle, [
                    $i + 1,
                    $student->nim ?? '-',
                    $student->name,
                    $student->email,
                    $student->prodi ?? '-',
                    $student->angkatan ?? '-',
                    $student->semester ?? '-',
                    $student->sks_lulus ?? '-',
                    $student->ipk ?? '-',
                    $doc?->status_label ?? 'Belum Upload',
                    $app?->status ?? 'Belum Mendaftar',
                    $app?->company?->name ?? '-',
                    $app?->dpl?->name ?? 'Belum Ditugaskan',
                    $app?->mentor?->name ?? 'Belum Ditugaskan',
                    $eval?->final_combined_score ?? '-',
                    $eval?->grade_letter ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
