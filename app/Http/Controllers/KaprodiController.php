<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\DailyLogbook;
use App\Models\DocumentVerification;
use App\Models\Group;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\User;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KaprodiController extends Controller
{
    // ── Dashboard ──────────────────────────────────────────────────────────

    public function dashboard()
    {
        // ── Statistik Eksekutif (ter-scope ketat ke prodi Kaprodi jika tersedia) ────
        $kaprodiProdi   = Auth::user()?->prodi;
        $studentQuery   = User::where('role', 'mahasiswa')
            ->when(filled($kaprodiProdi), fn($q) => $q->matchesProdi($kaprodiProdi));
        $totalMahasiswa = (clone $studentQuery)->count();
        $totalDiterima  = \App\Models\GroupMember::where('status', 'aktif')
            ->when(filled($kaprodiProdi), fn($q) => $q->whereHas('user', fn($u) => $u->matchesProdi($kaprodiProdi)))
            ->whereHas('group', function ($g) {
                $g->where('is_active', true)
                    ->whereHas('applications', fn($a) => $a->whereIn('status', ['diterima', 'selesai']));
            })
            ->distinct('user_id')
            ->count('user_id');
        $placementRate  = $totalMahasiswa > 0
            ? round(($totalDiterima / $totalMahasiswa) * 100, 1)
            : 0;

        $avgIpk = User::where('role', 'mahasiswa')
            ->when(filled($kaprodiProdi), fn($q) => $q->matchesProdi($kaprodiProdi))
            ->whereHas('groupMembers', function ($q) {
                $q->where('status', 'aktif')
                  ->whereHas('group', function ($g) {
                      $g->where('is_active', true)
                        ->whereHas('applications', fn($a) => $a->whereIn('status', ['diterima', 'selesai']));
                  });
            })
            ->avg('ipk');

        $avgNilaiAkhir = InternshipEvaluation::whereNotNull('final_combined_score')
            ->when(filled($kaprodiProdi), fn($q) => $q->whereHas('student', fn($s) => $s->matchesProdi($kaprodiProdi)))
            ->avg('final_combined_score');

        $totalDplAktif = User::where('role', 'dpl')
            ->whereHas('supervisedApplications', function ($q) use ($kaprodiProdi) {
                $q->whereIn('status', ['diterima', 'selesai'])
                  ->when(filled($kaprodiProdi), fn($appQ) => $appQ->whereHas('group.activeUsers', fn($u) => $u->matchesProdi($kaprodiProdi)));
            })
            ->count();

        $totalInstansiMitra = Company::where('is_active', true)->where('is_approved', true)->count();

        // ── Distribusi Huruf Mutu ──────────────────────────────────────────
        $gradeLabels = ['A', 'AB', 'B', 'BC', 'C', 'D', 'E'];
        $gradeCounts = InternshipEvaluation::whereNotNull('grade_letter')
            ->when(filled($kaprodiProdi), fn($q) => $q->whereHas('student', fn($s) => $s->matchesProdi($kaprodiProdi)))
            ->select('grade_letter', DB::raw('count(*) as total'))
            ->groupBy('grade_letter')
            ->pluck('total', 'grade_letter')
            ->toArray();

        $gradeDistribution = [];
        $totalGraded       = array_sum($gradeCounts);
        foreach ($gradeLabels as $g) {
            $count = $gradeCounts[$g] ?? 0;
            $gradeDistribution[$g] = [
                'count'   => $count,
                'percent' => $totalGraded > 0 ? round(($count / $totalGraded) * 100, 1) : 0,
            ];
        }

        // ── DPL Monitoring (ringkas, 10 baris, hanya mahasiswa prodi Kaprodi) ──
        $dplList = User::where('role', 'dpl')
            ->with(['supervisedApplications' => function ($q) use ($kaprodiProdi) {
                $q->whereIn('status', ['diterima', 'selesai'])
                  ->when(filled($kaprodiProdi), fn($appQ) => $appQ->whereHas('group.activeUsers', fn($u) => $u->matchesProdi($kaprodiProdi)))
                  ->with([
                      'evaluations'       => fn($eq) => $eq->when(filled($kaprodiProdi), fn($s) => $s->whereHas('student', fn($u) => $u->matchesProdi($kaprodiProdi))),
                      'group.activeUsers' => fn($uq) => $uq->when(filled($kaprodiProdi), fn($u) => $u->matchesProdi($kaprodiProdi)),
                  ]);
            }])
            ->get()
            ->map(function ($dpl) {
                $apps = $dpl->supervisedApplications;
                $totalStudents = $apps->sum(fn($a) => $a->group?->activeUsers?->count() ?? 0);
                $scoredStudents = $apps->sum(function ($a) {
                    $activeIds = $a->group?->activeUsers?->pluck('id') ?? collect();
                    return $a->evaluations
                        ->whereIn('student_id', $activeIds)
                        ->whereNotNull('dpl_final_score')
                        ->count();
                });
                $avgDpl = $apps->flatMap(fn($a) => $a->evaluations)
                    ->whereNotNull('dpl_final_score')
                    ->avg('dpl_final_score');

                return [
                    'user'             => $dpl,
                    'active_bimbingan' => $totalStudents,
                    'scored'           => $scoredStudents,
                    'avg_dpl'          => $avgDpl !== null ? round((float) $avgDpl, 2) : null,
                ];
            })
            ->sortByDesc('active_bimbingan')
            ->take(10)
            ->values();

        // ── Alerts ────────────────────────────────────────────────────────
        $alertNoDpl = InternshipApplication::where('status', 'diterima')
            ->whereNull('dpl_id')
            ->when(filled($kaprodiProdi), fn($q) => $q->whereHas('group.activeUsers', fn($u) => $u->matchesProdi($kaprodiProdi)))
            ->with('group.activeUsers')
            ->get();

        $alertNoEvaluation = InternshipApplication::where('status', 'diterima')
            ->where('responded_at', '<=', Carbon::now()->subMonth())
            ->when(filled($kaprodiProdi), fn($q) => $q->whereHas('group.activeUsers', fn($u) => $u->matchesProdi($kaprodiProdi)))
            ->whereDoesntHave('evaluations')
            ->with('group.activeUsers', 'company')
            ->get();

        return view('kaprodi.dashboard', compact(
            'totalMahasiswa', 'placementRate', 'avgIpk', 'avgNilaiAkhir',
            'totalDplAktif', 'totalInstansiMitra',
            'gradeDistribution', 'dplList',
            'alertNoDpl', 'alertNoEvaluation'
        ));
    }

    // ── Academic Report ────────────────────────────────────────────────────

    public function academicReport(Request $request)
    {
        $angkatan     = $request->input('angkatan');
        $kaprodiProdi = Auth::user()?->prodi;
        // Kunci filter prodi ke prodi milik Kaprodi (mencegah bypass via ?prodi= kosong atau prodi lain)
        $prodi        = filled($kaprodiProdi) ? $kaprodiProdi : $request->input('prodi');

        // Ambil semua mahasiswa aktif dalam kelompok yang sudah diterima/selesai
        $query = User::where('role', 'mahasiswa')
            ->whereHas('groupMembers', function ($q) {
                $q->where('status', 'aktif')
                  ->whereHas('group', function ($g) {
                      $g->where('is_active', true)
                        ->whereHas('applications', fn($a) => $a->whereIn('status', ['diterima', 'selesai']));
                  });
            })
            ->with([
                'groupMembers' => fn($q) => $q->where('status', 'aktif'),
                'groupMembers.group.applications' => fn($q) => $q->whereIn('status', ['diterima', 'selesai'])
                    ->with('company', 'dpl', 'mentor', 'evaluations'),
            ]);

        if ($angkatan) {
            $query->where('angkatan', $angkatan);
        }
        if (filled($prodi)) {
            $query->matchesProdi($prodi);
        }

        $students = $query->orderBy('angkatan', 'desc')->orderBy('name')->paginate(20)->withQueryString();

        // Distribusi per angkatan (ter-scope ketat ke prodi Kaprodi & angkatan)
        $byAngkatan = InternshipEvaluation::whereNotNull('grade_letter')
            ->join('users', 'users.id', '=', 'internship_evaluations.student_id')
            ->when(filled($prodi), fn($q) => $q->whereHas('student', fn($s) => $s->matchesProdi($prodi)))
            ->when($angkatan, fn($q) => $q->where('users.angkatan', $angkatan))
            ->select('users.angkatan', 'internship_evaluations.grade_letter', DB::raw('count(*) as total'))
            ->groupBy('users.angkatan', 'internship_evaluations.grade_letter')
            ->orderBy('users.angkatan', 'desc')
            ->get()
            ->groupBy('angkatan');

        $angkatanOptions = User::where('role', 'mahasiswa')
            ->when(filled($prodi), fn($q) => $q->matchesProdi($prodi))
            ->whereNotNull('angkatan')
            ->distinct()->orderByDesc('angkatan')->pluck('angkatan');

        return view('kaprodi.academic_report', compact('students', 'byAngkatan', 'angkatanOptions', 'angkatan', 'prodi'));
    }

    // ── DPL Monitoring ────────────────────────────────────────────────────

    public function dplMonitoring()
    {
        $kaprodiProdi = Auth::user()?->prodi;

        $dpls = User::where('role', 'dpl')
            ->with([
                'supervisedApplications' => function ($q) use ($kaprodiProdi) {
                    $q->whereIn('status', ['diterima', 'selesai'])
                      ->when(filled($kaprodiProdi), fn($appQ) => $appQ->whereHas('group.activeUsers', fn($u) => $u->matchesProdi($kaprodiProdi)))
                      ->with([
                          'evaluations'       => fn($eq) => $eq->when(filled($kaprodiProdi), fn($s) => $s->whereHas('student', fn($u) => $u->matchesProdi($kaprodiProdi))),
                          'group.activeUsers' => fn($uq) => $uq->when(filled($kaprodiProdi), fn($u) => $u->matchesProdi($kaprodiProdi)),
                      ]);
                },
            ])
            ->get()
            ->map(function ($dpl) use ($kaprodiProdi) {
                $apps = $dpl->supervisedApplications;

                $scopedStudentIds = $apps->flatMap(fn($a) => $a->group?->activeUsers?->pluck('id') ?? collect())->unique()->values();
                $totalMahasiswa = $apps->sum(fn($a) => $a->group?->activeUsers?->count() ?? 0);
                $sudahDinilai   = $apps->sum(function ($a) {
                    $activeIds = $a->group?->activeUsers?->pluck('id') ?? collect();
                    return $a->evaluations
                        ->whereIn('student_id', $activeIds)
                        ->whereNotNull('dpl_final_score')
                        ->count();
                });

                $avgNilai = $apps->flatMap(fn($a) => $a->evaluations)
                    ->whereNotNull('dpl_final_score')
                    ->avg('dpl_final_score');

                // Logbook belum direspons khusus untuk mahasiswa prodi Kaprodi di bimbingan DPL ini
                $appIds = $apps->pluck('id');
                $logbookPending = ($appIds->isEmpty() || (filled($kaprodiProdi) && $scopedStudentIds->isEmpty()))
                    ? 0
                    : DailyLogbook::whereIn('application_id', $appIds)
                        ->when(filled($kaprodiProdi), fn($lq) => $lq->whereIn('user_id', $scopedStudentIds))
                        ->where('is_acknowledged', false)
                        ->count();

                return [
                    'user'            => $dpl,
                    'total_bimbingan' => $totalMahasiswa,
                    'total_kelompok'  => $apps->count(),
                    'sudah_dinilai'   => $sudahDinilai,
                    'belum_dinilai'   => max(0, $totalMahasiswa - $sudahDinilai),
                    'avg_nilai'       => $avgNilai !== null ? round((float) $avgNilai, 2) : null,
                    'logbook_pending' => $logbookPending,
                ];
            })
            ->sortByDesc('total_bimbingan')
            ->values();

        return view('kaprodi.dpl_monitoring', compact('dpls'));
    }

    // ── Company Analysis ──────────────────────────────────────────────────

    public function companyAnalysis()
    {
        $kaprodiProdi = Auth::user()?->prodi;

        $companies = Company::withQuotaCounts()
            ->with(['applications' => function ($q) use ($kaprodiProdi) {
                $q->whereIn('status', ['diterima', 'selesai'])
                  ->when(filled($kaprodiProdi), fn($appQ) => $appQ->whereHas('group.activeUsers', fn($u) => $u->matchesProdi($kaprodiProdi)))
                  ->with([
                      'evaluations'       => fn($eq) => $eq->when(filled($kaprodiProdi), fn($s) => $s->whereHas('student', fn($u) => $u->matchesProdi($kaprodiProdi))),
                      'group.activeUsers' => fn($uq) => $uq->when(filled($kaprodiProdi), fn($u) => $u->matchesProdi($kaprodiProdi)),
                  ]);
            }])
            ->where('is_approved', true)
            ->orderByDesc('accepted_members_count')
            ->get()
            ->map(function ($company) use ($kaprodiProdi) {
                $evals = $company->applications->flatMap(fn($a) => $a->evaluations)
                    ->whereNotNull('final_combined_score');

                $avgNilai = $evals->avg('final_combined_score');

                $scopedStudentsCount = filled($kaprodiProdi)
                    ? $company->applications->sum(fn($a) => $a->group?->activeUsers?->count() ?? 0)
                    : (int) ($company->accepted_members_count ?? $company->applications->count());

                $quality = match (true) {
                    $avgNilai === null => 'Belum Ada Data',
                    $avgNilai >= 80    => 'Excellent',
                    $avgNilai >= 65    => 'Good',
                    default            => 'Fair',
                };

                return [
                    'company'   => $company,
                    'mahasiswa' => $scopedStudentsCount,
                    'avg_nilai' => $avgNilai !== null ? round((float) $avgNilai, 2) : null,
                    'quality'   => $quality,
                ];
            })
            ->sortByDesc('mahasiswa')
            ->values();

        // Distribusi bidang
        $fieldDistribution = Company::where('is_approved', true)
            ->select('field', DB::raw('count(*) as total'))
            ->groupBy('field')
            ->orderByDesc('total')
            ->pluck('total', 'field');

        // Top 5 by kuantitas
        $top5Quantity = $companies->sortByDesc('mahasiswa')->take(5)->values();

        // Top 5 by kualitas (avg nilai tertinggi, minimal 1 mahasiswa)
        $top5Quality = $companies->filter(fn($c) => $c['avg_nilai'] !== null && $c['mahasiswa'] > 0)
            ->sortByDesc('avg_nilai')->take(5)->values();

        return view('kaprodi.company_analysis', compact('companies', 'fieldDistribution', 'top5Quantity', 'top5Quality'));
    }

    // ── Export PDF ────────────────────────────────────────────────────────

    public function exportAcademicPdf(Request $request)
    {
        $angkatan     = $request->input('angkatan');
        $kaprodiProdi = Auth::user()?->prodi;
        $prodi        = filled($kaprodiProdi) ? $kaprodiProdi : $request->input('prodi');

        $students = User::where('role', 'mahasiswa')
            ->when($angkatan, fn($q) => $q->where('angkatan', $angkatan))
            ->when(filled($prodi), fn($q) => $q->matchesProdi($prodi))
            ->whereHas('groupMembers', function ($q) {
                $q->where('status', 'aktif')
                  ->whereHas('group', function ($g) {
                      $g->where('is_active', true)
                        ->whereHas('applications', fn($a) => $a->whereIn('status', ['diterima', 'selesai']));
                  });
            })
            ->with([
                'groupMembers' => fn($q) => $q->where('status', 'aktif'),
                'groupMembers.group.applications' => fn($q) => $q->whereIn('status', ['diterima', 'selesai'])
                    ->with('company', 'dpl', 'mentor', 'evaluations'),
            ])
            ->orderBy('angkatan', 'desc')
            ->orderBy('name')
            ->get();

        $safeAngkatan   = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($angkatan ?: 'semua')) ?: 'semua';
        $codeHash       = strtoupper(substr(hash('sha256', User::normalizeProdi($prodi) . '|' . $safeAngkatan . '|' . Auth::id() . '|' . now()->format('Y-m')), 0, 8));
        $verifyCode     = "RK-KPD-{$codeHash}";
        $url            = url('/verify-letter/' . $verifyCode);
        $qrCode         = app(QrCodeService::class)->svgBase64($url);
        $documentNumber = 'REKAP-KAPRODI/' . now()->format('Ymd') . '/' . strtoupper($safeAngkatan);
        $signatoryName  = Auth::user()?->name ?? 'Kepala Program Studi';
        $signatoryNip   = Auth::user()?->nip;
        $signatoryTitle = Auth::user()?->jabatan ?? ('Ketua Program Studi ' . ($prodi ?: 'Teknik Informatika'));
        $kota           = config('app.kota_kampus', 'Lhokseumawe');
        $activePeriod   = \App\Models\InternshipPeriod::currentActive();
        $academicYear   = $activePeriod?->academic_year ?: (now()->year . '/' . (now()->year + 1));

        DocumentVerification::updateOrCreate(
            ['verification_code' => $verifyCode],
            [
                'document_type'   => 'rekap_akademik',
                'document_title'  => 'Rekapitulasi Evaluasi & Akademik Magang Kaprodi',
                'document_number' => $documentNumber,
                'user_id'         => Auth::id(),
                'student_name'    => 'Rekap Angkatan ' . ($angkatan ?: 'Semua'),
                'student_nim'     => null,
                'student_prodi'   => $prodi ?: 'Semua Program Studi',
                'company_name'    => 'Mitra Kerjasama Prodi',
                'signatory_name'  => $signatoryName,
                'signatory_nip'   => $signatoryNip,
                'signatory_title' => $signatoryTitle,
                'issued_at'       => now(),
            ]
        );

        $pdf = Pdf::loadView('pdf.kaprodi_academic_report', compact(
            'students',
            'angkatan',
            'prodi',
            'qrCode',
            'verifyCode',
            'documentNumber',
            'signatoryName',
            'signatoryNip',
            'signatoryTitle',
            'kota',
            'academicYear'
        ))->setPaper('a4', 'landscape');

        return $pdf->stream('rekap-nilai-' . $safeAngkatan . '.pdf');
    }
}
