<?php

namespace App\Http\Controllers;

use App\Models\DocumentVerification;
use App\Models\InternshipEvaluation;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StudentEvaluationController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $evaluations = InternshipEvaluation::with(['application.company', 'application.dpl', 'application.mentor'])
            ->where('student_id', $user->id)
            ->latest()
            ->get();

        return view('evaluations.student_index', compact('user', 'evaluations'));
    }

    public function downloadTranscript(InternshipEvaluation $evaluation): mixed
    {
        $user = Auth::user();
        if ($evaluation->student_id !== $user->id && !in_array($user->role, ['koordinator', 'kaprodi', 'tu'])) {
            abort(403);
        }

        if (!$evaluation->isFullyEvaluated()) {
            return back()->with('error', 'Transkrip nilai hanya dapat diunduh setelah penilaian Mentor dan DPL lengkap.');
        }

        $student = $evaluation->student;
        $verifyCode = Str::upper(Str::random(12));
        $verifyUrl  = url("/verify-letter/{$verifyCode}");
        $qrCode     = QrCodeService::svgBase64($verifyUrl, 90);

        DocumentVerification::updateOrCreate(
            ['verification_code' => $verifyCode],
            [
                'document_type'   => 'transkrip_magang',
                'document_title'  => 'Surat Keterangan & Transkrip Nilai Magang',
                'document_number' => 'SKM/' . now()->format('Ymd') . '/' . ($student->nim ?? $student->id),
                'user_id'         => $student->id,
                'student_name'    => $student->name,
                'student_nim'     => $student->nim ?? '-',
                'student_prodi'   => $student->prodi ?? 'Teknik Informatika',
                'company_name'    => $evaluation->application?->company?->name ?? 'Mitra Program Magang',
                'signatory_name'  => 'Koordinator Magang',
                'signatory_title' => 'Koordinator Program Magang',
                'issued_at'       => now(),
                'metadata'        => ['evaluation_id' => $evaluation->id],
            ]
        );

        $pdf = Pdf::loadView('pdf.student_transcript', [
            'evaluation' => $evaluation->load(['student', 'application.company', 'application.dpl', 'application.mentor']),
            'verifyCode' => $verifyCode,
            'verifyUrl'  => $verifyUrl,
            'qrCode'     => $qrCode,
        ])->setPaper('a4', 'portrait');

        $filename = 'transkrip-magang-' . ($student->nim ?? $student->id) . '.pdf';
        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
