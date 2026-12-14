<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\DocumentVerification;
use App\Models\DplConsultation;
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

class DplConsultationController extends Controller
{
    /**
     * Halaman Bimbingan DPL & Kartu Kendali untuk Mahasiswa.
     */
    public function studentIndex(): View
    {
        $user = Auth::user();
        $group = $user->currentActiveGroup();
        $latestApp = $group?->latestApplication;

        $application = ($latestApp && in_array($latestApp->status, ['diterima', 'selesai'], true))
            ? $latestApp->load(['company', 'dpl', 'mentor', 'group'])
            : null;

        $consultations = $application
            ? DplConsultation::with('dpl')
                ->where('application_id', $application->id)
                ->where('student_id', $user->id)
                ->orderBy('consultation_date')
                ->orderBy('id')
                ->get()
            : collect();

        $stats = [
            'total'    => $consultations->count(),
            'approved' => $consultations->where('status', DplConsultation::STATUS_APPROVED)->count(),
            'pending'  => $consultations->where('status', DplConsultation::STATUS_PENDING)->count(),
            'revision' => $consultations->where('status', DplConsultation::STATUS_REVISION)->count(),
        ];

        $methods    = DplConsultation::METHODS;
        $categories = DplConsultation::CATEGORIES;

        return view('consultations.index', compact(
            'user',
            'group',
            'application',
            'consultations',
            'stats',
            'methods',
            'categories'
        ));
    }

