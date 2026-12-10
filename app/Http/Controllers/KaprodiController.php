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
        // ── Statistik Eksekutif (scoped ke prodi Kaprodi jika tersedia) ────
        $kaprodiProdi   = Auth::user()?->prodi;
        $studentQuery   = User::where('role', 'mahasiswa')
            ->when($kaprodiProdi, fn($q) => $q->where('prodi', $kaprodiProdi));
        $totalMahasiswa = (clone $studentQuery)->count();
        $totalDiterima  = \App\Models\GroupMember::where('status', 'aktif')
            ->when($kaprodiProdi, fn($q) => $q->whereHas('user', fn($u) => $u->where('prodi', $kaprodiProdi)))
            ->whereIn('group_id', function ($query) {
                $query->select('group_id')
                    ->from('internship_applications')
                    ->whereIn('status', ['diterima', 'selesai']);
            })
            ->distinct('user_id')
            ->count('user_id');
        $placementRate  = $totalMahasiswa > 0
            ? round(($totalDiterima / $totalMahasiswa) * 100, 1)
            : 0;

        $avgIpk = User::where('role', 'mahasiswa')
            ->whereHas('groupMembers', function ($q) {
                $q->whereHas('group', function ($g) {
                    $g->whereHas('applications', fn($a) => $a->whereIn('status', ['diterima', 'selesai']));
                });
            })
            ->avg('ipk');

        $avgNilaiAkhir = InternshipEvaluation::whereNotNull('final_combined_score')
            ->avg('final_combined_score');

        $totalDplAktif = User::where('role', 'dpl')
            ->whereHas('supervisedApplications', fn($q) => $q->whereIn('status', ['diterima', 'selesai']))
            ->count();

        $totalInstansiMitra = Company::where('is_active', true)->where('is_approved', true)->count();

        // ── Distribusi Huruf Mutu ──────────────────────────────────────────
        $gradeLabels = ['A', 'AB', 'B', 'BC', 'C', 'D', 'E'];
        $gradeCounts = InternshipEvaluation::whereNotNull('grade_letter')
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

        // ── DPL Monitoring (ringkas, 10 baris) ────────────────────────────
        $dplList = User::where('role', 'dpl')
            ->withCount([
                'supervisedApplications as active_bimbingan' => fn($q) => $q->whereIn('status', ['diterima', 'selesai']),
            ])
            ->with(['supervisedApplications' => function ($q) {
                $q->whereIn('status', ['diterima', 'selesai'])
                  ->with('evaluations');
            }])
            ->orderByDesc('active_bimbingan')
            ->limit(10)
            ->get()
            ->map(function ($dpl) {
                $apps   = $dpl->supervisedApplications;
                $scored = $apps->filter(fn($a) => $a->evaluations->whereNotNull('dpl_final_score')->isNotEmpty());
                $avgDpl = $apps->flatMap(fn($a) => $a->evaluations)
                    ->whereNotNull('dpl_final_score')
                    ->avg('dpl_final_score');

                return [
                    'user'             => $dpl,
                    'active_bimbingan' => $dpl->active_bimbingan,
                    'scored'           => $scored->count(),
                    'avg_dpl'          => $avgDpl ? round($avgDpl, 2) : null,
                ];
            });

        // ── Alerts ────────────────────────────────────────────────────────
        $alertNoDpl = InternshipApplication::where('status', 'diterima')
            ->whereNull('dpl_id')
            ->with('group.activeUsers')
            ->get();

        $alertNoEvaluation = InternshipApplication::where('status', 'diterima')
            ->where('responded_at', '<=', Carbon::now()->subMonth())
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
        $angkatan = $request->input('angkatan');
        $prodi    = $request->has('prodi') ? $request->input('prodi') : Auth::user()?->prodi;

        // Ambil semua mahasiswa yang sudah diterima/selesai
        $query = User::where('role', 'mahasiswa')
            ->whereHas('groupMembers', function ($q) {
                $q->whereHas('group', function ($g) {
                    $g->whereHas('applications', fn($a) => $a->whereIn('status', ['diterima', 'selesai']));
                });
            })
            ->with([
                'groupMembers.group.applications' => fn($q) => $q->whereIn('status', ['diterima', 'selesai'])
                    ->with('company', 'dpl', 'mentor', 'evaluations'),
            ]);

        if ($angkatan) {
            $query->where('angkatan', $angkatan);
        }
        if ($prodi) {
            $query->where('prodi', 'like', "%{$prodi}%");
        }

        $students = $query->orderBy('angkatan', 'desc')->orderBy('name')->paginate(20)->withQueryString();

        // Distribusi per angkatan
        $byAngkatan = InternshipEvaluation::whereNotNull('grade_letter')
            ->join('users', 'users.id', '=', 'internship_evaluations.student_id')
            ->select('users.angkatan', 'internship_evaluations.grade_letter', DB::raw('count(*) as total'))
            ->groupBy('users.angkatan', 'internship_evaluations.grade_letter')
            ->orderBy('users.angkatan', 'desc')
            ->get()
            ->groupBy('angkatan');

        $angkatanOptions = User::where('role', 'mahasiswa')->whereNotNull('angkatan')
            ->distinct()->orderByDesc('angkatan')->pluck('angkatan');

        return view('kaprodi.academic_report', compact('students', 'byAngkatan', 'angkatanOptions', 'angkatan', 'prodi'));
    }

    // ── DPL Monitoring ────────────────────────────────────────────────────

    public function dplMonitoring()
    {
        $dpls = User::where('role', 'dpl')
            ->withCount([
                'supervisedApplications as total_bimbingan' => fn($q) => $q->where('status', 'diterima'),
            ])
            ->with([
                'supervisedApplications' => function ($q) {
                    $q->where('status', 'diterima')
                      ->with(['evaluations', 'group.activeUsers']);
                },
            ])
            ->orderByDesc('total_bimbingan')
            ->get()
            ->map(function ($dpl) {
                $apps = $dpl->supervisedApplications;

                $totalBimbingan = $apps->count();
                $sudahDinilai   = $apps->filter(
                    fn($a) => $a->evaluations->whereNotNull('dpl_final_score')->isNotEmpty()
                )->count();

                $avgNilai = $apps->flatMap(fn($a) => $a->evaluations)
                    ->whereNotNull('dpl_final_score')
                    ->avg('dpl_final_score');

                // Logbook belum direspons untuk mahasiswa di bimbingan DPL ini
                $appIds = $apps->pluck('id');
                $logbookPending = \App\Models\DailyLogbook::whereIn('application_id', $appIds)
                    ->where('is_acknowledged', false)
                    ->count();

                return [
                    'user'            => $dpl,
                    'total_bimbingan' => $totalBimbingan,
                    'sudah_dinilai'   => $sudahDinilai,
                    'belum_dinilai'   => $totalBimbingan - $sudahDinilai,
                    'avg_nilai'       => $avgNilai ? round($avgNilai, 2) : null,
                    'logbook_pending' => $logbookPending,
                ];
            });

        return view('kaprodi.dpl_monitoring', compact('dpls'));
    }

    // ── Company Analysis ──────────────────────────────────────────────────

    public function companyAnalysis()
    {
        $companies = Company::withQuotaCounts()
            ->withCount([
                'applications as accepted_count' => fn($q) => $q->where('status', 'diterima'),
            ])
            ->with(['applications' => function ($q) {
                $q->where('status', 'diterima')
                  ->with('evaluations');
            }])
            ->where('is_approved', true)
            ->orderByDesc('accepted_members_count')
            ->get()
            ->map(function ($company) {
                $evals = $company->applications->flatMap(fn($a) => $a->evaluations)
                    ->whereNotNull('final_combined_score');

                $avgNilai = $evals->avg('final_combined_score');

                $quality = match (true) {
                    $avgNilai === null       => 'Belum Ada Data',
                    $avgNilai >= 80          => 'Excellent',
                    $avgNilai >= 65          => 'Good',
                    default                  => 'Fair',
                };

                return [
                    'company'   => $company,
                    'mahasiswa' => $company->accepted_members_count ?? $company->accepted_count,
                    'avg_nilai' => $avgNilai ? round($avgNilai, 2) : null,
                    'quality'   => $quality,
                ];
            });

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
        $angkatan = $request->input('angkatan');
        $prodi    = $request->has('prodi') ? $request->input('prodi') : Auth::user()?->prodi;

        $students = User::where('role', 'mahasiswa')
            ->when($angkatan, fn($q) => $q->where('angkatan', $angkatan))
            ->when($prodi, fn($q) => $q->where('prodi', 'like', "%{$prodi}%"))
            ->whereHas('groupMembers', function ($q) {
                $q->whereHas('group', function ($g) {
                    $g->whereHas('applications', fn($a) => $a->whereIn('status', ['diterima', 'selesai']));
                });
            })
            ->with([
                'groupMembers.group.applications' => fn($q) => $q->whereIn('status', ['diterima', 'selesai'])
                    ->with('company', 'dpl', 'mentor', 'evaluations'),
            ])
            ->orderBy('angkatan', 'desc')
            ->orderBy('name')
            ->get();

        $verifyCode = Str::upper(Str::random(12));
        $url        = url('/verify-letter/' . $verifyCode);
        $qrCode     = app(QrCodeService::class)->svgBase64($url);

        DocumentVerification::firstOrCreate(
            ['verification_code' => $verifyCode],
            [
                'document_type'   => 'rekap_akademik',
                'document_title'  => 'Rekapitulasi Evaluasi & Akademik Magang Kaprodi',
                'document_number' => 'REKAP-KAPRODI/' . now()->format('Ymd') . '/' . ($angkatan ?? 'ALL'),
                'user_id'         => Auth::id(),
                'student_name'    => 'Rekap Angkatan ' . ($angkatan ?? 'Semua'),
                'student_nim'     => null,
                'student_prodi'   => 'D4 Teknik Informatika',
                'company_name'    => 'Mitra Kerjasama Prodi',
                'signatory_name'  => Auth::user()?->name ?? 'Dr. Ahmad Fauzi, M.Kom',
                'signatory_nip'   => Auth::user()?->nip ?? '197801012010011001',
                'signatory_title' => Auth::user()?->jabatan ?? 'Ketua Program Studi Teknik Informatika',
                'issued_at'       => now(),
            ]
        );

        $pdf = Pdf::loadView('pdf.kaprodi_academic_report', compact('students', 'angkatan', 'qrCode', 'verifyCode'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('rekap-nilai-' . ($angkatan ?? 'semua') . '.pdf');
    }
}
