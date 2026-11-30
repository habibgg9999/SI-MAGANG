<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InternshipApplication;
use App\Models\User;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DplPlottingController extends Controller
{
    /**
     * Halaman plotting manual DPL per pengajuan magang.
     */
    public function index(): View
    {
        // Pengajuan yang diterima dan belum punya DPL
        $unassigned = InternshipApplication::with(['group.members', 'company'])
            ->where('status', 'diterima')
            ->whereNull('dpl_id')
            ->latest()
            ->get();

        // Pengajuan yang sudah punya DPL
        $assigned = InternshipApplication::with(['group.members', 'company', 'dpl'])
            ->where('status', 'diterima')
            ->whereNotNull('dpl_id')
            ->latest()
            ->paginate(10);

        // Daftar user dengan role DPL
        $dplUsers = User::where('role', 'dpl')
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'nip', 'jabatan']);

        return view('admin.plotting_dpl', compact('unassigned', 'assigned', 'dplUsers'));
    }

    /**
     * Simpan penugasan DPL ke pengajuan.
     */
    public function assign(Request $request, InternshipApplication $application): RedirectResponse
    {
        $request->validate([
            'dpl_id' => ['required', 'exists:users,id'],
        ], [
            'dpl_id.required' => 'Pilih Dosen Pembimbing Lapangan terlebih dahulu.',
            'dpl_id.exists'   => 'DPL yang dipilih tidak ditemukan.',
        ]);

        $dpl = User::findOrFail($request->dpl_id);

        if ($dpl->role !== 'dpl') {
            return back()->with('error', 'User yang dipilih bukan DPL.');
        }

        $application->dpl_id = $dpl->id;
        $application->save();

        // Generate Surat Tugas DPL ber-QR Code
        $letterPath = $this->generateDplAssignmentLetter($application, $dpl);
        if ($letterPath) {
            // Simpan path surat tugas (bisa ditambahkan kolom di tabel jika perlu)
            // Untuk sementara simpan ke notes
            $tag = "[DPL_LETTER]:{$letterPath}";
            $application->notes = $application->notes
                ? $application->notes . "\n{$tag}"
                : $tag;
            $application->save();
        }

        return back()->with('success',
            "DPL {$dpl->name} berhasil ditugaskan. Surat Tugas otomatis diterbitkan."
        );
    }

    /**
     * Download Surat Tugas DPL.
     */
    public function downloadDplLetter(InternshipApplication $application): mixed
    {
        preg_match('/\[DPL_LETTER\]:(.+)/', $application->notes ?? '', $matches);
        $path = $matches[1] ?? null;

        if (!$path || !Storage::disk('public')->exists($path)) {
            return back()->with('error', 'Surat tugas belum tersedia.');
        }

        $filename = basename($path);
        return response(Storage::disk('public')->get($path), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    // ── Helper ───────────────────────────────────────────────────────────────

    private function generateDplAssignmentLetter(InternshipApplication $application, User $dpl): ?string
    {
        try {
            $verifyCode = Str::upper(Str::random(12));
            $verifyUrl  = url("/verify-letter/{$verifyCode}");

            // QR SVG Base64 — bebas ext-gd
            $qrCode = QrCodeService::svgBase64($verifyUrl, 95);

            $pdf = Pdf::loadView('pdf.surat_tugas_dpl', [
                'application'    => $application->load(['group.members', 'company']),
                'dpl'            => $dpl,
                'company'        => $application->company,
                'group'          => $application->group()->with('members')->first(),
                'verifyCode'     => $verifyCode,
                'verifyUrl'      => $verifyUrl,
                'qrCode'         => $qrCode,
                'issuedAt'       => now()->translatedFormat('d F Y'),
                'issuedBy'       => Auth::user()->name,
                'kota'           => config('app.kota_kampus', 'Kota Kampus'),
                'nipCoordinator' => Auth::user()->nip ?? null,
            ])->setPaper('a4', 'portrait');

            $filename  = "surat-tugas-dpl-{$dpl->id}-app-{$application->id}.pdf";
            $path      = "dpl-letters/{$filename}";
            Storage::disk('public')->put($path, $pdf->output());

            return $path;
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("DPL letter generation failed: " . $e->getMessage());
            return null;
        }
    }
}
