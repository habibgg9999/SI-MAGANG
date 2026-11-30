<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\User;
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

        $dokumenPending = InitialStudentDocument::where('status', InitialStudentDocument::STATUS_SUBMITTED)->count();

        $totalInstansiAktif = Company::count();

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

        $recentDocuments = InitialStudentDocument::with('user')
            ->latest()
            ->take(10)
            ->get();

        $recentApplications = InternshipApplication::with(['group.leader', 'company'])
            ->latest()
            ->take(10)
            ->get();

        return view('tu.dashboard', compact('stats', 'recentDocuments', 'recentApplications'));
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

        $documents = $query->latest()->paginate(15)->withQueryString();

        $docStatuses = [
            InitialStudentDocument::STATUS_DRAFT                => 'Draft',
            InitialStudentDocument::STATUS_SUBMITTED            => 'Menunggu Verifikasi',
            InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR => 'Terverifikasi Koordinator',
            InitialStudentDocument::STATUS_APPROVED_CDC         => 'Disetujui CDC',
            InitialStudentDocument::STATUS_REJECTED             => 'Ditolak',
        ];

        return view('tu.documents', compact('documents', 'docStatuses'));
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
            $query->whereHas('group.leader', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('company', fn ($q) => $q->where('name', 'like', "%{$search}%"));
        }

        $applications = $query->latest()->paginate(15)->withQueryString();

        $appStatuses = [
            'menunggu'   => 'Menunggu',
            'diterima'   => 'Diterima',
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
