<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentVerification;
use App\Models\InternshipEvaluation;
use App\Models\User;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Barryvdh\DomPDF\Facade\Pdf;

class InternalEvaluationController extends Controller
{
    /**
     * Rekap nilai semua mahasiswa (koordinator only).
     */
    public function index(Request $request)
    {
        $query = InternshipEvaluation::with([
            'student',
            'application.company',
        ]);

        if ($request->filled('prodi')) {
            $query->whereHas('student', fn($q) => $q->where('prodi', $request->prodi));
        }
        if ($request->filled('angkatan')) {
            $query->whereHas('student', fn($q) => $q->where('angkatan', $request->angkatan));
        }
        if ($request->filled('status')) {
            if ($request->status === 'complete') {
                $query->whereNotNull('final_combined_score');
            } elseif ($request->status === 'pending') {
                $query->whereNull('final_combined_score');
            }
        }

        $evaluations = $query->latest()->paginate(20)->withQueryString();

        $stats = [
            'total'    => InternshipEvaluation::count(),
            'complete' => InternshipEvaluation::whereNotNull('final_combined_score')->count(),
            'pending'  => InternshipEvaluation::whereNull('final_combined_score')->count(),
            'avg'      => round(InternshipEvaluation::whereNotNull('final_combined_score')->avg('final_combined_score') ?? 0, 2),
        ];

        $prodis    = \App\Models\User::whereNotNull('prodi')->distinct()->pluck('prodi');
        $angkatans = \App\Models\User::whereNotNull('angkatan')->distinct()->orderByDesc('angkatan')->pluck('angkatan');

        return view('admin.evaluations.index', compact('evaluations', 'stats', 'prodis', 'angkatans'));
    }