    /**
     * Mahasiswa mengajukan sesi/catatan bimbingan baru ke DPL.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $group = $user->currentActiveGroup();
        $application = $group?->latestApplication;

        if (!$application || $application->status !== 'diterima') {
            abort(403, 'Bimbingan DPL hanya dapat diajukan saat pengajuan magang sedang berjalan (status Diterima).');
        }

        $validated = $request->validate([
            'consultation_date' => ['required', 'date', 'before_or_equal:today'],
            'method'            => ['required', 'in:' . implode(',', array_keys(DplConsultation::METHODS))],
            'category'          => ['required', 'in:' . implode(',', array_keys(DplConsultation::CATEGORIES))],
            'topic'             => ['required', 'string', 'min:5', 'max:255'],
            'student_notes'     => ['required', 'string', 'min:10', 'max:3000'],
            'attachment_file'   => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'consultation_date.required'        => 'Tanggal bimbingan wajib diisi.',
            'consultation_date.before_or_equal' => 'Tanggal catatan bimbingan tidak boleh melebihi hari ini.',
            'topic.required'                    => 'Topik bimbingan wajib diisi.',
            'topic.min'                         => 'Topik bimbingan minimal 5 karakter.',
            'student_notes.required'            => 'Uraian progres atau materi konsultasi wajib diisi.',
            'student_notes.min'                 => 'Uraian konsultasi minimal 10 karakter.',
            'attachment_file.mimes'             => 'Lampiran harus berformat PDF, DOC, DOCX, JPG, PNG, atau WEBP.',
            'attachment_file.max'               => 'Ukuran lampiran maksimal 10 MB.',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment_file')) {
            $attachmentPath = FileResponseService::storePrivateFile(
                $request->file('attachment_file'),
                "consultations/{$application->id}/{$user->id}",
                ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp']
            );
        }

        DplConsultation::create([
            'application_id'    => $application->id,
            'student_id'        => $user->id,
            'dpl_id'            => $application->dpl_id,
            'consultation_date' => $validated['consultation_date'],
            'method'            => $validated['method'],
            'category'          => $validated['category'],
            'topic'             => $validated['topic'],
            'student_notes'     => $validated['student_notes'],
            'attachment_file'   => $attachmentPath,
            'status'            => DplConsultation::STATUS_PENDING,
        ]);

        if ($application->dpl_id) {
            AppNotification::notifyUser(
                (int) $application->dpl_id,
                'Pengajuan Bimbingan Mahasiswa',
                "{$user->name} mengirim catatan bimbingan baru: {$validated['topic']}.",
                'info',
                route('dpl.student.consultations', [$application, $user])
            );
        }

        return back()->with('success', 'Catatan bimbingan berhasil dikirim ke Dosen Pembimbing Lapangan (DPL).');
    }

    /**
     * Mahasiswa memperbarui catatan/tindak lanjut bimbingan yang belum di-ACC.
     */
    public function update(Request $request, DplConsultation $consultation): RedirectResponse
    {
        $user = Auth::user();
        if ((int) $consultation->student_id !== (int) $user->id) {
            abort(403);
        }

        if ($consultation->application?->status !== 'diterima') {
            return back()->with('error', 'Catatan bimbingan tidak dapat diubah karena masa magang telah selesai.');
        }

        if ($consultation->status === DplConsultation::STATUS_APPROVED) {
            return back()->with('error', 'Catatan bimbingan yang sudah di-ACC DPL telah terkunci dan tidak dapat diubah.');
        }

        $validated = $request->validate([
            'consultation_date' => ['required', 'date', 'before_or_equal:today'],
            'method'            => ['required', 'in:' . implode(',', array_keys(DplConsultation::METHODS))],
            'category'          => ['required', 'in:' . implode(',', array_keys(DplConsultation::CATEGORIES))],
            'topic'             => ['required', 'string', 'min:5', 'max:255'],
            'student_notes'     => ['required', 'string', 'min:10', 'max:3000'],
            'attachment_file'   => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $attachmentPath = $consultation->attachment_file;
        if ($request->hasFile('attachment_file')) {
            $attachmentPath = FileResponseService::storePrivateFile(
                $request->file('attachment_file'),
                "consultations/{$consultation->application_id}/{$user->id}",
                ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp']
            );

            if ($consultation->attachment_file) {
                FileResponseService::safeDelete($consultation->attachment_file, ['local']);
            }
        }

        $wasRevision = $consultation->status === DplConsultation::STATUS_REVISION;

        $consultation->update([
            'consultation_date' => $validated['consultation_date'],
            'method'            => $validated['method'],
            'category'          => $validated['category'],
            'topic'             => $validated['topic'],
            'student_notes'     => $validated['student_notes'],
            'attachment_file'   => $attachmentPath,
            'status'            => DplConsultation::STATUS_PENDING,
        ]);

        $dplId = $consultation->application?->dpl_id ?? $consultation->dpl_id;
        if ($wasRevision && $dplId) {
            AppNotification::notifyUser(
                (int) $dplId,
                'Tindak Lanjut Bimbingan Mahasiswa',
                "{$user->name} telah memperbarui tindak lanjut bimbingan: {$validated['topic']}.",
                'info',
                route('dpl.student.consultations', [$consultation->application_id, $user->id])
            );
        }

        return back()->with('success', 'Catatan bimbingan berhasil diperbarui dan dikirim ulang ke DPL.');
    }

    /**
     * Mahasiswa menghapus ajuan bimbingan yang masih menunggu respon.
     */
    public function destroy(DplConsultation $consultation): RedirectResponse
    {
        $user = Auth::user();
        if ((int) $consultation->student_id !== (int) $user->id) {
            abort(403);
        }

        if ($consultation->application?->status !== 'diterima') {
            return back()->with('error', 'Catatan bimbingan tidak dapat dihapus karena masa magang telah selesai.');
        }

        if ($consultation->status !== DplConsultation::STATUS_PENDING) {
            return back()->with('error', 'Sesi bimbingan yang sudah direview DPL tidak dapat dihapus.');
        }

        if ($consultation->attachment_file) {
            FileResponseService::safeDelete($consultation->attachment_file, ['local']);
        }

        $consultation->delete();

        return back()->with('success', 'Catatan pengajuan bimbingan berhasil dihapus.');
    }

    /**
     * Portal DPL: Daftar seluruh sesi bimbingan dari mahasiswa bimbingan aktif.
     */
    public function dplIndex(Request $request): View
    {
        $dpl = Auth::user();

        $applications = InternshipApplication::with(['group.activeUsers', 'company'])
            ->where('dpl_id', $dpl->id)
            ->whereIn('status', ['diterima', 'selesai'])
            ->get();

        $appIds = $applications->pluck('id');

        $guidedStudents = collect();
        foreach ($applications as $app) {
            foreach ($app->group?->activeUsers ?? [] as $member) {
                $guidedStudents->push([
                    'student'     => $member,
                    'application' => $app,
                ]);
            }
        }

        $baseQuery = DplConsultation::whereIn('application_id', $appIds);
        $stats = [
            'total'    => (clone $baseQuery)->count(),
            'pending'  => (clone $baseQuery)->where('status', DplConsultation::STATUS_PENDING)->count(),
            'approved' => (clone $baseQuery)->where('status', DplConsultation::STATUS_APPROVED)->count(),
            'revision' => (clone $baseQuery)->where('status', DplConsultation::STATUS_REVISION)->count(),
        ];

        $statusFilter  = (string) $request->query('status', '');
        $studentFilter = $request->filled('student_id') ? (int) $request->query('student_id') : null;

        $query = DplConsultation::with(['student', 'application.group', 'application.company'])
            ->whereIn('application_id', $appIds);

        if (in_array($statusFilter, [DplConsultation::STATUS_PENDING, DplConsultation::STATUS_APPROVED, DplConsultation::STATUS_REVISION], true)) {
            $query->where('status', $statusFilter);
        }

        if ($studentFilter) {
            $query->where('student_id', $studentFilter);
        }

        $consultations = $query
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'revision' THEN 1 ELSE 2 END")
            ->orderByDesc('consultation_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('dpl.consultations', compact(
            'dpl',
            'applications',
            'guidedStudents',
            'consultations',
            'stats',
            'statusFilter',
            'studentFilter'
        ));
    }

    /**
     * Portal DPL: Riwayat & Kartu Kendali Bimbingan per 1 Mahasiswa Bimbingan.
     */
    public function dplStudentShow(InternshipApplication $application, User $student): View
    {
        $dpl = Auth::user();

        if ((int) $application->dpl_id !== (int) $dpl->id) {
            abort(403);
        }
        if (!in_array($application->status, ['diterima', 'selesai'], true)) {
            abort(403);
        }
        if (!$application->group || !$application->group->activeMembers()->where('user_id', $student->id)->exists()) {
            abort(403);
        }

        $application->load(['group', 'company', 'mentor']);

        $consultations = DplConsultation::where('application_id', $application->id)
            ->where('student_id', $student->id)
            ->orderBy('consultation_date')
            ->orderBy('id')
            ->get();

        $stats = [
            'total'    => $consultations->count(),
            'approved' => $consultations->where('status', DplConsultation::STATUS_APPROVED)->count(),
            'pending'  => $consultations->where('status', DplConsultation::STATUS_PENDING)->count(),
            'revision' => $consultations->where('status', DplConsultation::STATUS_REVISION)->count(),
        ];

        return view('dpl.student_consultations', compact(
            'dpl',
            'application',
            'student',
            'consultations',
            'stats'
        ));
    }

    /**
     * Portal DPL: Berikan balasan arahan & status ACC / Tindak Lanjut pada sesi bimbingan.
     */
    public function dplRespond(Request $request, DplConsultation $consultation): RedirectResponse
    {
        $dpl = Auth::user();
        $application = $consultation->application;

        if (!$application || (int) $application->dpl_id !== (int) $dpl->id) {
            abort(403, 'Anda bukan Dosen Pembimbing Lapangan untuk mahasiswa ini.');
        }

        $validated = $request->validate([
            'status'       => ['required', 'in:approved,revision'],
            'dpl_feedback' => ['nullable', 'required_if:status,revision', 'string', 'max:2000'],
        ], [
            'dpl_feedback.required_if' => 'Catatan arahan / perbaikan wajib diisi apabila meminta tindak lanjut revisi.',
        ]);

        $feedback = trim((string) ($validated['dpl_feedback'] ?? ''));
        if ($feedback === '' && $validated['status'] === DplConsultation::STATUS_APPROVED) {
            $feedback = 'Progres konsultasi telah diperiksa dan disetujui (ACC). Silakan lanjutkan tahapan berikutnya.';
        }

        $consultation->update([
            'dpl_id'       => $dpl->id,
            'status'       => $validated['status'],
            'dpl_feedback' => $feedback,
            'reviewed_at'  => now(),
        ]);

        $studentName = $consultation->student?->name ?? 'Mahasiswa';
        if ($consultation->student_id) {
            AppNotification::notifyUser(
                (int) $consultation->student_id,
                $validated['status'] === DplConsultation::STATUS_APPROVED
                    ? 'Sesi Bimbingan Di-ACC DPL'
                    : 'Arahan Tindak Lanjut Bimbingan DPL',
                $validated['status'] === DplConsultation::STATUS_APPROVED
                    ? "DPL menyetujui (ACC) bimbingan Anda: {$consultation->topic}."
                    : "DPL memberikan catatan tindak lanjut pada bimbingan: {$consultation->topic}.",
                $validated['status'] === DplConsultation::STATUS_APPROVED ? 'success' : 'warning',
                route('consultations.index')
            );
        }

        $msg = $validated['status'] === DplConsultation::STATUS_APPROVED
            ? "Sesi bimbingan {$studentName} telah di-ACC."
            : "Catatan arahan tindak lanjut berhasil dikirimkan ke {$studentName}.";

        return back()->with('success', $msg);
    }

    /**
     * Unduh / tampilkan lampiran berkas sesi bimbingan secara privat & terotorisasi.
     */
    public function downloadAttachment(DplConsultation $consultation): mixed
    {
        $user = Auth::user();
        $app = $consultation->application;

        $isOwner = (int) $consultation->student_id === (int) $user->id;
        $isDpl   = $app && (int) $app->dpl_id === (int) $user->id;
        $isStaff = in_array($user->role, ['koordinator', 'kaprodi', 'tu'], true);

        if ($isStaff && $user->isKaprodi() && filled($user->prodi) && !User::matchesProdi($consultation->student?->prodi, $user->prodi)) {
            $isStaff = false;
        }

        if (!$isOwner && !$isDpl && !$isStaff) {
            abort(403);
        }

        if (!$consultation->attachment_file) {
            return back()->with('error', 'Lampiran bimbingan tidak tersedia.');
        }

        return FileResponseService::streamFile($consultation->attachment_file, "Lampiran_Bimbingan_{$consultation->id}")
            ?? back()->with('error', 'File lampiran tidak ditemukan.');
    }

    /**
     * Cetak Kartu Kendali Bimbingan Magang (PDF Resmi Ber-Kop PNL & QR Verifikasi).
     */
    public function exportCardPdf(InternshipApplication $application, User $student): mixed
    {
        $user = Auth::user();

        $isGroupStudent = $application->group
            && $application->group->activeMembers()->where('user_id', $student->id)->exists();
        if (!$isGroupStudent) {
            abort(403, 'Mahasiswa bukan anggota aktif pada pengajuan magang ini.');
        }

        if ($user->role === 'mahasiswa') {
            if ((int) $user->id !== (int) $student->id) {
                abort(403);
            }
        } elseif ($user->role === 'dpl') {
            if ((int) $application->dpl_id !== (int) $user->id) {
                abort(403);
            }
        } elseif (!in_array($user->role, ['koordinator', 'kaprodi', 'tu'], true)) {
            abort(403);
        } elseif ($user->isKaprodi() && filled($user->prodi) && !User::matchesProdi($student->prodi, $user->prodi)) {
            abort(403, 'Anda hanya dapat mencetak kartu kendali mahasiswa dari Program Studi Anda.');
        }

        $application->load(['group', 'company', 'dpl', 'mentor']);

        $consultations = DplConsultation::with('dpl')
            ->where('application_id', $application->id)
            ->where('student_id', $student->id)
            ->orderBy('consultation_date')
            ->orderBy('id')
            ->get();

        $verifyCode = "KKB-APP-{$application->id}-MHS-{$student->id}";
        $verifyUrl  = url("/verify-letter/{$verifyCode}");
        $qrCode     = 'data:image/svg+xml;base64,' . QrCodeService::svgBase64($verifyUrl, 90);
        $docNumber  = 'KKB/' . now()->format('Y') . '/' . str_pad((string) $application->id, 3, '0', STR_PAD_LEFT) . '/' . str_pad((string) $student->id, 3, '0', STR_PAD_LEFT);

        DocumentVerification::updateOrCreate(
            ['verification_code' => $verifyCode],
            [
                'document_type'   => 'kartu_kendali_bimbingan',
                'document_title'  => 'Kartu Kendali Bimbingan Magang DPL',
                'document_number' => $docNumber,
                'user_id'         => $student->id,
                'student_name'    => $student->name,
                'student_nim'     => $student->nim ?? '-',
                'student_prodi'   => $student->prodi ?? 'Teknik Informatika',
                'company_name'    => $application->company?->name ?? 'Mitra Industri',
                'signatory_name'  => $application->dpl?->name ?? 'Dosen Pembimbing Lapangan',
                'signatory_nip'   => $application->dpl?->nip ?? null,
                'signatory_title' => 'Dosen Pembimbing Lapangan (DPL)',
                'issued_at'       => now(),
                'metadata'        => [
                    'application_id' => $application->id,
                    'student_id'     => $student->id,
                    'total_sessions' => $consultations->count(),
                    'approved_count' => $consultations->where('status', DplConsultation::STATUS_APPROVED)->count(),
                ],
            ]
        );

        $pdf = Pdf::loadView('consultations.print_card_pdf', [
            'application'   => $application,
            'student'       => $student,
            'consultations' => $consultations,
            'docNumber'     => $docNumber,
            'verifyCode'    => $verifyCode,
            'qrCode'        => $qrCode,
            'kota'          => config('app.kota_kampus', 'Lhokseumawe'),
        ])->setPaper('a4', 'portrait');

        $safeNim  = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($student->nim ?: $student->id)) ?: (string) $student->id;
        $filename = "kartu-kendali-bimbingan-{$safeNim}-" . now()->format('Ymd') . '.pdf';
        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }
}
