<?php

namespace App\Http\Controllers;

use App\Mail\MentorAccountCreatedMail;
use App\Models\AdminAuditLog;
use App\Models\AppNotification;
use App\Models\Company;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\User;
use App\Services\FileResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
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
        if ((int) $application->group?->leader_id !== (int) $user->id) {
            abort(403, 'Hanya ketua kelompok yang dapat mengunggah LOA.');
        }

        if (!in_array($application->status, ['menunggu', 'diterima'])) {
            return back()->with('error', 'Hasil instansi (LOA / bukti penolakan) hanya bisa diunggah saat pengajuan berstatus Menunggu atau Diterima.');
        }

        if ($application->status === 'diterima' && $application->mentor_id !== null) {
            return redirect()->route('dashboard')->with('info', 'LOA telah disetujui dan akun Mentor Mitra sudah aktif.');
        }

        if ($application->status === 'menunggu' && !$this->hasApprovedCdcDocument($application)) {
            return redirect()->route('documents.upload')
                ->with('error', 'Unggah hasil instansi (LoA / Penolakan) baru dibuka setelah Surat Permohonan Magang (CDC) diterbitkan.');
        }

        $savedMentor = $this->parseMentorData($application->notes);

        return view('applications.upload_loa', compact('application', 'user', 'savedMentor'));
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

        if ((int) $application->group?->leader_id !== (int) $user->id) {
            abort(403);
        }

        if (!in_array($application->status, ['menunggu', 'diterima'], true)) {
            return back()->with('error', 'Status pengajuan saat ini tidak memungkinkan pengunggahan hasil instansi.');
        }

        if ($application->status === 'menunggu' && !$this->hasApprovedCdcDocument($application)) {
            return redirect()->route('documents.upload')
                ->with('error', 'Hasil instansi (LoA / bukti penolakan) hanya dapat diunggah setelah Surat Permohonan Magang (CDC) diterbitkan.');
        }

        // Gunakan ?: agar parameter kosong (decision= -> null oleh ConvertEmptyStringsToNull) tetap dipaksa 'diterima'
        $decision = $request->input('decision') ?: 'diterima';

        if ($application->status === 'diterima' && $decision === 'ditolak') {
            return back()->with('error', 'Pengajuan yang sudah berstatus Diterima tidak dapat diubah menjadi Ditolak. Gunakan fitur Permintaan Pembatalan di Dashboard dengan persetujuan Koordinator.');
        }

        if ($application->status === 'diterima' && $application->mentor_id !== null) {
            return back()->with('error', 'LOA dan data Mentor Mitra sudah terverifikasi final dan tidak dapat diubah lagi oleh mahasiswa.');
        }

        if ($application->status === 'diterima' && !empty($application->loa_file) && $request->hasFile('loa_file')) {
            return back()->with('error', 'Berkas LOA yang sudah tersimpan dan disetujui Koordinator tidak dapat diganti. Anda hanya dapat melengkapi data mentor jika belum tertaut.');
        }

        $hasExistingLoa = !empty($application->loa_file);
        $loaRule = ($decision === 'diterima' && $hasExistingLoa)
            ? ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:5120']
            : ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:5120'];

        $rules = [
            'decision'         => ['nullable', 'in:diterima,ditolak'],
            'loa_file'         => $loaRule,
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ];

        if ($decision === 'diterima') {
            $rules['mentor_name']    = ['nullable', 'required_with:mentor_email', 'string', 'max:255'];
            $rules['mentor_email']   = ['nullable', 'required_with:mentor_name', 'email', 'max:255'];
            $rules['mentor_phone']   = ['nullable', 'string', 'max:20'];
            $rules['mentor_jabatan'] = ['nullable', 'string', 'max:100'];
        }

        $request->validate($rules, [
            'loa_file.required'          => 'File surat LOA / bukti penolakan wajib diunggah.',
            'loa_file.mimes'             => 'File harus berformat PDF, JPG, JPEG, PNG, WEBP, DOC, atau DOCX.',
            'mentor_name.required_with'  => 'Nama lengkap mentor wajib diisi jika email mentor diisi.',
            'mentor_email.required_with' => 'Email kantor mentor wajib diisi jika nama mentor diisi.',
        ]);

        $newLoaPath = null;
        $oldLoaPath = $application->loa_file;
        if ($request->hasFile('loa_file')) {
            $newLoaPath = FileResponseService::storePrivateFile(
                $request->file('loa_file'),
                "loa/{$application->id}",
                ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx']
            );
        }

        if ($decision === 'ditolak') {
            $reason = $request->input('rejection_reason') ?: 'Ditolak oleh instansi tujuan (bukti penolakan telah diunggah mahasiswa).';

            try {
                if ($application->status === 'menunggu') {
                    $submissionService->updateApplicationStatus(
                        application: $application,
                        targetStatus: 'ditolak',
                        reason: $reason,
                        actor: $user
                    );
                    $application->refresh();
                }
            } catch (\Throwable $e) {
                if ($newLoaPath) {
                    FileResponseService::safeDelete($newLoaPath, ['local']);
                }
                return back()->with('error', $e->getMessage());
            }

            if ($newLoaPath) {
                if ($oldLoaPath) {
                    FileResponseService::safeDelete($oldLoaPath);
                }
                $application->loa_file        = $newLoaPath;
                $application->loa_uploaded_at = now();
                $application->save();
            }

            // Reset surat TU/CDC dan proposal lama milik ketua kelompok agar instansi baru wajib proposal baru
            $leaderDoc = InitialStudentDocument::where('user_id', $application->group->leader_id)->latest()->first();
            if ($leaderDoc) {
                $leaderDoc->clearIssuedLetters();
                if ($leaderDoc->proposal_file) {
                    FileResponseService::safeDelete($leaderDoc->proposal_file);
                    $leaderDoc->proposal_file = null;
                }
                $leaderDoc->application_id = null;
                $leaderDoc->status = InitialStudentDocument::STATUS_DRAFT;
                $leaderDoc->save();
            }

            User::where('role', 'koordinator')->pluck('id')->each(function ($coordId) use ($application) {
                AppNotification::notifyUser(
                    $coordId,
                    'Penolakan Instansi Diunggah',
                    "Kelompok {$application->group?->name} mengunggah bukti penolakan dari {$application->company?->name}.",
                    'warning',
                    route('admin.dashboard')
                );
            });

            return redirect()->route('companies.index')
                ->with('success', 'Bukti penolakan instansi berhasil diunggah. Anda sekarang dapat memilih instansi magang lain dan mengunggah proposal baru.');
        }

        if ($newLoaPath) {
            if ($oldLoaPath) {
                FileResponseService::safeDelete($oldLoaPath);
            }
            $application->loa_file        = $newLoaPath;
            $application->loa_uploaded_at = now();
        }

        // Simpan data mentor sementara di notes dengan aman (tanpa bug backreference / non-greedy regex)
        if ($request->filled('mentor_name') && $request->filled('mentor_email')) {
            $mentorData = json_encode([
                'name'    => trim((string) $request->mentor_name),
                'email'   => mb_strtolower(trim((string) $request->mentor_email)),
                'phone'   => $request->mentor_phone ? trim((string) $request->mentor_phone) : null,
                'jabatan' => trim((string) ($request->mentor_jabatan ?: 'Mentor Lapangan')),
            ], JSON_UNESCAPED_UNICODE);
            $mentorTag = "[MENTOR_DATA]:{$mentorData}";
            $cleanExistingNotes = $this->stripMentorDataTag($application->notes);
            $application->notes = $cleanExistingNotes !== ''
                ? $cleanExistingNotes . "\n{$mentorTag}"
                : $mentorTag;
        }
        $application->save();

        User::where('role', 'koordinator')->pluck('id')->each(function ($coordId) use ($application) {
            AppNotification::notifyUser(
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
        if (Auth::user()->role !== 'koordinator') {
            abort(403);
        }

        $lock = Cache::lock("loa_approve_lock_{$application->id}", 10);

        return $lock->block(5, function () use ($application, $submissionService): RedirectResponse {
            $application = InternshipApplication::with(['group.activeMembers', 'company'])->findOrFail($application->id);

            if (!in_array($application->status, ['menunggu', 'diterima'], true)) {
                return back()->with('error', 'LOA hanya dapat disetujui untuk pengajuan berstatus Menunggu atau Diterima yang belum memiliki mentor.');
            }

            if (!$application->loa_file) {
                return back()->with('error', 'LOA belum diunggah mahasiswa.');
            }

            $mentorData = $this->parseMentorData($application->notes);

            if ($application->status === 'diterima' && ($application->mentor_id !== null || !$mentorData)) {
                return back()->with('error', 'LOA untuk pengajuan ini sudah disetujui sebelumnya.');
            }

            if ($application->status === 'menunggu' && !$this->hasApprovedCdcDocument($application)) {
                return back()->with('error', 'LOA belum dapat disetujui sebelum Surat Permohonan Magang (CDC) untuk pengajuan ini diterbitkan.');
            }

            $mentorEmail = $mentorData ? mb_strtolower(trim((string) $mentorData['email'])) : null;

            // Pra-validasi konflik akun mentor sebelum mengubah status aplikasi menjadi 'diterima'
            if ($mentorEmail) {
                $existingMentor = User::whereRaw('LOWER(email) = ?', [$mentorEmail])->first();
                if ($existingMentor) {
                    if ($existingMentor->role !== 'mentor_mitra') {
                        return back()->with('error', "Email {$existingMentor->email} sudah terdaftar dengan role '{$existingMentor->role}' dan tidak dapat dijadikan akun Mentor Mitra.");
                    }
                    if (!($existingMentor->is_active ?? true)) {
                        return back()->with('error', "Akun Mentor Mitra dengan email {$existingMentor->email} sedang nonaktif.");
                    }
                    if ($existingMentor->company_id !== null && (int) $existingMentor->company_id !== (int) $application->company_id) {
                        return back()->with('error', "Akun Mentor Mitra dengan email {$existingMentor->email} sudah terikat pada instansi mitra lain dan tidak dapat ditimpa.");
                    }
                }
            }

            // 1. Jalankan transisi status (di luar DB::transaction agar tidak terjadi nested Cache::lock + DB::transaction)
            try {
                if ($application->status === 'menunggu') {
                    $submissionService->updateApplicationStatus(
                        application: $application,
                        targetStatus: 'diterima',
                        reason: 'LOA resmi dari instansi diverifikasi dan disetujui oleh Koordinator.',
                        actor: Auth::user()
                    );
                    $application->refresh();
                }
            } catch (\Throwable $e) {
                return back()->with('error', $e->getMessage());
            }

            // 2. Transaksi pembuatan/penautan mentor + pembersihan status permintaan batal dengan row-level lock
            $mentor = null;
            $createdRandomPassword = null;
            $mentorConflictError = null;

            try {
                DB::transaction(function () use (
                    $application,
                    $mentorData,
                    $mentorEmail,
                    &$mentor,
                    &$createdRandomPassword,
                    &$mentorConflictError
                ): void {
                    $lockedApp = InternshipApplication::where('id', $application->id)->lockForUpdate()->firstOrFail();

                    // Bersihkan sisa permintaan batal yang menggantung saat LOA disetujui
                    $lockedApp->cancel_requested_at = null;
                    $lockedApp->cancel_reason = null;

                    if ($mentorData && $mentorEmail) {
                        $mentor = User::whereRaw('LOWER(email) = ?', [$mentorEmail])->lockForUpdate()->first();
                        if ($mentor) {
                            if ($mentor->role !== 'mentor_mitra') {
                                $mentorConflictError = "Email {$mentor->email} sudah terdaftar dengan role '{$mentor->role}'.";
                                return;
                            }
                            if (!($mentor->is_active ?? true)) {
                                $mentorConflictError = "Akun Mentor Mitra {$mentor->email} sedang nonaktif.";
                                return;
                            }
                            if ($mentor->company_id !== null && (int) $mentor->company_id !== (int) $lockedApp->company_id) {
                                $mentorConflictError = "Akun Mentor Mitra {$mentor->email} sudah terikat pada instansi mitra lain.";
                                return;
                            }
                            if ($mentor->company_id === null) {
                                $mentor->company_id = $lockedApp->company_id;
                                $mentor->save();
                            }
                        } else {
                            $createdRandomPassword = Str::password(16, true, true, false);
                            $baseSlug = Str::slug($mentorData['name']) ?: 'mentor';
                            do {
                                $candidateUsername = $baseSlug . '_' . Str::lower(Str::random(5));
                            } while (User::where('username', $candidateUsername)->exists());

                            $mentor = new User([
                                'name'       => $mentorData['name'],
                                'email'      => $mentorEmail,
                                'phone'      => $mentorData['phone'] ?? null,
                                'username'   => $candidateUsername,
                                'jabatan'    => $mentorData['jabatan'] ?? 'Mentor Lapangan',
                                'company_id' => $lockedApp->company_id,
                                'password'   => Hash::make($createdRandomPassword),
                            ]);
                            $mentor->setRawRole('mentor_mitra');
                            $mentor->save();
                        }

                        $lockedApp->mentor_id = $mentor->id;
                    }

                    $lockedApp->save();
                }, 5);
            } catch (\Throwable $e) {
                return back()->with('error', $e->getMessage());
            }

            if ($mentorConflictError !== null) {
                return back()->with('error', $mentorConflictError);
            }

            AdminAuditLog::record(
                'application.loa_approved',
                "Menyetujui LOA kelompok {$application->group?->name} di {$application->company?->name}.",
                $application,
                [
                    'mentor_id'      => $mentor?->id,
                    'mentor_created' => $createdRandomPassword !== null,
                ]
            );

            $recipientIds = collect([$application->group?->leader_id]);
            if ($application->group) {
                $recipientIds = $recipientIds->merge($application->group->activeMembers()->pluck('user_id'));
            }

            if (!$mentorData || !$mentor) {
                $recipientIds->filter()->unique()->each(function ($studentId) use ($application) {
                    AppNotification::notifyUser(
                        (int) $studentId,
                        'LOA Disetujui Koordinator',
                        "LOA magang kelompok Anda di {$application->company?->name} telah disetujui. Silakan lengkapi data mentor lapangan jika sudah tersedia.",
                        'success',
                        route('dashboard')
                    );
                });

                return back()->with('success', 'LOA disetujui dan status pengajuan resmi DITERIMA. Data mentor belum diisi dan dapat dilengkapi menyusul.');
            }

            $mailSent = false;
            if ($createdRandomPassword !== null) {
                try {
                    Mail::to($mentor->email)->send(new MentorAccountCreatedMail($mentor, $createdRandomPassword, $application));
                    $mailSent = true;
                } catch (\Throwable $e) {
                    Log::warning("Mentor account created for {$mentor->email}, but welcome email failed to send: {$e->getMessage()}");
                }
            }

            $recipientIds->filter()->unique()->each(function ($studentId) use ($application) {
                AppNotification::notifyUser(
                    (int) $studentId,
                    'LOA Disetujui Koordinator',
                    "LOA magang kelompok Anda di {$application->company?->name} telah disetujui dan akun Mentor Mitra telah diaktifkan.",
                    'success',
                    route('dashboard')
                );
            });

            if ($createdRandomPassword !== null && !$mailSent) {
                return back()->with('warning',
                    "LOA disetujui dan akun Mentor Mitra ({$mentor->name} / {$mentor->email}) dibuat, tetapi email kredensial gagal terkirim. Minta mentor menggunakan fitur Lupa Password atau reset akun di Manajemen Pengguna."
                );
            }

            $loginNote = $createdRandomPassword !== null
                ? "Informasi login dikirim ke {$mentor->email}."
                : "Mentor menggunakan akun yang sudah terdaftar ({$mentor->email}).";

            return back()->with('success',
                "LOA disetujui. Akun Mentor Mitra untuk {$mentor->name} berhasil dibuat/ditautkan. {$loginNote}"
            );
        });
    }

    /**
     * [KOORDINATOR] Tolak berkas LOA yang tidak valid/buram agar mahasiswa mengunggah ulang.
     */
    public function rejectLoa(Request $request, InternshipApplication $application): RedirectResponse
    {
        if (Auth::user()->role !== 'koordinator') {
            abort(403);
        }

        if ($application->status !== 'menunggu' || !$application->loa_file) {
            return back()->with('error', 'Hanya berkas LOA pada pengajuan berstatus Menunggu yang dapat ditolak.');
        }

        $validated = $request->validate([
            'rejection_note' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'rejection_note.required' => 'Alasan penolakan LOA wajib diisi.',
            'rejection_note.min'      => 'Alasan penolakan LOA minimal 3 karakter.',
        ]);

        FileResponseService::safeDelete($application->loa_file);

        $cleanNotes = $this->stripMentorDataTag($application->notes);

        $application->update([
            'loa_file'        => null,
            'loa_uploaded_at' => null,
            'notes'           => $cleanNotes ?: null,
        ]);

        AdminAuditLog::record(
            'application.loa_rejected',
            "Menolak berkas LOA kelompok {$application->group?->name} di {$application->company?->name}.",
            $application,
            ['reason' => $validated['rejection_note']]
        );

        $recipientIds = collect([$application->group?->leader_id]);
        if ($application->group) {
            $recipientIds = $recipientIds->merge($application->group->activeMembers()->pluck('user_id'));
        }
        $recipientIds->filter()->unique()->each(function ($recipientId) use ($application, $validated) {
            AppNotification::notifyUser(
                (int) $recipientId,
                'Berkas LOA Perlu Diunggah Ulang',
                "Koordinator menolak berkas LOA untuk {$application->company?->name}. Alasan: {$validated['rejection_note']}. Silakan unggah ulang LOA yang valid.",
                'warning',
                route('applications.loa.form', $application)
            );
        });

        return back()->with('success', 'Berkas LOA ditolak dan notifikasi unggah ulang telah dikirim ke mahasiswa.');
    }

    public function downloadLoa(InternshipApplication $application): mixed
    {
        $user = Auth::user();
        $isMember = $application->group && $application->group->activeMembers()->where('user_id', $user->id)->exists();
        $isAssigned = (int) $application->dpl_id === (int) $user->id || (int) $application->mentor_id === (int) $user->id;
        $isStaff = in_array($user->role, ['koordinator', 'tu', 'kaprodi', 'cdc'], true);

        if ($isStaff && $user->isKaprodi() && filled($user->prodi)) {
            $application->loadMissing('group.activeUsers', 'group.leader');
            $members = $application->group?->activeUsers ?? collect();
            $matches = $members->contains(fn ($m) => User::matchesProdi($m->prodi, $user->prodi))
                || User::matchesProdi($application->group?->leader?->prodi, $user->prodi);
            if (!$matches) {
                $isStaff = false;
            }
        }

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

    private function hasApprovedCdcDocument(InternshipApplication $application): bool
    {
        $leaderId = $application->group?->leader_id;
        if (!$leaderId) {
            return false;
        }

        $doc = \App\Models\InitialStudentDocument::where('user_id', $leaderId)->latest()->first();
        if (!$doc || $doc->status !== \App\Models\InitialStudentDocument::STATUS_APPROVED_CDC) {
            return false;
        }

        return $doc->application_id === null || (int) $doc->application_id === (int) $application->id;
    }

    private function stripMentorDataTag(?string $notes): string
    {
        if (!$notes) {
            return '';
        }

        $lines = preg_split('/\r?\n/', $notes) ?: [];
        $kept = array_filter($lines, fn (string $line) => !str_starts_with(trim($line), '[MENTOR_DATA]:'));

        return trim(implode("\n", $kept));
    }

    private function parseMentorData(?string $notes): ?array
    {
        if (!$notes) {
            return null;
        }

        $lines = preg_split('/\r?\n/', $notes) ?: [];
        foreach (array_reverse($lines) as $line) {
            $pos = strpos($line, '[MENTOR_DATA]:');
            if ($pos !== false) {
                $json = trim(substr($line, $pos + strlen('[MENTOR_DATA]:')));
                $data = json_decode($json, true);
                if (is_array($data) && isset($data['email'])) {
                    return $data;
                }
            }
        }

        return null;
    }
}
