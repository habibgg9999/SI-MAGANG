<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\AppNotification;
use App\Models\DocumentVerification;
use App\Models\InternshipApplication;
use App\Models\User;
use App\Services\FileResponseService;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

        $dpl = User::findOrFail($request->dpl_id);

        if ($dpl->role !== 'dpl' || !($dpl->is_active ?? true)) {
            return back()->with('error', 'User yang dipilih bukan DPL aktif.');
        }

        $previousDplId = null;
        $letterPath = null;
        $errorMessage = null;

        DB::transaction(function () use ($application, $dpl, &$previousDplId, &$letterPath, &$errorMessage): void {
            $lockedApp = InternshipApplication::where('id', $application->id)->lockForUpdate()->firstOrFail();

            if ($lockedApp->status !== 'diterima') {
                $errorMessage = 'Plotting DPL hanya dapat dilakukan untuk pengajuan yang sudah berstatus Diterima.';
                return;
            }

            $previousDplId = $lockedApp->dpl_id ? (int) $lockedApp->dpl_id : null;
            $lockedApp->dpl_id = $dpl->id;
            $lockedApp->save();

            // Cabut QR lama yang tidak memakai kode deterministik aplikasi ini agar QR DPL sebelumnya tidak tetap valid
            DocumentVerification::where('document_type', 'surat_tugas_dpl')
                ->where('verification_code', '!=', "ST-DPL-APP-{$lockedApp->id}")
                ->where(function ($q) use ($lockedApp, $previousDplId) {
                    $q->where('metadata->application_id', $lockedApp->id);
                    if ($previousDplId) {
                        $q->orWhere(function ($sub) use ($lockedApp, $previousDplId) {
                            $sub->where('user_id', $previousDplId)
                                ->where('company_name', $lockedApp->company?->name ?? 'Mitra Industri');
                        });
                    }
                })
                ->delete();

            // Generate Surat Tugas DPL ber-QR Code deterministik & catat di DocumentVerification
            $letterPath = $this->generateDplAssignmentLetter($lockedApp, $dpl);
            if ($letterPath) {
                // Hapus surat tugas lama HANYA jika path aman berada di folder dpl-letters/ dan bukan aset dummy bersama
                if (preg_match('/\[DPL_LETTER\]:([^\r\n]+)/i', $lockedApp->notes ?? '', $oldMatch)) {
                    $oldPath = ltrim(str_replace('\\', '/', trim($oldMatch[1])), '/');
                    if (
                        $oldPath !== $letterPath
                        && str_starts_with($oldPath, 'dpl-letters/')
                        && !str_contains($oldPath, '..')
                    ) {
                        FileResponseService::safeDelete($oldPath);
                    }
                }

                $tag = "[DPL_LETTER]:{$letterPath}";
                $cleanedNotes = trim((string) preg_replace('/\[DPL_LETTER\]:[^\r\n]*/i', '', (string) ($lockedApp->notes ?? '')));
                $lockedApp->notes = $cleanedNotes !== '' ? $cleanedNotes . "\n{$tag}" : $tag;
                $lockedApp->save();
            }
        });

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        $application->refresh();
        $application->loadMissing(['group.activeMembers', 'company']);

        AdminAuditLog::record(
            $previousDplId && $previousDplId !== (int) $dpl->id ? 'dpl.reassigned' : 'dpl.assigned',
            "Plotting DPL {$dpl->name} untuk kelompok {$application->group?->name} di {$application->company?->name}.",
            $application,
            [
                'old_dpl_id'  => $previousDplId,
                'dpl_id'      => $dpl->id,
                'dpl_name'    => $dpl->name,
                'letter_path' => $letterPath,
            ]
        );

        AppNotification::notifyUser(
            $dpl->id,
            'Penugasan DPL Baru',
            "Anda ditugaskan membimbing kelompok {$application->group?->name} di {$application->company?->name}.",
            'info',
            route('dpl.dashboard')
        );

        if ($previousDplId && $previousDplId !== (int) $dpl->id) {
            AppNotification::notifyUser(
                $previousDplId,
                'Pembaruan Penugasan DPL',
                "Penugasan bimbingan kelompok {$application->group?->name} di {$application->company?->name} telah dialihkan ke {$dpl->name}.",
                'warning',
                route('dpl.dashboard')
            );
        }

        $memberIds = $application->group
            ? $application->group->activeMembers()->pluck('user_id')->push($application->group->leader_id)
            : collect();
        $memberIds->filter()->unique()->each(function ($studentId) use ($dpl, $application) {
            AppNotification::notifyUser(
                (int) $studentId,
                'Dosen Pembimbing Lapangan Ditugaskan',
                "{$dpl->name} telah ditugaskan sebagai Dosen Pembimbing Lapangan (DPL) Anda di {$application->company?->name}.",
                'success',
                route('consultations.index')
            );
        });

        if (!$letterPath) {
            return back()->with('warning', "DPL {$dpl->name} berhasil ditugaskan, namun Surat Tugas PDF gagal diterbitkan otomatis. Silakan ulangi penugasan atau cetak manual.");
        }

        $verb = ($previousDplId && $previousDplId !== (int) $dpl->id) ? 'dialihkan ke' : 'berhasil ditugaskan:';
        return back()->with('success',
            "DPL {$verb} {$dpl->name}. Surat Tugas ber-QR otomatis diterbitkan."
        );
    }

    /**
     * Download Surat Tugas DPL.
     */
    public function downloadDplLetter(InternshipApplication $application): mixed
    {
        $user = Auth::user();
        if ($user->role === 'dpl' && (int) $application->dpl_id !== (int) $user->id) {
            abort(403);
        } elseif (!in_array($user->role, ['koordinator', 'dpl', 'tu', 'kaprodi'], true)) {
            abort(403);
        }

        if ($user->isKaprodi() && filled($user->prodi)) {
            $application->loadMissing('group.activeUsers', 'group.leader');
            $members = $application->group?->activeUsers ?? collect();
            $matches = $members->contains(fn ($m) => User::matchesProdi($m->prodi, $user->prodi))
                || User::matchesProdi($application->group?->leader?->prodi, $user->prodi);
            if (!$matches) {
                abort(403, 'Anda hanya dapat mengunduh surat tugas DPL untuk Program Studi Anda.');
            }
        }

        if (!$application->dpl_id) {
            return back()->with('error', 'DPL belum ditugaskan pada pengajuan ini.');
        }

        preg_match('/\[DPL_LETTER\]:([^\r\n]+)/i', $application->notes ?? '', $matches);
        $path = isset($matches[1]) ? ltrim(str_replace('\\', '/', trim($matches[1])), '/') : null;

        if (!$path || !str_starts_with($path, 'dpl-letters/') || str_contains($path, '..')) {
            return back()->with('error', 'Surat tugas belum tersedia.');
        }

        return FileResponseService::streamFile($path, "Surat_Tugas_DPL_{$application->id}")
            ?? back()->with('error', 'Surat tugas belum tersedia.');
    }

    // ── Helper ───────────────────────────────────────────────────────────────

    private function generateDplAssignmentLetter(InternshipApplication $application, User $dpl): ?string
    {
        try {
            $verifyCode = "ST-DPL-APP-{$application->id}";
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
            DocumentVerification::updateOrCreate(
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
