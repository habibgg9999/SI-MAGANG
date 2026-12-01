<?php

namespace App\Http\Controllers;

use App\Models\InternshipApplication;
use App\Models\InternshipReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class InternshipReportController extends Controller
{
    /**
     * Halaman unggah Laporan Akhir & Pendaftaran Sidang (Mahasiswa).
     */
    public function index(): View|RedirectResponse
    {
        $user = Auth::user();
        $group = $user->currentActiveGroup();
        $latestApp = $group?->latestApplication;

        $application = ($latestApp && in_array($latestApp->status, ['diterima', 'selesai']))
            ? $latestApp
            : null;

        $report = $application
            ? InternshipReport::where('application_id', $application->id)->first()
            : null;

        return view('reports.index', compact('application', 'report', 'user', 'group'));
    }

    /**
     * Simpan / perbarui Laporan Akhir Magang.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $group = $user->currentActiveGroup();
        $application = $group?->latestApplication;

        if (!$application) {
            abort(403);
        }

        $validated = $request->validate([
            'title'       => ['required', 'string', 'min:5', 'max:255'],
            'report_file' => ['required', 'file', 'mimes:pdf', 'max:20480'], // max 20MB
            'repo_url'    => ['nullable', 'url', 'max:255'],
            'demo_url'    => ['nullable', 'url', 'max:255'],
        ], [
            'title.required'       => 'Judul laporan akhir magang wajib diisi.',
            'report_file.required' => 'File laporan akhir format PDF wajib diunggah.',
            'report_file.mimes'    => 'File laporan harus berformat PDF.',
            'report_file.max'      => 'Ukuran file laporan maksimal 20 MB.',
        ]);

        $report = InternshipReport::where('application_id', $application->id)->first();

        if ($report && in_array($report->defense_status, ['terdaftar', 'terjadwal', 'selesai'])) {
            return back()->with('error', 'Laporan akhir tidak dapat diubah karena sudah masuk tahap pendaftaran/penjadwalan sidang.');
        }

        $filePath = $request->file('report_file')->store("reports/{$application->id}", 'local');

        if ($report && $report->report_file) {
            Storage::disk('local')->delete($report->report_file);
            Storage::disk('public')->delete($report->report_file);
        }

        InternshipReport::updateOrCreate(
            ['application_id' => $application->id],
            [
                'user_id'                => $user->id,
                'title'                  => $validated['title'],
                'report_file'            => $filePath,
                'repo_url'               => $validated['repo_url'] ?? null,
                'demo_url'               => $validated['demo_url'] ?? null,
                'mentor_approval_status' => 'pending',
                'mentor_approved_at'     => null,
                'dpl_approval_status'    => 'pending',
                'dpl_approved_at'        => null,
            ]
        );

        if ($application->mentor_id) {
            \App\Models\AppNotification::notifyUser(
                $application->mentor_id,
                'Laporan Akhir Diunggah',
                "{$user->name} mengunggah/memperbarui laporan akhir: {$validated['title']}.",
                'info',
                route('mentor.dashboard')
            );
        }

        if ($application->dpl_id) {
            \App\Models\AppNotification::notifyUser(
                $application->dpl_id,
                'Laporan Akhir Diunggah',
                "{$user->name} mengunggah/memperbarui laporan akhir: {$validated['title']}.",
                'info',
                route('dpl.dashboard')
            );
        }

        return back()->with('success', 'Laporan akhir magang berhasil diunggah! Menunggu persetujuan Mentor Industri dan DPL.');
    }

    /**
     * Mentor Mitra: Review / Pengesahan Laporan Akhir.
     */
    public function mentorReview(Request $request, InternshipReport $report): RedirectResponse
    {
        $user = Auth::user();
        if ($report->application->mentor_id !== $user->id) {
            abort(403, 'Akses ditolak. Anda bukan mentor industri untuk mahasiswa ini.');
        }

        $validated = $request->validate([
            'status'   => ['required', 'in:approved,revision'],
            'feedback' => ['nullable', 'string', 'max:1000'],
        ]);

        $report->update([
            'mentor_approval_status' => $validated['status'],
            'mentor_feedback'        => $validated['feedback'],
            'mentor_approved_at'     => $validated['status'] === 'approved' ? now() : null,
        ]);

        $msg = $validated['status'] === 'approved'
            ? 'Laporan akhir mahasiswa telah Anda setujui.'
            : 'Catatan revisi laporan telah dikirimkan ke mahasiswa.';

        return back()->with('success', $msg);
    }

    /**
     * Dosen Pembimbing (DPL): Review / Pengesahan Laporan Akhir.
     */
    public function dplReview(Request $request, InternshipReport $report): RedirectResponse
    {
        $user = Auth::user();
        if ($report->application->dpl_id !== $user->id) {
            abort(403, 'Akses ditolak. Anda bukan DPL untuk mahasiswa ini.');
        }

        $validated = $request->validate([
            'status'   => ['required', 'in:approved,revision'],
            'feedback' => ['nullable', 'string', 'max:1000'],
        ]);

        $report->update([
            'dpl_approval_status' => $validated['status'],
            'dpl_feedback'        => $validated['feedback'],
            'dpl_approved_at'     => $validated['status'] === 'approved' ? now() : null,
        ]);

        $msg = $validated['status'] === 'approved'
            ? 'Laporan akhir telah disetujui. Mahasiswa kini dapat mendaftar jadwal sidang magang.'
            : 'Catatan revisi laporan telah dikirimkan ke mahasiswa.';

        return back()->with('success', $msg);
    }

    /**
     * Mahasiswa: Daftar Jadwal Sidang Magang.
     */
    public function registerDefense(InternshipReport $report): RedirectResponse
    {
        $user = Auth::user();
        $group = $report->application->group;

        if ($group->leader_id !== $user->id && !$group->members()->where('user_id', $user->id)->exists()) {
            abort(403);
        }

        if (!$report->isApprovedByDpl()) {
            return back()->with('error', 'Pendaftaran sidang hanya dapat dilakukan setelah Laporan Akhir disetujui oleh DPL.');
        }

        if ($report->application->mentor_id && !$report->isApprovedByMentor()) {
            return back()->with('error', 'Pendaftaran sidang memerlukan persetujuan Mentor Industri terlebih dahulu.');
        }

        $report->update([
            'defense_status' => 'terdaftar',
        ]);

        return back()->with('success', 'Pendaftaran sidang magang berhasil diajukan! Koordinator akan menetapkan waktu dan ruangan sidang.');
    }

    /**
     * Koordinator: Daftar Pengajuan Sidang Magang.
     */
    public function adminDefenses(Request $request): View
    {
        $status = $request->input('status');

        $query = InternshipReport::with([
            'application.company',
            'application.dpl',
            'application.group.leader',
            'user',
        ])->whereIn('defense_status', ['terdaftar', 'terjadwal', 'selesai']);

        if ($status) {
            $query->where('defense_status', $status);
        }

        $defenses = $query->latest()->paginate(15)->withQueryString();

        return view('admin.defenses.index', compact('defenses', 'status'));
    }

    /**
     * Koordinator: Tetapkan Jadwal & Ruangan Sidang Magang.
     */
    public function scheduleDefense(Request $request, InternshipReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'defense_date' => ['required', 'date', 'after:today'],
            'defense_room' => ['required', 'string', 'max:100'],
        ], [
            'defense_date.required' => 'Tanggal & waktu sidang wajib diisi.',
            'defense_date.after'    => 'Jadwal sidang harus berada di masa mendatang.',
            'defense_room.required' => 'Ruangan sidang atau tautan meeting wajib diisi.',
        ]);

        $report->update([
            'defense_date'   => $validated['defense_date'],
            'defense_room'   => $validated['defense_room'],
            'defense_status' => 'terjadwal',
        ]);

        if ($report->user_id) {
            \App\Models\AppNotification::notifyUser(
                $report->user_id,
                'Jadwal Sidang Ditetapkan',
                "Sidang magang Anda dijadwalkan pada {$report->defense_date->translatedFormat('d F Y H:i')} di {$report->defense_room}.",
                'success',
                route('reports.index')
            );
        }

        return back()->with('success', "Jadwal sidang untuk kelompok {$report->application->group?->name} berhasil ditetapkan pada {$report->defense_date->translatedFormat('d F Y H:i')} di {$report->defense_room}.");
    }

    /**
     * Koordinator: Tandai sidang & program magang selesai.
     */
    public function completeDefense(InternshipReport $report): RedirectResponse
    {
        if (!in_array($report->defense_status, ['terdaftar', 'terjadwal'])) {
            return back()->with('error', 'Hanya sidang yang terdaftar/terjadwal yang dapat diselesaikan.');
        }

        $report->update(['defense_status' => 'selesai']);
        if ($report->application && $report->application->status === 'diterima') {
            $report->application->update(['status' => 'selesai']);
        }

        if ($report->user_id) {
            \App\Models\AppNotification::notifyUser(
                $report->user_id,
                'Sidang & Magang Selesai',
                'Sidang magang Anda telah selesai. Silakan cek nilai akhir dan unduh transkrip magang.',
                'success',
                route('student.evaluations.index')
            );
        }

        return back()->with('success', "Sidang dan status magang kelompok {$report->application?->group?->name} telah ditandai SELESAI.");
    }

    /**
     * Unduh / lihat file laporan akhir secara terotorisasi.
     */
    public function downloadReport(InternshipReport $report): mixed
    {
        $user = Auth::user();
        $app = $report->application;
        $isMember = $app && $app->group && $app->group->members()->where('user_id', $user->id)->exists();
        $isAssigned = $app && ($app->dpl_id === $user->id || $app->mentor_id === $user->id);
        $isStaff = in_array($user->role, ['koordinator', 'tu', 'kaprodi']);

        if (!$isMember && !$isAssigned && !$isStaff) {
            abort(403);
        }

        $path = $report->report_file;
        if (!$path) {
            return back()->with('error', 'File laporan belum tersedia.');
        }

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path);
        }
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->response($path);
        }

        return back()->with('error', 'File laporan tidak ditemukan.');
    }
}
