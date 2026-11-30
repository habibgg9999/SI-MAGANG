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
        $applications = InternshipApplication::with(['group.members', 'company'])
            ->where('mentor_id', $mentor->id)
            ->where('status', 'diterima')
            ->get();

        // Siapkan data mahasiswa + logbook ringkas per mahasiswa
        $students = collect();
        foreach ($applications as $app) {
            foreach ($app->group->members as $member) {
                $logbookCount = DailyLogbook::where('application_id', $app->id)
                    ->where('user_id', $member->id)->count();

                $evaluation = InternshipEvaluation::where('application_id', $app->id)
                    ->where('student_id', $member->id)->first();

                $students->push([
                    'student'      => $member,
                    'application'  => $app,
                    'logbook_count' => $logbookCount,
                    'evaluation'   => $evaluation,
                    'is_scored'    => $evaluation && $evaluation->mentor_evaluated_at !== null,
                ]);
            }
        }

        return view('mentor.dashboard', compact('mentor', 'students', 'applications'));
    }

    /**
     * Form input nilai mentor per mahasiswa.
     */
    public function showEvaluationForm(InternshipApplication $application, User $student): View
    {
        $mentor = Auth::user();

        // Data binding ketat
        if ($application->mentor_id !== $mentor->id) abort(403);

        $isMember = $application->group->members()->where('user_id', $student->id)->exists();
        if (!$isMember) abort(403);

        $evaluation = InternshipEvaluation::firstOrNew([
            'application_id' => $application->id,
            'student_id'     => $student->id,
        ]);

        // Jika sudah dinilai, blokir
        if ($evaluation->exists && $evaluation->mentor_evaluated_at) {
            return view('mentor.evaluation_locked', compact('evaluation', 'student', 'application'));
        }

        $logbooks = DailyLogbook::where('application_id', $application->id)
            ->where('user_id', $student->id)
            ->orderBy('date')
            ->get();

        return view('mentor.evaluate', compact('application', 'student', 'evaluation', 'logbooks', 'mentor'));
    }

    /**
     * Simpan nilai mentor — setelah disimpan, nilai TERKUNCI.
     */
    public function submitEvaluation(Request $request, InternshipApplication $application, User $student): RedirectResponse
    {
        $mentor = Auth::user();
        if ($application->mentor_id !== $mentor->id) abort(403);

        $request->validate([
            'mentor_softskills_score' => ['required', 'integer', 'min:0', 'max:100'],
            'mentor_hardskills_score' => ['required', 'integer', 'min:0', 'max:100'],
            'mentor_notes'            => ['nullable', 'string', 'max:1000'],
        ], [
            'mentor_softskills_score.required' => 'Nilai soft skills wajib diisi.',
            'mentor_hardskills_score.required' => 'Nilai hard skills wajib diisi.',
            'mentor_softskills_score.max'      => 'Nilai maksimal 100.',
            'mentor_hardskills_score.max'      => 'Nilai maksimal 100.',
        ]);

        $evaluation = InternshipEvaluation::firstOrNew([
            'application_id' => $application->id,
            'student_id'     => $student->id,
        ]);

        // Blokir jika sudah terkunci
        if ($evaluation->exists && $evaluation->mentor_evaluated_at) {
            return back()->with('error', 'Nilai sudah terkunci dan tidak bisa diubah.');
        }

        $evaluation->mentor_softskills_score = $request->mentor_softskills_score;
        $evaluation->mentor_hardskills_score = $request->mentor_hardskills_score;
        $evaluation->mentor_notes            = $request->mentor_notes;
        $evaluation->mentor_final_score      = round(
            ($request->mentor_softskills_score + $request->mentor_hardskills_score) / 2, 2
        );
        $evaluation->mentor_evaluated_at = now();

        // Hitung nilai akhir gabungan jika DPL sudah input
        if ($evaluation->dpl_evaluated_at) {
            $evaluation->final_combined_score = round(
                ($evaluation->mentor_final_score * 0.5) + ($evaluation->dpl_final_score * 0.5), 2
            );
            $evaluation->grade_letter = InternshipEvaluation::resolveGrade($evaluation->final_combined_score);
        }

        $evaluation->save();

        return redirect()->route('mentor.dashboard')
            ->with('success', "Nilai untuk {$student->name} berhasil disimpan dan terkunci.");
    }

    /**
     * Mentor mengakui (acknowledge) entri logbook mahasiswanya.
     */
    public function acknowledgeLogbook(DailyLogbook $logbook): RedirectResponse
    {
        $mentor = Auth::user();

        // Validasi: logbook ini harus milik mahasiswa bimbingan mentor ini
        $app = InternshipApplication::where('id', $logbook->application_id)
            ->where('mentor_id', $mentor->id)
            ->first();

        if (!$app) abort(403);

        $logbook->is_acknowledged = true;
        $logbook->save();

        return back()->with('success', 'Logbook berhasil dikonfirmasi (acknowledged).');
    }
}
