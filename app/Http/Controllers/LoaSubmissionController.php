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

        if ($application->group->leader_id !== $user->id) {
            abort(403);
        }

        if (!in_array($application->status, ['menunggu', 'diterima'])) {
            return back()->with('error', 'Status pengajuan saat ini tidak memungkinkan pengunggahan hasil instansi.');
        }

        if ($application->status === 'menunggu' && !$this->hasApprovedCdcDocument($application)) {
            return redirect()->route('documents.upload')
                ->with('error', 'Hasil instansi (LoA / bukti penolakan) hanya dapat diunggah setelah Surat Permohonan Magang (CDC) diterbitkan.');
        }

        $decision = $request->input('decision', 'diterima');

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

        if ($request->hasFile('loa_file')) {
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
        }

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

            // Reset surat TU/CDC lama milik ketua kelompok agar tidak terbawa ke instansi baru
            $leaderDoc = \App\Models\InitialStudentDocument::where('user_id', $application->group->leader_id)->latest()->first();
            if ($leaderDoc) {
                $leaderDoc->clearIssuedLetters();
                $leaderDoc->application_id = null;
                $leaderDoc->status = \App\Models\InitialStudentDocument::STATUS_DRAFT;
                $leaderDoc->save();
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
                ->with('success', 'Bukti penolakan instansi berhasil diunggah. Anda sekarang dapat memilih instansi magang lain dan mengunggah proposal baru.');
        }

        // Simpan data mentor sementara di notes dengan aman (tanpa bug backreference / non-greedy regex)
        if ($request->filled('mentor_name') && $request->filled('mentor_email')) {
            $mentorData = json_encode([
                'name'    => trim((string) $request->mentor_name),
                'email'   => trim((string) $request->mentor_email),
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

        if (!in_array($application->status, ['menunggu', 'diterima'], true)) {
            return back()->with('error', 'LOA hanya dapat disetujui untuk pengajuan berstatus Menunggu atau Diterima yang belum memiliki mentor.');
        }

        if ($application->status === 'diterima' && $application->mentor_id !== null) {
            return back()->with('error', 'LOA untuk pengajuan ini sudah disetujui dan Mentor Mitra sudah tertaut.');
        }

        if (!$application->loa_file) {
            return back()->with('error', 'LOA belum diunggah mahasiswa.');
        }

        if ($application->status === 'menunggu' && !$this->hasApprovedCdcDocument($application)) {
            return back()->with('error', 'LOA belum dapat disetujui sebelum Surat Permohonan Magang (CDC) untuk pengajuan ini diterbitkan.');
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

        $createdRandomPassword = null;
        try {
            \Illuminate\Support\Facades\DB::transaction(function () use (
                $application,
                $submissionService,
                $mentorData,
                &$mentor,
                &$createdRandomPassword
            ) {
                if ($application->status === 'menunggu') {
                    $submissionService->updateApplicationStatus(
                        application: $application,
                        targetStatus: 'diterima',
                        reason: 'LOA resmi dari instansi diverifikasi dan disetujui oleh Koordinator.',
                        actor: Auth::user()
                    );
                    $application->refresh();
                }

                if ($mentorData) {
                    $mentor = User::where('email', $mentorData['email'])->lockForUpdate()->first();
                    if (!$mentor) {
                        $createdRandomPassword = Str::password(16, true, true, false);
                        $baseSlug = Str::slug($mentorData['name']) ?: 'mentor';
                        do {
                            $candidateUsername = $baseSlug . '_' . Str::lower(Str::random(5));
                        } while (User::where('username', $candidateUsername)->exists());

                        $mentor = new User([
                            'name'       => $mentorData['name'],
                            'email'      => $mentorData['email'],
                            'phone'      => $mentorData['phone'] ?? null,
                            'username'   => $candidateUsername,
                            'jabatan'    => $mentorData['jabatan'] ?? 'Mentor Lapangan',
                            'company_id' => $application->company_id,
                            'password'   => Hash::make($createdRandomPassword),
                        ]);
                        $mentor->setRawRole('mentor_mitra');
                        $mentor->save();
                    } elseif ($mentor->company_id === null) {
                        $mentor->company_id = $application->company_id;
                        $mentor->save();
                    }

                    $application->mentor_id = $mentor->id;
                    $application->save();
                }
            }, 5);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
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

        if ($createdRandomPassword !== null && $mentor) {
            try {
                Mail::to($mentor->email)->send(new MentorAccountCreatedMail($mentor, $createdRandomPassword, $application));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning("Mentor account created for {$mentor->email}, but welcome email failed to send: {$e->getMessage()}");
            }
        }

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

        Storage::disk('local')->delete($application->loa_file);
        Storage::disk('public')->delete($application->loa_file);

        $cleanNotes = $this->stripMentorDataTag($application->notes);

        $application->update([
            'loa_file'        => null,
            'loa_uploaded_at' => null,
            'notes'           => $cleanNotes ?: null,
        ]);

        \App\Models\AdminAuditLog::record(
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
            \App\Models\AppNotification::notifyUser(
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
