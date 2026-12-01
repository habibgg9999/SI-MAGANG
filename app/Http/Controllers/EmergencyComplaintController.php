<?php

namespace App\Http\Controllers;

use App\Models\EmergencyComplaint;
use App\Models\InternshipApplication;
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
        $application = InternshipApplication::findOrFail($request->application_id);

        if (!$application->group->members()->where('user_id', $user->id)->exists()) {
            abort(403, 'Anda tidak terdaftar dalam pengajuan magang ini.');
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

        $request->validate([
            'coordinator_response' => ['required', 'string', 'max:1000'],
            'status'               => ['required', 'in:in_review,resolved'],
        ]);

        $complaint->coordinator_response = $request->coordinator_response;
        $complaint->status               = $request->status;
        if ($request->status === 'resolved') {
            $complaint->resolved_at = now();
        }
        $complaint->save();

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

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->download($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->download($path);
        }

        return back()->with('error', 'File lampiran tidak ditemukan.');
    }
}
