<?php

namespace App\Http\Controllers;

use App\Models\DocumentVerification;
use App\Models\InternshipEvaluation;
use App\Models\User;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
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
        if ((int) $evaluation->student_id !== (int) $user->id && !in_array($user->role, ['koordinator', 'kaprodi', 'tu'], true)) {
            abort(403);
        }

        if ($user->isKaprodi() && filled($user->prodi) && !User::matchesProdi($evaluation->student?->prodi, $user->prodi)) {
            abort(403, 'Anda hanya dapat mengunduh transkrip mahasiswa dari Program Studi Anda.');
        }

        if (!$evaluation->isFullyEvaluated()) {
            return back()->with('error', 'Transkrip nilai hanya dapat diunduh setelah penilaian Mentor dan DPL lengkap.');
        }

        $student = $evaluation->student;
        $verifyCode = "SKM-EVAL-{$evaluation->id}";
        $verifyUrl  = url("/verify-letter/{$verifyCode}");
        $qrCode     = QrCodeService::svgBase64($verifyUrl, 90);

        $coordinator = $user->isKoordinator()
            ? $user
            : User::where('role', 'koordinator')->where('is_active', true)->orderBy('id')->first();
        $signatoryName  = $coordinator?->name ?? 'Koordinator Magang';
        $signatoryNip   = $coordinator?->nip ?? null;
        $signatoryTitle = $coordinator?->jabatan ?: 'Koordinator Program Magang';

        DocumentVerification::updateOrCreate(
            ['verification_code' => $verifyCode],
            [
                'document_type'   => 'transkrip_magang',
                'document_title'  => 'Surat Keterangan & Transkrip Nilai Magang',
                'document_number' => 'SKM/' . now()->format('Y') . '/' . str_pad((string) $evaluation->id, 4, '0', STR_PAD_LEFT) . '/' . (preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($student->nim ?? $student->id)) ?: $student->id),
                'user_id'         => $student->id,
                'student_name'    => $student->name,
                'student_nim'     => $student->nim ?? '-',
                'student_prodi'   => $student->prodi ?? 'Teknik Informatika',
                'company_name'    => $evaluation->application?->company?->name ?? 'Mitra Program Magang',
                'signatory_name'  => $signatoryName,
                'signatory_nip'   => $signatoryNip,
                'signatory_title' => $signatoryTitle,
                'issued_at'       => now(),
                'metadata'        => ['evaluation_id' => $evaluation->id],
            ]
        );

        $pdf = Pdf::loadView('pdf.student_transcript', [
            'evaluation'     => $evaluation->load(['student', 'application.company', 'application.dpl', 'application.mentor']),
            'verifyCode'     => $verifyCode,
            'verifyUrl'      => $verifyUrl,
            'qrCode'         => $qrCode,
            'signatoryName'  => $signatoryName,
            'signatoryNip'   => $signatoryNip,
            'signatoryTitle' => $signatoryTitle,
        ])->setPaper('a4', 'portrait');

        $safeNim  = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($student->nim ?? $student->id)) ?: (string) $student->id;
        $filename = "transkrip-magang-{$safeNim}.pdf";
        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
