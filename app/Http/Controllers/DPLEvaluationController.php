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

class DPLEvaluationController extends Controller
{
    /**
     * Dashboard Portal DPL — pantau semua mahasiswa bimbingan.
     */
    public function dashboard(): View
    {
        $dpl = Auth::user();

        $applications = InternshipApplication::with(['group.activeUsers', 'company', 'report'])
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

                $students->push([
                    'student'       => $member,
                    'application'   => $app,
                    'report'        => $app->report,
                    'logbook_count' => $logbookCount,
                    'evaluation'    => $evaluation,
                    'is_scored'     => $evaluation && $evaluation->dpl_evaluated_at !== null,
                    'mentor_done'   => $evaluation && $evaluation->mentor_evaluated_at !== null,
                ]);
            }
        }

        return view('dpl.dashboard', compact('dpl', 'students', 'applications'));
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
