<?php

namespace App\Http\Controllers;

use App\Models\EmergencyComplaint;
use App\Models\InternshipApplication;
use App\Services\FileResponseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EmergencyComplaintController extends Controller
{
    /**
     * Form buat laporan darurat (mahasiswa).
     */
    public function create(): View|RedirectResponse
    {
        $user = Auth::user();

        $application = InternshipApplication::whereHas('group', function ($q) use ($user) {
            $q->whereHas('members', fn($m) => $m->where('user_id', $user->id)->where('status', 'aktif'));
        })->whereIn('status', ['diterima', 'selesai'])->latest()->first();

        return view('emergency.create', compact('application', 'user'));
    }

    /**
     * Simpan laporan darurat.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'application_id' => ['required', 'exists:internship_applications,id'],
            'title'          => ['required', 'string', 'max:200'],
            'description'    => ['required', 'string', 'min:20', 'max:3000'],
            'attachment_file' => ['nullable', 'file', 'mimes:pdf,jpg,png,mp4', 'max:10240'],
        ], [
            'title.required'       => 'Judul kendala wajib diisi.',
            'description.required' => 'Deskripsi kendala wajib diisi.',
            'description.min'      => 'Deskripsi minimal 20 karakter.',
        ]);

        $user        = Auth::user();
        $application = InternshipApplication::with('group')->findOrFail($request->application_id);

        if (!$application->group || !$application->group->activeMembers()->where('user_id', $user->id)->exists()) {
            abort(403, 'Anda tidak terdaftar sebagai anggota aktif dalam pengajuan magang ini.');
        }

        if (!in_array($application->status, ['diterima', 'selesai'], true)) {
            return back()->withInput()->with('error', 'Laporan darurat hanya dapat dibuat untuk magang yang berstatus Diterima atau Selesai.');
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment_file')) {
            $attachmentPath = $request->file('attachment_file')->store(
                "complaints/{$user->id}", 'local'
            );
        }

        EmergencyComplaint::create([
            'user_id'         => $user->id,
            'company_id'      => $application->company_id,
            'title'           => $request->title,
            'description'     => $request->description,
            'attachment_file' => $attachmentPath,
            'status'          => EmergencyComplaint::STATUS_OPEN,
        ]);

        \App\Models\User::where('role', 'koordinator')->pluck('id')->each(function ($coordId) use ($user, $application, $request) {
            \App\Models\AppNotification::notifyUser(
                $coordId,
                'Laporan Darurat Magang Baru',
                "{$user->name} melaporkan kendala darurat di {$application->company?->name}: {$request->title}",
                'danger',
                route('admin.emergencies.index')
            );
        });

        return redirect()->route('dashboard')
            ->with('success', 'Laporan darurat Anda telah dikirim secara rahasia ke Koordinator Magang. Tetap tenang, kami akan segera menindaklanjuti.');
    }

    /**
     * [KOORDINATOR] Daftar semua pengaduan — tidak terlihat oleh DPL/Mentor.
     */
    public function adminIndex(): View
    {
        abort_if(!in_array(Auth::user()->role, ['koordinator']), 403);

        $complaints = EmergencyComplaint::with(['student', 'company'])
            ->latest()
            ->paginate(15);

        $stats = [
            'open'      => EmergencyComplaint::where('status', 'open')->count(),
            'in_review' => EmergencyComplaint::where('status', 'in_review')->count(),
            'resolved'  => EmergencyComplaint::where('status', 'resolved')->count(),
        ];

        return view('admin.emergencies.index', compact('complaints', 'stats'));
    }

    /**
     * [KOORDINATOR] Respons & ubah status pengaduan.
     */
    public function respond(Request $request, EmergencyComplaint $complaint): RedirectResponse
    {
        abort_if(Auth::user()->role !== 'koordinator', 403);

        if ($complaint->status === EmergencyComplaint::STATUS_RESOLVED) {
            return back()->with('error', 'Laporan darurat ini sudah berstatus Selesai dan terkunci untuk menjaga integritas arsip penanganan.');
        }

        $request->validate([
            'coordinator_response' => ['required', 'string', 'max:1000'],
            'status'               => ['required', 'in:in_review,resolved'],
        ]);

        $previousStatus = $complaint->status;
        $complaint->coordinator_response = $request->coordinator_response;
        $complaint->status               = $request->status;
        $complaint->resolved_at          = $request->status === 'resolved' ? now() : null;
        $complaint->save();

        \App\Models\AdminAuditLog::record(
            'emergency.responded',
            "Menanggapi laporan darurat \"{$complaint->title}\" ({$previousStatus} -> {$complaint->status}).",
            $complaint,
            ['previous_status' => $previousStatus, 'new_status' => $complaint->status]
        );

        if ($complaint->user_id) {
            $statusLabel = $request->status === 'resolved' ? 'Diselesaikan' : 'Sedang Ditangani';
            \App\Models\AppNotification::notifyUser(
                $complaint->user_id,
                "Pembaruan Laporan Darurat ({$statusLabel})",
                "Koordinator menanggapi laporan \"{$complaint->title}\": {$complaint->coordinator_response}",
                $request->status === 'resolved' ? 'success' : 'info',
                route('dashboard')
            );
        }

        return back()->with('success', 'Respons berhasil disimpan.');
    }

    /**
     * [KOORDINATOR] Unduh lampiran pengaduan darurat (disimpan privat).
     */
    public function downloadAttachment(EmergencyComplaint $complaint): mixed
    {
        abort_if(Auth::user()->role !== 'koordinator', 403);

        $path = $complaint->attachment_file;
        if (!$path) {
            return back()->with('error', 'Lampiran tidak tersedia.');
        }

        return FileResponseService::streamFile($path, "Lampiran_Pengaduan_{$complaint->id}")
            ?? back()->with('error', 'File lampiran tidak ditemukan.');
    }
}
