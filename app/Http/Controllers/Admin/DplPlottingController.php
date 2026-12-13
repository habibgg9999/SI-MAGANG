<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InternshipApplication;
use App\Models\User;
use App\Services\FileResponseService;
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
        $unassigned = InternshipApplication::with(['group.activeUsers', 'group.activeMembers.user', 'company'])
            ->where('status', 'diterima')
            ->whereNull('dpl_id')
            ->latest()
            ->get();

        // Pengajuan yang sudah punya DPL
        $assigned = InternshipApplication::with(['group.activeUsers', 'group.activeMembers.user', 'company', 'dpl'])
            ->where('status', 'diterima')
            ->whereNotNull('dpl_id')
            ->latest()
            ->paginate(10);

        // Daftar user aktif dengan role DPL
        $dplUsers = User::where('role', 'dpl')
            ->where('is_active', true)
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

        if ($application->status !== 'diterima') {
            return back()->with('error', 'Plotting DPL hanya dapat dilakukan untuk pengajuan yang sudah berstatus Diterima.');
        }

        $dpl = User::findOrFail($request->dpl_id);

        if ($dpl->role !== 'dpl' || !($dpl->is_active ?? true)) {
            return back()->with('error', 'User yang dipilih bukan DPL aktif.');
        }

        $application->dpl_id = $dpl->id;
        $application->save();

        // Generate Surat Tugas DPL ber-QR Code & catat di DocumentVerification
        $letterPath = $this->generateDplAssignmentLetter($application, $dpl);
        if ($letterPath) {
            // Hapus surat tugas lama jika ada agar tidak menumpuk di storage/notes
            if (preg_match('/\[DPL_LETTER\]:(.+)/', $application->notes ?? '', $oldMatch)) {
                $oldPath = trim($oldMatch[1]);
                if ($oldPath !== $letterPath) {
                    Storage::disk('local')->delete($oldPath);
                    Storage::disk('public')->delete($oldPath);
                }
            }

            $tag = "[DPL_LETTER]:{$letterPath}";
            if ($application->notes && preg_match('/\[DPL_LETTER\]:.+/', $application->notes)) {
                $application->notes = preg_replace('/\[DPL_LETTER\]:.+/', $tag, $application->notes, 1);
            } else {
                $application->notes = $application->notes
                    ? $application->notes . "\n{$tag}"
                    : $tag;
            }
            $application->save();
        }

        \App\Models\AppNotification::notifyUser(
            $dpl->id,
            'Penugasan DPL Baru',
            "Anda ditugaskan membimbing kelompok {$application->group?->name} di {$application->company?->name}.",
            'info',
            route('dpl.dashboard')
        );

        if (!$letterPath) {
            return back()->with('warning', "DPL {$dpl->name} berhasil ditugaskan, namun Surat Tugas PDF gagal diterbitkan otomatis. Silakan ulangi penugasan atau cetak manual.");
        }

        return back()->with('success',
            "DPL {$dpl->name} berhasil ditugaskan. Surat Tugas ber-QR otomatis diterbitkan."
        );
    }

    /**
     * Download Surat Tugas DPL.
     */
    public function downloadDplLetter(InternshipApplication $application): mixed
    {
        $user = Auth::user();
        if ($user->role === 'dpl' && $application->dpl_id !== $user->id) {
            abort(403);
        } elseif (!in_array($user->role, ['koordinator', 'dpl', 'tu', 'kaprodi'])) {
            abort(403);
        }

        preg_match('/\[DPL_LETTER\]:(.+)/', $application->notes ?? '', $matches);
        $path = isset($matches[1]) ? trim($matches[1]) : null;

        if (!$path) {
            return back()->with('error', 'Surat tugas belum tersedia.');
        }

        return FileResponseService::streamFile($path, "Surat_Tugas_DPL_{$application->id}")
            ?? back()->with('error', 'Surat tugas belum tersedia.');
    }

    // ── Helper ───────────────────────────────────────────────────────────────

    private function generateDplAssignmentLetter(InternshipApplication $application, User $dpl): ?string
    {
        try {
            $verifyCode = Str::upper(Str::random(12));
            $verifyUrl  = url("/verify-letter/{$verifyCode}");
            $docNumber  = 'ST-DPL/' . now()->format('Ymd') . "/{$application->id}";

            // QR SVG Base64 — bebas ext-gd
            $qrCode = QrCodeService::svgBase64($verifyUrl, 95);
            $group  = $application->group()->with(['activeUsers', 'activeMembers.user', 'leader'])->first();

            $pdf = Pdf::loadView('pdf.surat_tugas_dpl', [
                'application'    => $application->load(['group.activeUsers', 'group.activeMembers.user', 'company']),
                'dpl'            => $dpl,
                'company'        => $application->company,
                'group'          => $group,
                'documentNumber' => $docNumber,
                'verifyCode'     => $verifyCode,
                'verifyUrl'      => $verifyUrl,
                'qrCode'         => $qrCode,
                'issuedAt'       => now()->translatedFormat('d F Y'),
                'issuedBy'       => Auth::user()->name,
                'kota'           => config('app.kota_kampus', 'Lhokseumawe'),
                'nipCoordinator' => Auth::user()->nip ?? null,
            ])->setPaper('a4', 'portrait');

            $filename  = "surat-tugas-dpl-{$dpl->id}-app-{$application->id}.pdf";
            $path      = "dpl-letters/{$filename}";
            Storage::disk('local')->put($path, $pdf->output());

            // Catat ke tabel document_verifications agar QR Code pada PDF terverifikasi sah
            \App\Models\DocumentVerification::updateOrCreate(
                ['verification_code' => $verifyCode],
                [
                    'document_type'   => 'surat_tugas_dpl',
                    'document_title'  => 'Surat Tugas Dosen Pembimbing Lapangan',
                    'document_number' => $docNumber,
                    'user_id'         => $dpl->id,
                    'student_name'    => $group?->leader?->name ?? ($group?->name ?? 'Kelompok Magang'),
                    'student_nim'     => $group?->leader?->nim ?? '-',
                    'student_prodi'   => $group?->leader?->prodi ?? $dpl->prodi ?? 'Teknik Informatika',
                    'company_name'    => $application->company?->name ?? 'Mitra Industri',
                    'signatory_name'  => Auth::user()->name,
                    'signatory_nip'   => Auth::user()->nip ?? null,
                    'signatory_title' => Auth::user()->jabatan ?? 'Koordinator Program Magang',
                    'issued_at'       => now(),
                    'metadata'        => [
                        'application_id' => $application->id,
                        'dpl_id'         => $dpl->id,
                        'file_path'      => $path,
                    ],
                ]
            );

            return $path;
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("DPL letter generation failed: " . $e->getMessage());
            return null;
        }
    }
}
