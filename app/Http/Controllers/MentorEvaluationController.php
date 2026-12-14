<?php

namespace App\Http\Controllers;

use App\Models\DailyLogbook;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MentorEvaluationController extends Controller
{
    /**
     * Dashboard Portal Mentor Industri.
     * DATA BINDING KETAT: hanya bisa lihat mahasiswa yang dibimbingnya.
     */
    public function dashboard(): View
    {
        $mentor = Auth::user();

        // Ambil semua pengajuan di mana mentor ini ditugaskan
        $applications = InternshipApplication::with(['group.activeUsers', 'company', 'reports.user'])
            ->where('mentor_id', $mentor->id)
            ->whereIn('status', ['diterima', 'selesai'])
            ->get();

        // Siapkan data mahasiswa + logbook ringkas per mahasiswa
        $students = collect();
        foreach ($applications as $app) {
            foreach ($app->group?->activeUsers ?? [] as $member) {
                $baseLogs = DailyLogbook::where('application_id', $app->id)
                    ->where('user_id', $member->id);
                $logbookCount   = (clone $baseLogs)->count();
                $hadirCount     = (clone $baseLogs)->where('attendance_status', 'hadir')->count();
                $izinSakitCount = (clone $baseLogs)->whereIn('attendance_status', ['izin', 'sakit'])->count();

                $evaluation = InternshipEvaluation::where('application_id', $app->id)
                    ->where('student_id', $member->id)->first();
                $studentReport = $app->reports->firstWhere('user_id', $member->id);

                $students->push([
                    'student'          => $member,
                    'application'      => $app,
                    'report'           => $studentReport,
                    'logbook_count'    => $logbookCount,
                    'hadir_count'      => $hadirCount,
                    'izin_sakit_count' => $izinSakitCount,
                    'evaluation'       => $evaluation,
                    'is_scored'        => $evaluation && $evaluation->mentor_evaluated_at !== null,
                ]);
            }
        }

        $totalPendingAll = $applications->isNotEmpty()
            ? DailyLogbook::whereIn('application_id', $applications->pluck('id'))
                ->where('is_acknowledged', false)
                ->count()
            : 0;

        return view('mentor.dashboard', compact('mentor', 'students', 'applications', 'totalPendingAll'));
    }

    /**
     * Monitoring kehadiran mahasiswa dari hari ke hari per bulan untuk Mentor Industri (Real-Time + Konfirmasi).
     */
    public function attendance(Request $request, InternshipApplication $application, User $student): View
    {
        $mentor = Auth::user();

        if ($application->mentor_id !== $mentor->id) {
            abort(403);
        }
        if (!in_array($application->status, ['diterima', 'selesai'], true)) {
            abort(403);
        }
        if (!$application->group || !$application->group->activeMembers()->where('user_id', $student->id)->exists()) {
            abort(403);
        }

        $application->load(['group', 'company', 'dpl']);

        $allLogbooks = DailyLogbook::where('application_id', $application->id)
            ->where('user_id', $student->id)
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $requestedMonth = (string) $request->query('month', '');
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $requestedMonth)) {
            $selectedMonth = \Carbon\Carbon::createFromFormat('Y-m', $requestedMonth)->startOfMonth();
        } elseif ($allLogbooks->isNotEmpty()) {
            $selectedMonth = \Carbon\Carbon::parse($allLogbooks->last()->date)->startOfMonth();
        } else {
            $selectedMonth = now()->startOfMonth();
        }

        $monthKey  = $selectedMonth->format('Y-m');
        $prevMonth = $selectedMonth->copy()->subMonth()->format('Y-m');
        $nextMonth = $selectedMonth->copy()->addMonth()->format('Y-m');

        $monthKeys = collect([$monthKey, now()->format('Y-m')]);
        foreach ($allLogbooks as $log) {
            $monthKeys->push(\Carbon\Carbon::parse($log->date)->format('Y-m'));
        }
        for ($offset = -3; $offset <= 3; $offset++) {
            $monthKeys->push($selectedMonth->copy()->addMonths($offset)->format('Y-m'));
        }

        $monthCounts = $allLogbooks->groupBy(fn ($log) => \Carbon\Carbon::parse($log->date)->format('Y-m'))
            ->map->count();

        $availableMonths = $monthKeys->unique()->sortDesc()->values()->map(function (string $ym) use ($monthCounts) {
            $dt = \Carbon\Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
            return [
                'key'   => $ym,
                'label' => $dt->translatedFormat('F Y'),
                'count' => (int) ($monthCounts[$ym] ?? 0),
            ];
        });

        $monthLogbooks = $allLogbooks->filter(
            fn ($log) => \Carbon\Carbon::parse($log->date)->format('Y-m') === $monthKey
        )->values();

        $logsByDate = $monthLogbooks->groupBy(fn ($log) => \Carbon\Carbon::parse($log->date)->format('Y-m-d'));

        $daysInMonth      = $selectedMonth->daysInMonth;
        $leadingBlankDays = $selectedMonth->dayOfWeekIso - 1;
        $calendarDays     = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $dateObj = $selectedMonth->copy()->day($day);
            $dateStr = $dateObj->format('Y-m-d');
            $dayLogs = $logsByDate->get($dateStr, collect());
            $primary = $dayLogs->first();

            $calendarDays[] = [
                'day'        => $day,
                'date_str'   => $dateStr,
                'date_obj'   => $dateObj,
                'day_name'   => $dateObj->translatedFormat('l'),
                'is_weekend' => $dateObj->isWeekend(),
                'is_today'   => $dateObj->isToday(),
                'status'     => $primary?->attendance_status,
                'logbooks'   => $dayLogs,
            ];
        }

        $monthStats = [
            'total'        => $monthLogbooks->count(),
            'hadir'        => $monthLogbooks->where('attendance_status', 'hadir')->count(),
            'izin'         => $monthLogbooks->where('attendance_status', 'izin')->count(),
            'sakit'        => $monthLogbooks->where('attendance_status', 'sakit')->count(),
            'acknowledged' => $monthLogbooks->where('is_acknowledged', true)->count(),
            'pending_ack'  => $monthLogbooks->where('is_acknowledged', false)->count(),
        ];

        $overallStats = [
            'total'       => $allLogbooks->count(),
            'hadir'       => $allLogbooks->where('attendance_status', 'hadir')->count(),
            'izin'        => $allLogbooks->where('attendance_status', 'izin')->count(),
            'sakit'       => $allLogbooks->where('attendance_status', 'sakit')->count(),
            'pending_ack' => $allLogbooks->where('is_acknowledged', false)->count(),
        ];

        return view('mentor.attendance', compact(
            'mentor',
            'application',
            'student',
            'selectedMonth',
            'monthKey',
            'prevMonth',
            'nextMonth',
            'availableMonths',
            'leadingBlankDays',
            'calendarDays',
            'monthLogbooks',
            'monthStats',
            'overallStats'
        ));
    }

    /**
     * Form input nilai mentor per mahasiswa.
     */
    public function showEvaluationForm(InternshipApplication $application, User $student): View
    {
        $mentor = Auth::user();

        // Data binding ketat
        if ($application->mentor_id !== $mentor->id) abort(403);
        if (!in_array($application->status, ['diterima', 'selesai'], true)) abort(403);

        $isMember = $application->group?->activeMembers()->where('user_id', $student->id)->exists() ?? false;
        if (!$isMember) abort(403);

        $evaluation = InternshipEvaluation::firstOrNew([
            'application_id' => $application->id,
            'student_id'     => $student->id,
        ]);

        $isLocked = (bool) ($evaluation->exists && $evaluation->mentor_evaluated_at);

        $logbooks = $isLocked
            ? collect()
            : DailyLogbook::where('application_id', $application->id)
                ->where('user_id', $student->id)
                ->orderBy('date')
                ->get();

        return view('mentor.evaluate', compact('application', 'student', 'evaluation', 'logbooks', 'mentor', 'isLocked'));
    }

    /**
     * Simpan nilai mentor — setelah disimpan, nilai TERKUNCI.
     */
    public function submitEvaluation(Request $request, InternshipApplication $application, User $student): RedirectResponse
    {
        $mentor = Auth::user();
        if ($application->mentor_id !== $mentor->id) abort(403);
        if (!in_array($application->status, ['diterima', 'selesai'], true)) abort(403);
        if (!$application->group || !$application->group->activeMembers()->where('user_id', $student->id)->exists()) {
            abort(403);
        }

        $validated = $request->validate([
            'mentor_softskills_score' => ['required', 'integer', 'min:0', 'max:100'],
            'mentor_hardskills_score' => ['required', 'integer', 'min:0', 'max:100'],
            'mentor_notes'            => ['nullable', 'string', 'max:1000'],
        ], [
            'mentor_softskills_score.required' => 'Nilai soft skills wajib diisi.',
            'mentor_hardskills_score.required' => 'Nilai hard skills wajib diisi.',
            'mentor_softskills_score.max'      => 'Nilai maksimal 100.',
            'mentor_hardskills_score.max'      => 'Nilai maksimal 100.',
        ]);

        $saved = \Illuminate\Support\Facades\DB::transaction(function () use ($application, $student, $validated) {
            $evaluation = InternshipEvaluation::where('application_id', $application->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if (!$evaluation) {
                try {
                    $evaluation = InternshipEvaluation::create([
                        'application_id' => $application->id,
                        'student_id'     => $student->id,
                    ]);
                } catch (\Illuminate\Database\QueryException $e) {
                    $evaluation = InternshipEvaluation::where('application_id', $application->id)
                        ->where('student_id', $student->id)
                        ->lockForUpdate()
                        ->firstOrFail();
                }
            }

            if ($evaluation->mentor_evaluated_at) {
                return false;
            }

            $evaluation->mentor_softskills_score = $validated['mentor_softskills_score'];
            $evaluation->mentor_hardskills_score = $validated['mentor_hardskills_score'];
            $evaluation->mentor_notes            = $validated['mentor_notes'] ?? null;
            $evaluation->mentor_final_score      = round(
                ($validated['mentor_softskills_score'] + $validated['mentor_hardskills_score']) / 2, 2
            );
            $evaluation->mentor_evaluated_at = now();

            // Hitung nilai akhir gabungan jika DPL sudah input
            if ($evaluation->dpl_evaluated_at && $evaluation->dpl_final_score !== null) {
                $evaluation->final_combined_score = round(
                    ($evaluation->mentor_final_score * 0.5) + ($evaluation->dpl_final_score * 0.5), 2
                );
                $evaluation->grade_letter = InternshipEvaluation::resolveGrade($evaluation->final_combined_score);
            }

            $evaluation->save();
            return true;
        }, 5);

        if (!$saved) {
            return back()->with('error', 'Nilai sudah terkunci dan tidak bisa diubah.');
        }

        return redirect()->route('mentor.dashboard')
            ->with('success', "Nilai untuk {$student->name} berhasil disimpan dan terkunci.");
    }

    /**
     * Mentor mengakui (acknowledge) entri logbook mahasiswanya.
     */
    public function acknowledgeLogbook(DailyLogbook $logbook): RedirectResponse
    {
        $mentor = Auth::user();

        // Validasi: logbook ini harus milik mahasiswa bimbingan aktif mentor ini
        $app = InternshipApplication::where('id', $logbook->application_id)
            ->where('mentor_id', $mentor->id)
            ->whereIn('status', ['diterima', 'selesai'])
            ->first();

        if (!$app) abort(403);

        $logbook->is_acknowledged = true;
        $logbook->save();

        return back()->with('success', 'Logbook berhasil dikonfirmasi (acknowledged).');
    }

    /**
     * Mentor mengonfirmasi seluruh logbook mahasiswa yang belum diakui sekaligus.
     */
    public function acknowledgeAllLogbooks(InternshipApplication $application, User $student): RedirectResponse
    {
        $mentor = Auth::user();
        if ($application->mentor_id !== $mentor->id || !in_array($application->status, ['diterima', 'selesai'], true)) {
            abort(403);
        }
        if (!$application->group || !$application->group->activeMembers()->where('user_id', $student->id)->exists()) {
            abort(403);
        }

        $updated = DailyLogbook::where('application_id', $application->id)
            ->where('user_id', $student->id)
            ->where('is_acknowledged', false)
            ->update(['is_acknowledged' => true]);

        return back()->with('success', "{$updated} entri logbook {$student->name} berhasil dikonfirmasi sekaligus.");
    }

    /**
     * Mentor mengonfirmasi seluruh logbook yang menunggu sekaligus (seluruh mahasiswa bimbingan,
     * atau difilter per mahasiswa dan/atau bulan).
     */
    public function acknowledgeBulkLogbooks(Request $request): RedirectResponse
    {
        $mentor = Auth::user();
        $appIds = InternshipApplication::where('mentor_id', $mentor->id)
            ->whereIn('status', ['diterima', 'selesai'])
            ->pluck('id');

        if ($appIds->isEmpty()) {
            return back()->with('info', 'Tidak ada pengajuan magang aktif yang ditugaskan kepada Anda.');
        }

        $query = DailyLogbook::whereIn('application_id', $appIds)
            ->where('is_acknowledged', false);

        if ($request->filled('student_id')) {
            $query->where('user_id', (int) $request->input('student_id'));
        }

        $month = (string) $request->input('month', '');
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $mStart = \Carbon\Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $query->whereBetween('date', [
                $mStart->copy()->startOfMonth()->toDateString(),
                $mStart->copy()->endOfMonth()->toDateString(),
            ]);
        }

        $updated = $query->update(['is_acknowledged' => true]);

        return back()->with(
            'success',
            $updated > 0
                ? "{$updated} entri logbook berhasil dikonfirmasi seluruhnya."
                : 'Seluruh entri logbook pada cakupan ini sudah berstatus dikonfirmasi.'
        );
    }

    /**
     * Halaman khusus daftar & riwayat logbook mahasiswa bimbingan mentor.
     */
    public function logbooks(Request $request): View
    {
        $mentor = Auth::user();
        $applications = InternshipApplication::with('group.activeUsers')
            ->where('mentor_id', $mentor->id)
            ->whereIn('status', ['diterima', 'selesai'])
            ->get();

        $appIds = $applications->pluck('id');
        $studentsList = $applications->flatMap(fn($a) => $a->group?->activeUsers ?? collect())->unique('id')->values();

        $studentId = $request->input('student_id');
        $status    = $request->input('status');

        $pendingQuery = DailyLogbook::whereIn('application_id', $appIds)
            ->where('is_acknowledged', false);
        if ($studentId) {
            $pendingQuery->where('user_id', (int) $studentId);
        }
        $pendingTotal = $pendingQuery->count();

        $query = DailyLogbook::with(['student', 'application.company'])
            ->whereIn('application_id', $appIds);

        if ($studentId) {
            $query->where('user_id', (int) $studentId);
        }
        if ($status === 'pending') {
            $query->where('is_acknowledged', false);
        } elseif ($status === 'acknowledged') {
            $query->where('is_acknowledged', true);
        }

        $logbooks = $query->orderBy('is_acknowledged')
            ->orderByDesc('date')
            ->paginate(20)
            ->withQueryString();

        return view('mentor.logbooks', compact('mentor', 'logbooks', 'studentsList', 'studentId', 'status', 'pendingTotal'));
    }

    /**
     * Halaman rekap penilaian semua mahasiswa bimbingan mentor.
     */
    public function evaluations(): View
    {
        $mentor = Auth::user();
        $records = $this->collectMentorEvaluationRecords($mentor);

        return view('mentor.evaluations', compact('mentor', 'records'));
    }

    /**
     * Unduh PDF arsip penilaian mentor mitra.
     */
    public function exportEvaluationsPdf(): mixed
    {
        $mentor = Auth::user();
        $records = $this->collectMentorEvaluationRecords($mentor);
        $companyName = $mentor->mentorCompany?->name ?? 'Instansi Mitra';

        $verifyCode = "RPM-MTR-{$mentor->id}";
        $verifyUrl  = url("/verify-letter/{$verifyCode}");
        $qrCode     = \App\Services\QrCodeService::svgBase64($verifyUrl, 85);

        \App\Models\DocumentVerification::updateOrCreate(
            ['verification_code' => $verifyCode],
            [
                'document_type'   => 'rekap_nilai_mentor',
                'document_title'  => 'Rekap Penilaian Mentor Industri',
                'document_number' => 'RPM/' . now()->format('Ymd') . "/{$mentor->id}",
                'user_id'         => $mentor->id,
                'student_name'    => $records->count() . ' Mahasiswa Bimbingan',
                'student_nim'     => '-',
                'student_prodi'   => 'Program Magang Industri',
                'company_name'    => $companyName,
                'signatory_name'  => $mentor->name,
                'signatory_title' => $mentor->jabatan ?? 'Mentor Industri',
                'issued_at'       => now(),
                'metadata'        => ['mentor_id' => $mentor->id, 'total_students' => $records->count()],
            ]
        );

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.mentor_evaluations', [
            'mentor'      => $mentor,
            'records'     => $records,
            'companyName' => $companyName,
            'verifyCode'  => $verifyCode,
            'qrCode'      => $qrCode,
            'docNumber'   => 'RPM/' . now()->format('Ymd') . "/{$mentor->id}",
        ])->setPaper('a4', 'portrait');

        $filename = 'rekap-penilaian-mentor-' . now()->format('Ymd') . '.pdf';
        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function collectMentorEvaluationRecords(User $mentor): \Illuminate\Support\Collection
    {
        $applications = InternshipApplication::with(['group.activeUsers', 'company'])
            ->where('mentor_id', $mentor->id)
            ->whereIn('status', ['diterima', 'selesai'])
            ->get();

        $records = collect();
        foreach ($applications as $app) {
            foreach ($app->group?->activeUsers ?? [] as $student) {
                $eval = InternshipEvaluation::where('application_id', $app->id)
                    ->where('student_id', $student->id)
                    ->first();

                $records->push([
                    'student'     => $student,
                    'application' => $app,
                    'evaluation'  => $eval,
                ]);
            }
        }

        return $records;
    }
}
