<?php

namespace App\Http\Controllers;

use App\Models\DailyLogbook;
use App\Models\InternshipApplication;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DailyLogbookController extends Controller
{
    /**
     * Halaman utama logbook mahasiswa — timeline harian.
     */
    public function index(): View|RedirectResponse
    {
        $user = Auth::user();

        // Ambil pengajuan aktif mahasiswa
        $application = InternshipApplication::whereHas('group', function ($q) use ($user) {
            $q->whereHas('members', fn($m) => $m->where('user_id', $user->id)->where('status', 'aktif'));
        })->where('status', 'diterima')->latest()->first();

        if (!$application) {
            return redirect()->route('dashboard')
                ->with('error', 'Belum ada pengajuan magang yang diterima. Logbook hanya tersedia saat magang aktif.');
        }

        // Load all for stats, paginate for display
        $logbooks = DailyLogbook::where('application_id', $application->id)
            ->where('user_id', $user->id)
            ->orderByDesc('date')
            ->get();

        return view('logbook.index', compact('application', 'logbooks', 'user'));
    }

    /**
     * Simpan entri logbook harian baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $request->validate([
            'application_id'       => ['required', 'exists:internship_applications,id'],
            'date'                 => ['required', 'date', 'before_or_equal:today'],
            'time_in'              => ['nullable', 'date_format:H:i'],
            'time_out'             => ['nullable', 'date_format:H:i', 'after:time_in'],
            'attendance_status'    => ['required', 'in:hadir,izin,sakit'],
            'activity_description' => ['required', 'string', 'min:10', 'max:2000'],
            'photo_proof'          => ['nullable', 'image', 'max:3072'],
        ], [
            'date.before_or_equal'          => 'Tidak bisa mengisi logbook untuk tanggal mendatang.',
            'activity_description.required' => 'Deskripsi kegiatan wajib diisi.',
            'activity_description.min'      => 'Deskripsi kegiatan minimal 10 karakter.',
            'time_out.after'                => 'Jam pulang harus setelah jam masuk.',
        ]);

        $application = InternshipApplication::findOrFail($request->application_id);

        // Pastikan mahasiswa adalah anggota kelompok pengajuan tersebut
        $isMember = $application->group->members()->where('user_id', $user->id)->exists();
        if (!$isMember) abort(403);

        // Cegah duplikat tanggal yang sama
        $exists = DailyLogbook::where('application_id', $application->id)
            ->where('user_id', $user->id)
            ->whereDate('date', $request->date)
            ->exists();

        if ($exists) {
            return back()->with('error', "Logbook untuk tanggal {$request->date} sudah ada. Gunakan tombol Edit.");
        }

        $photoPath = null;
        if ($request->hasFile('photo_proof')) {
            $photoPath = $request->file('photo_proof')->store(
                "logbook/{$user->id}", 'public'
            );
        }

        DailyLogbook::create([
            'application_id'       => $application->id,
            'user_id'              => $user->id,
            'date'                 => $request->date,
            'time_in'              => $request->time_in,
            'time_out'             => $request->time_out,
            'attendance_status'    => $request->attendance_status,
            'activity_description' => $request->activity_description,
            'photo_proof'          => $photoPath,
            'is_acknowledged'      => false,
        ]);

        return redirect()->route('logbook.index')
            ->with('success', 'Logbook hari ini berhasil disimpan!');
    }

    /**
     * Hapus entri logbook (hanya milik sendiri, belum di-acknowledge).
     */
    public function destroy(DailyLogbook $logbook): RedirectResponse
    {
        if ($logbook->user_id !== Auth::id()) abort(403);
        if ($logbook->is_acknowledged) {
            return back()->with('error', 'Logbook yang sudah dikonfirmasi mentor tidak bisa dihapus.');
        }
        if ($logbook->photo_proof) Storage::disk('public')->delete($logbook->photo_proof);
        $logbook->delete();

        return back()->with('success', 'Entri logbook berhasil dihapus.');
    }

    /**
     * Cetak rekap E-Logbook PDF ber-QR Code.
     */
    public function exportPdf(InternshipApplication $application): mixed
    {
        $user = Auth::user();

        // Mahasiswa hanya bisa print milik sendiri; mentor & DPL bisa akses semua yg dibimbingnya
        if ($user->role === 'mahasiswa' && !$application->group->members()->where('user_id', $user->id)->exists()) {
            abort(403);
        }

        // Jika mentor, pastikan adalah mentor_id pengajuan ini
        if ($user->role === 'mentor_mitra' && $application->mentor_id !== $user->id) {
            abort(403);
        }

        $logbooks = DailyLogbook::where('application_id', $application->id)
            ->where('user_id', $user->id)
            ->orderBy('date')
            ->get();

        $qrCode = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode(url("/verify-letter/" . \Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(10))));

        $pdf = Pdf::loadView('logbook.print_pdf', [
            'logbooks'    => $logbooks,
            'application' => $application->load(['user', 'company', 'mentor', 'dpl']),
            'qrCode'      => $qrCode,
        ])->setPaper('a4', 'portrait');

        $filename = "rekap-logbook-{$user->id}-" . now()->format('Ymd') . '.pdf';
        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
