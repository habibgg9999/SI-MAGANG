<?php

namespace App\Http\Controllers;

use App\Mail\MentorAccountCreatedMail;
use App\Models\Company;
use App\Models\InternshipApplication;
use App\Models\User;
use App\Services\FileResponseService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoaSubmissionController extends Controller
{
    /**
     * Tampilkan form unggah LOA & isi data mentor lapangan.
     */
    public function showLoaForm(InternshipApplication $application): View|RedirectResponse
    {
        $user = Auth::user();

        // Hanya ketua kelompok yang bisa akses
        if ($application->group->leader_id !== $user->id) {
            abort(403, 'Hanya ketua kelompok yang dapat mengunggah LOA.');
        }

        if (!in_array($application->status, ['menunggu', 'diterima'])) {
            return back()->with('error', 'Hasil instansi (LOA / bukti penolakan) hanya bisa diunggah saat pengajuan berstatus Menunggu atau Diterima.');
        }

        return view('applications.upload_loa', compact('application', 'user'));
    }

    /**
     * Simpan hasil dari instansi: LOA Diterima (+ data mentor) ATAU Bukti Penolakan Instansi.
     */
    public function uploadLoa(
        Request $request,
        InternshipApplication $application,
        \App\Services\ApplicationSubmissionService $submissionService
    ): RedirectResponse {
        $user = Auth::user();

        if ($application->group->leader_id !== $user->id) {
            abort(403);
        }

        if (!in_array($application->status, ['menunggu', 'diterima'])) {
            return back()->with('error', 'Status pengajuan saat ini tidak memungkinkan pengunggahan hasil instansi.');
        }

        $decision = $request->input('decision', 'diterima');

        $rules = [
            'decision'         => ['nullable', 'in:diterima,ditolak'],
            'loa_file'         => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:5120'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ];

        if ($decision === 'diterima') {
            $rules['mentor_name']    = ['nullable', 'string', 'max:255'];
            $rules['mentor_email']   = ['nullable', 'email', 'max:255'];
            $rules['mentor_phone']   = ['nullable', 'string', 'max:20'];
            $rules['mentor_jabatan'] = ['nullable', 'string', 'max:100'];
        }

        $request->validate($rules, [
            'loa_file.required' => 'File surat LOA / bukti penolakan wajib diunggah.',
            'loa_file.mimes'    => 'File harus berformat PDF, JPG, JPEG, PNG, WEBP, DOC, atau DOCX.',
        ]);

        // Hapus file LOA/bukti lama jika diunggah ulang
        if ($application->loa_file) {
            Storage::disk('local')->delete($application->loa_file);
            Storage::disk('public')->delete($application->loa_file);
        }

        $loaPath = FileResponseService::storePrivateFile(
            $request->file('loa_file'),
            "loa/{$application->id}",
            ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx']
        );

        $application->loa_file        = $loaPath;
        $application->loa_uploaded_at = now();

        if ($decision === 'ditolak') {
            $reason = $request->input('rejection_reason') ?: 'Ditolak oleh instansi tujuan (bukti penolakan telah diunggah mahasiswa).';
            $application->save();

            if ($application->status === 'menunggu') {
                $submissionService->updateApplicationStatus(
                    application: $application,
                    targetStatus: 'ditolak',
                    reason: $reason,
                    actor: $user
                );
            }

            User::where('role', 'koordinator')->pluck('id')->each(function ($coordId) use ($application) {
                \App\Models\AppNotification::notifyUser(
                    $coordId,
                    'Penolakan Instansi Diunggah',
                    "Kelompok {$application->group?->name} mengunggah bukti penolakan dari {$application->company?->name}.",
                    'warning',
                    route('admin.dashboard')
                );
            });

            return redirect()->route('companies.index')
                ->with('success', 'Bukti penolakan instansi berhasil diunggah. Anda sekarang dapat memilih instansi magang lain.');
        }

        // Simpan data mentor sementara di notes jika diisi
        if ($request->filled('mentor_name') && $request->filled('mentor_email')) {
            $mentorData = json_encode([
                'name'    => $request->mentor_name,
                'email'   => $request->mentor_email,
                'phone'   => $request->mentor_phone,
                'jabatan' => $request->mentor_jabatan ?? 'Mentor Lapangan',
            ]);
            $mentorTag = "[MENTOR_DATA]:{$mentorData}";
            if ($application->notes && preg_match('/\[MENTOR_DATA\]:\{.+?\}/', $application->notes)) {
                $application->notes = preg_replace('/\[MENTOR_DATA\]:\{.+?\}/', $mentorTag, $application->notes, 1);
            } else {
                $application->notes = $application->notes
                    ? $application->notes . "\n{$mentorTag}"
                    : $mentorTag;
            }
        }
        $application->save();

        User::where('role', 'koordinator')->pluck('id')->each(function ($coordId) use ($application) {
            \App\Models\AppNotification::notifyUser(
                $coordId,
                'LOA Diterima Menunggu Persetujuan',
                "Kelompok {$application->group?->name} mengunggah LOA penerimaan dari {$application->company?->name}.",
                'info',
                route('admin.dashboard')
            );
        });

        return redirect()->route('dashboard')
            ->with('success', 'LOA berhasil diunggah! Koordinator akan memverifikasi LOA, mengaktifkan status diterima, dan membuatkan akun mentor industri.');
    }

    /**
     * [KOORDINATOR] Setujui LOA (transisikan menunggu -> diterima jika belum) + auto-create akun Mentor Mitra.
     */
    public function approveLoa(
        Request $request,
        InternshipApplication $application,
        \App\Services\ApplicationSubmissionService $submissionService
    ): RedirectResponse {
        if (!in_array(Auth::user()->role, ['koordinator'])) {
            abort(403);
        }

        if (!$application->loa_file) {
            return back()->with('error', 'LOA belum diunggah mahasiswa.');
        }

        // Parsing data mentor dari notes (opsional jika mahasiswa belum mendapat data mentor saat LOA)
        $mentorData = $this->parseMentorData($application->notes);

        // Cek konflik akun mentor terlebih dahulu sebelum mengubah status aplikasi menjadi 'diterima'
        $mentor = null;
        if ($mentorData) {
            $mentor = User::where('email', $mentorData['email'])->first();
            if ($mentor) {
                if ($mentor->role !== 'mentor_mitra') {
                    return back()->with('error', "Email {$mentor->email} sudah terdaftar dengan role '{$mentor->role}' dan tidak dapat dijadikan akun Mentor Mitra.");
                }
                if ($mentor->company_id !== null && (int) $mentor->company_id !== (int) $application->company_id) {
                    return back()->with('error', "Akun Mentor Mitra dengan email {$mentor->email} sudah terikat pada instansi mitra lain dan tidak dapat ditimpa.");
                }
            }
        }

        if ($application->status === 'menunggu') {
            try {
                $submissionService->updateApplicationStatus(
                    application: $application,
                    targetStatus: 'diterima',
                    reason: 'LOA resmi dari instansi diverifikasi dan disetujui oleh Koordinator.',
                    actor: Auth::user()
                );
                $application->refresh();
            } catch (\Throwable $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        if (!$mentorData) {
            if ($application->group?->leader_id) {
                \App\Models\AppNotification::notifyUser(
                    $application->group->leader_id,
                    'LOA Disetujui Koordinator',
                    "LOA magang kelompok Anda di {$application->company?->name} telah disetujui. Silakan lengkapi data mentor lapangan jika sudah tersedia.",
                    'success',
                    route('dashboard')
                );
            }

            return back()->with('success', 'LOA disetujui dan status pengajuan resmi DITERIMA. Data mentor belum diisi dan dapat dilengkapi menyusul.');
        }

        if (!$mentor) {
            // Auto-create akun mentor dengan password acak
            $randomPassword = Str::password(16, true, true, false);

            $mentor = User::create([
                'name'       => $mentorData['name'],
                'email'      => $mentorData['email'],
                'phone'      => $mentorData['phone'] ?? null,
                'username'   => Str::slug($mentorData['name']) . Str::random(4),
                'jabatan'    => $mentorData['jabatan'],
                'role'       => 'mentor_mitra',
                'company_id' => $application->company_id,
                'password'   => Hash::make($randomPassword),
            ]);

            // Kirim notifikasi email resmi berformat HTML ke mentor
            try {
                Mail::to($mentor->email)->send(new MentorAccountCreatedMail($mentor, $randomPassword, $application));
            } catch (\Exception $e) {
                // Jangan pernah mencatat password plaintext ke file log
                \Illuminate\Support\Facades\Log::warning("Mentor account created for {$mentor->email}, but welcome email failed to send: {$e->getMessage()}");
            }
        } elseif ($mentor->company_id === null) {
            $mentor->company_id = $application->company_id;
            $mentor->save();
        }

        // Binding mentor ke aplikasi
        $application->mentor_id = $mentor->id;
        $application->save();

        if ($application->group?->leader_id) {
            \App\Models\AppNotification::notifyUser(
                $application->group->leader_id,
                'LOA Disetujui Koordinator',
                "LOA magang kelompok Anda di {$application->company?->name} telah disetujui dan akun Mentor Mitra telah diaktifkan.",
                'success',
                route('dashboard')
            );
        }

        return back()->with('success',
            "LOA disetujui. Akun Mentor Mitra untuk {$mentor->name} berhasil dibuat/ditautkan. "
            . "Informasi login dikirim ke {$mentor->email}."
        );
    }

    public function downloadLoa(InternshipApplication $application): mixed
    {
        $user = Auth::user();
        $isMember = $application->group && $application->group->members()->where('user_id', $user->id)->exists();
        $isAssigned = $application->dpl_id === $user->id || $application->mentor_id === $user->id;
        $isStaff = in_array($user->role, ['koordinator', 'tu', 'kaprodi', 'cdc']);

        if (!$isMember && !$isAssigned && !$isStaff) {
            abort(403);
        }

        $path = $application->loa_file;
        if (!$path) {
            return back()->with('error', 'File LOA belum tersedia.');
        }

        return FileResponseService::streamFile($path, "LOA_Kelompok_{$application->id}")
            ?? back()->with('error', 'File LOA tidak ditemukan.');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function parseMentorData(?string $notes): ?array
    {
        if (!$notes) return null;

        preg_match('/\[MENTOR_DATA\]:(\{.+?\})/', $notes, $matches);
        if (empty($matches[1])) return null;

        $data = json_decode($matches[1], true);
        return is_array($data) && isset($data['email']) ? $data : null;
    }
}