    /**
     * Ekspor rekap nilai ke .xlsx
     */
    public function exportExcel(Request $request)
    {
        $evaluations = $this->applyExportFilters(
            InternshipEvaluation::with(['student', 'application.company']),
            $request,
            defaultCompleteOnly: true
        )->get();

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Nilai Magang');

        // Header styling
        $headerFill = [
            'fillType'   => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '0E3D32'],
        ];
        $headerFont = ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11];

        $headers = [
            'A1' => 'No',
            'B1' => 'Nama Mahasiswa',
            'C1' => 'NIM',
            'D1' => 'Program Studi',
            'E1' => 'Angkatan',
            'F1' => 'Instansi/Perusahaan',
            'G1' => 'Nilai Mentor (50%)',
            'H1' => 'Nilai DPL (50%)',
            'I1' => 'Nilai Akhir',
            'J1' => 'Huruf Mutu',
            'K1' => 'SKS MBKM',
            'L1' => 'Status Evaluasi',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
            $sheet->getStyle($cell)->applyFromArray([
                'font'      => $headerFont,
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0E3D32']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
        }

        // Auto-width header row
        $sheet->getRowDimension(1)->setRowHeight(20);

        // Data rows
        foreach ($evaluations as $i => $eval) {
            $row     = $i + 2;
            $student = $eval->student;
            $company = $eval->application?->company;

            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValueExplicit("B{$row}", (string) \App\Helpers\ExportSanitizer::cell($student?->name ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$row}", (string) \App\Helpers\ExportSanitizer::cell((string) ($student?->nim ?? '-')), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$row}", (string) \App\Helpers\ExportSanitizer::cell($student?->prodi ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$row}", (string) \App\Helpers\ExportSanitizer::cell((string) ($student?->angkatan ?? '-')), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$row}", (string) \App\Helpers\ExportSanitizer::cell($company?->name ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValue("G{$row}", $eval->mentor_final_score !== null ? number_format($eval->mentor_final_score, 2) : '-');
            $sheet->setCellValue("H{$row}", $eval->dpl_final_score !== null ? number_format($eval->dpl_final_score, 2) : '-');
            $sheet->setCellValue("I{$row}", $eval->final_combined_score !== null ? number_format($eval->final_combined_score, 2) : '-');
            $sheet->setCellValueExplicit("J{$row}", (string) ($eval->grade_letter ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValue("K{$row}", $eval->mbkm_credits_converted ?? 20);
            $sheet->setCellValueExplicit("L{$row}", $eval->isFullyEvaluated() ? 'Selesai' : 'Belum Lengkap', DataType::TYPE_STRING);

            // Zebra striping
            if ($row % 2 === 0) {
                $sheet->getStyle("A{$row}:L{$row}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EAF2EC']],
                ]);
            }
        }

        // Auto column widths
        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer   = new Xlsx($spreadsheet);
        $filename = 'rekap-nilai-magang-' . now()->format('Ymd-His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Ekspor Berita Acara Penilaian (PDF ber-QR SVG — anti crash Dompdf).
     */
    public function exportBeritaAcaraPdf(Request $request)
    {
        $evaluations = $this->applyExportFilters(
            InternshipEvaluation::with(['student', 'application.company']),
            $request,
            defaultCompleteOnly: true
        )->get();

        $scopeHash      = strtoupper(substr(hash('sha256', ($request->prodi ?? 'ALL') . '|' . ($request->angkatan ?? 'ALL') . '|' . ($request->status ?? 'complete') . '|' . now()->format('Y-m')), 0, 8));
        $verifyCode     = "BAN-{$scopeHash}";
        $verifyUrl      = url('/verify-letter/' . $verifyCode);
        $documentNumber = 'BA-NILAI/' . now()->format('Ymd') . '/' . substr($scopeHash, 0, 4);

        // QR Code sebagai SVG Base64 (bebas ext-gd)
        $qrCode = QrCodeService::svgBase64($verifyUrl, 90);

        $coordinator = Auth::user();
        $kaprodiQuery = User::where('role', 'kaprodi')->where('is_active', true);
        if ($request->filled('prodi')) {
            $kaprodiQuery->matchesProdi($request->prodi);
        }
        $kaprodi = $kaprodiQuery->orderBy('id')->first()
            ?? User::where('role', 'kaprodi')->where('is_active', true)->orderBy('id')->first();

        DocumentVerification::updateOrCreate(
            ['verification_code' => $verifyCode],
            [
                'document_type'   => 'berita_acara_nilai',
                'document_title'  => 'Berita Acara Rekapitulasi Nilai Magang',
                'document_number' => $documentNumber,
                'user_id'         => Auth::id(),
                'student_name'    => 'Rekapitulasi Mahasiswa Magang',
                'student_nim'     => null,
                'student_prodi'   => $request->prodi ?? 'Semua Program Studi',
                'company_name'    => 'Seluruh Mitra Industri',
                'signatory_name'  => $coordinator?->name ?? 'Koordinator Magang',
                'signatory_nip'   => $coordinator?->nip ?? null,
                'signatory_title' => $coordinator?->jabatan ?? 'Koordinator Program Magang',
                'issued_at'       => now(),
            ]
        );

        $pdf = Pdf::loadView('pdf.berita_acara_nilai', [
            'evaluations'     => $evaluations,
            'qrCode'          => $qrCode,
            'verifyCode'      => $verifyCode,
            'documentNumber'  => $documentNumber,
            'filterProdi'     => $request->prodi ?? null,
            'coordinatorName' => $coordinator?->name ?? 'Koordinator Program Magang',
            'coordinatorNip'  => $coordinator?->nip ?? null,
            'kaprodiName'     => $kaprodi?->name ?? 'Ketua Program Studi',
            'kaprodiNip'      => $kaprodi?->nip ?? null,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('berita-acara-penilaian-' . now()->format('Ymd') . '.pdf');
    }

    /**
     * Ekspor CSV dengan UTF-8 BOM agar Excel tidak mojibake.
     */
    public function exportCsv(Request $request)
    {
        $evaluations = $this->applyExportFilters(
            InternshipEvaluation::with(['student', 'application.company', 'application.mentor', 'application.dpl']),
            $request,
            defaultCompleteOnly: false
        )->get();

        $filename = 'Rekap_Nilai_Magang_TI_' . now()->format('d-m-Y') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'no-cache, no-store, must-revalidate',
        ];

        return response()->stream(function () use ($evaluations) {
            $output = fopen('php://output', 'w');

            // UTF-8 BOM — wajib agar Excel Windows tidak garbled
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Header kolom
            fputcsv($output, [
                'NIM',
                'Nama Mahasiswa',
                'Program Studi',
                'Angkatan',
                'Instansi / Perusahaan',
                'Nama Mentor PT',
                'Nilai Mitra — Soft Skills',
                'Nilai Mitra — Hard Skills',
                'Nilai Mitra (50%)',
                'Nama DPL',
                'Nilai DPL — Logbook',
                'Nilai DPL — Laporan',
                'Nilai DPL — Sidang',
                'Nilai DPL (50%)',
                'Nilai Akhir',
                'Huruf Mutu',
                'Konversi SKS MBKM',
                'Status Evaluasi',
            ]);

            foreach ($evaluations as $eval) {
                fputcsv($output, \App\Helpers\ExportSanitizer::row([
                    $eval->student?->nim ?? '-',
                    $eval->student?->name ?? '-',
                    $eval->student?->prodi ?? '-',
                    $eval->student?->angkatan ?? '-',
                    $eval->application?->company?->name ?? '-',
                    $eval->application?->mentor?->name ?? '-',
                    $eval->mentor_softskills_score ?? '-',
                    $eval->mentor_hardskills_score ?? '-',
                    $eval->mentor_final_score !== null ? number_format($eval->mentor_final_score, 2) : '-',
                    $eval->application?->dpl?->name ?? '-',
                    $eval->dpl_logbook_score ?? '-',
                    $eval->dpl_report_score  ?? '-',
                    $eval->dpl_defense_score ?? '-',
                    $eval->dpl_final_score !== null ? number_format($eval->dpl_final_score, 2) : '-',
                    $eval->final_combined_score !== null ? number_format($eval->final_combined_score, 2) : '-',
                    $eval->grade_letter ?? '-',
                    $eval->mbkm_credits_converted ?? 20,
                    $eval->isFullyEvaluated() ? 'Selesai' : 'Belum Lengkap',
                ]));
            }

            fclose($output);
        }, 200, $headers);
    }

    private function applyExportFilters($query, Request $request, bool $defaultCompleteOnly = false)
    {
        $query->when($request->filled('prodi'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('prodi', $request->prodi)))
            ->when($request->filled('angkatan'), fn ($q) => $q->whereHas('student', fn ($s) => $s->where('angkatan', $request->angkatan)));

        $status = $request->input('status');
        if ($status === 'complete') {
            $query->whereNotNull('final_combined_score');
        } elseif ($status === 'pending') {
            $query->whereNull('final_combined_score');
        } elseif ($defaultCompleteOnly) {
            $query->whereNotNull('final_combined_score');
        }

        return $query;
    }
}
