<?php

namespace App\Http\Controllers;

use App\Models\DailyLogbook;
use App\Models\DplConsultation;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DPLEvaluationController extends Controller
{
    /**
     * Dashboard Portal DPL — pantau semua mahasiswa bimbingan.
     */
    public function dashboard(): View
    {
        $dpl = Auth::user();

        $applications = InternshipApplication::with(['group.activeUsers', 'company', 'reports.user', 'consultations'])
            ->where('dpl_id', $dpl->id)
            ->whereIn('status', ['diterima', 'selesai'])
            ->get();

        $students = collect();
        foreach ($applications as $app) {
            foreach ($app->group?->activeUsers ?? [] as $member) {
                $logbookCount = DailyLogbook::where('application_id', $app->id)
                    ->where('user_id', $member->id)->count();
                $evaluation = InternshipEvaluation::where('application_id', $app->id)
                    ->where('student_id', $member->id)->first();
                $studentReport = $app->reports->firstWhere('user_id', $member->id);
                $studentConsultations = $app->consultations->where('student_id', $member->id);

                $students->push([
                    'student'               => $member,
                    'application'           => $app,
                    'report'                => $studentReport,
                    'consultations_total'   => $studentConsultations->count(),
                    'consultations_acc'     => $studentConsultations->where('status', DplConsultation::STATUS_APPROVED)->count(),
                    'consultations_pending' => $studentConsultations->where('status', DplConsultation::STATUS_PENDING)->count(),
                    'logbook_count'         => $logbookCount,
                    'evaluation'            => $evaluation,
                    'is_scored'             => $evaluation && $evaluation->dpl_evaluated_at !== null,
                    'mentor_done'           => $evaluation && $evaluation->mentor_evaluated_at !== null,
                ]);
            }
        }

        $pendingConsultationsCount = $applications->sum(fn ($a) => $a->consultations->where('status', DplConsultation::STATUS_PENDING)->count());

        return view('dpl.dashboard', compact('dpl', 'students', 'applications', 'pendingConsultationsCount'));
    }

    /**
     * Monitoring kehadiran mahasiswa dari hari ke hari per bulan (Real-Time dari E-Logbook).
     */
    public function attendance(Request $request, InternshipApplication $application, User $student): View
    {
        $dpl = Auth::user();

        if ($application->dpl_id !== $dpl->id) {
            abort(403);
        }
        if (!in_array($application->status, ['diterima', 'selesai'], true)) {
            abort(403);
        }
        if (!$application->group || !$application->group->activeMembers()->where('user_id', $student->id)->exists()) {
            abort(403);
        }

        $application->load(['group', 'company', 'mentor']);

        $allLogbooks = DailyLogbook::where('application_id', $application->id)
            ->where('user_id', $student->id)
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        // Tentukan bulan aktif (dari parameter ?month=YYYY-MM, fallback ke bulan logbook terakhir atau bulan ini)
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

        // Kumpulkan opsi bulan (bulan yang memiliki logbook + rentang 3 bulan sebelum & sesudah bulan terpilih)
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

        // Filter logbook untuk bulan terpilih & kelompokkan per tanggal YYYY-MM-DD
        $monthLogbooks = $allLogbooks->filter(
            fn ($log) => \Carbon\Carbon::parse($log->date)->format('Y-m') === $monthKey
        )->values();

        $logsByDate = $monthLogbooks->groupBy(fn ($log) => \Carbon\Carbon::parse($log->date)->format('Y-m-d'));

        // Bangun kalender & rincian hari ke hari (tanggal 1 s.d. akhir bulan)
        $daysInMonth      = $selectedMonth->daysInMonth;
        $leadingBlankDays = $selectedMonth->dayOfWeekIso - 1; // Senin = 0 offset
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
            'total' => $allLogbooks->count(),
            'hadir' => $allLogbooks->where('attendance_status', 'hadir')->count(),
            'izin'  => $allLogbooks->where('attendance_status', 'izin')->count(),
            'sakit' => $allLogbooks->where('attendance_status', 'sakit')->count(),
        ];

        return view('dpl.attendance', compact(
            'dpl',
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
     * Form input nilai sidang DPL per mahasiswa.
     */
    public function showEvaluationForm(InternshipApplication $application, User $student): View
    {
        $dpl = Auth::user();

        if ($application->dpl_id !== $dpl->id) abort(403);
        if (!in_array($application->status, ['diterima', 'selesai'], true)) abort(403);
        if (!$application->group || !$application->group->activeMembers()->where('user_id', $student->id)->exists()) abort(403);

        $evaluation = InternshipEvaluation::firstOrNew([
            'application_id' => $application->id,
            'student_id'     => $student->id,
        ]);

        $isLocked = (bool) ($evaluation->exists && $evaluation->dpl_evaluated_at);

        $logbooks = $isLocked
            ? collect()
            : DailyLogbook::where('application_id', $application->id)
                ->where('user_id', $student->id)->orderBy('date')->get();

        // Selalu render lewat dpl.evaluate agar tetap berada di dalam @extends('layouts.app') saat terkunci
        return view('dpl.evaluate', compact('application', 'student', 'evaluation', 'logbooks', 'dpl', 'isLocked'));
    }

    /**
     * Simpan nilai DPL — setelah disimpan, nilai TERKUNCI.
     */
    public function submitEvaluation(Request $request, InternshipApplication $application, User $student): RedirectResponse
    {
        $dpl = Auth::user();
        if ($application->dpl_id !== $dpl->id) abort(403);
        if (!in_array($application->status, ['diterima', 'selesai'], true)) abort(403);
        if (!$application->group || !$application->group->activeMembers()->where('user_id', $student->id)->exists()) {
            abort(403);
        }

        $validated = $request->validate([
            'dpl_logbook_score'  => ['required', 'integer', 'min:0', 'max:100'],
            'dpl_report_score'   => ['required', 'integer', 'min:0', 'max:100'],
            'dpl_defense_score'  => ['required', 'integer', 'min:0', 'max:100'],
        ], [
            '*.required' => 'Semua komponen nilai wajib diisi.',
            '*.max'      => 'Nilai maksimal 100.',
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

            if ($evaluation->dpl_evaluated_at) {
                return false;
            }

            $evaluation->dpl_logbook_score = $validated['dpl_logbook_score'];
            $evaluation->dpl_report_score  = $validated['dpl_report_score'];
            $evaluation->dpl_defense_score = $validated['dpl_defense_score'];
            $evaluation->dpl_final_score   = round(
                ($validated['dpl_logbook_score'] + $validated['dpl_report_score'] + $validated['dpl_defense_score']) / 3, 2
            );
            $evaluation->dpl_evaluated_at = now();

            // Hitung nilai akhir gabungan jika mentor sudah input
            if ($evaluation->mentor_evaluated_at && $evaluation->mentor_final_score !== null) {
                $evaluation->final_combined_score = round(
                    ($evaluation->mentor_final_score * 0.5) + ($evaluation->dpl_final_score * 0.5), 2
                );
                $evaluation->grade_letter = InternshipEvaluation::resolveGrade($evaluation->final_combined_score);
            }

            $evaluation->save();
            return true;
        }, 5);

        if (!$saved) {
            return back()->with('error', 'Nilai sudah terkunci.');
        }

        return redirect()->route('dpl.dashboard')
            ->with('success', "Nilai sidang untuk {$student->name} berhasil disimpan dan terkunci.");
    }
}
