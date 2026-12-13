<?php

namespace App\Http\Controllers;

use App\Models\DailyLogbook;
use App\Models\DocumentVerification;
use App\Models\InternshipApplication;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DailyLogbookController extends Controller
{
    /**
     * Halaman utama logbook mahasiswa — timeline harian.
     */
    public function index(): View|RedirectResponse
    {
        $user = Auth::user();

        // Ambil pengajuan aktif/selesai mahasiswa
        $application = InternshipApplication::whereHas('group', function ($q) use ($user) {
            $q->whereHas('members', fn($m) => $m->where('user_id', $user->id)->where('status', 'aktif'));
        })->whereIn('status', ['diterima', 'selesai'])->latest()->first();

        $logbooks = $application
            ? DailyLogbook::where('application_id', $application->id)
                ->where('user_id', $user->id)
                ->orderByDesc('date')
                ->get()
            : collect();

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

        $application = InternshipApplication::with('group')->findOrFail($request->application_id);

        // Pastikan mahasiswa adalah anggota AKTIF kelompok pengajuan tersebut
        $isMember = $application->group && $application->group->activeMembers()->where('user_id', $user->id)->exists();
        if (!$isMember) {
            abort(403);
        }

        if ($application->status !== 'diterima') {
            return back()->withInput()->with('error', 'E-Logbook harian hanya dapat diisi saat status magang aktif (Diterima).');
        }

        // Cegah duplikat tanggal yang sama
        $exists = DailyLogbook::where('application_id', $application->id)
            ->where('user_id', $user->id)
            ->whereDate('date', $request->date)
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', "Logbook untuk tanggal {$request->date} sudah ada. Gunakan tombol Edit.");
        }

        $photoPath = null;
        if ($request->hasFile('photo_proof')) {
            $photoPath = $request->file('photo_proof')->store(
                "logbook/{$user->id}", 'public'
            );
        }

        try {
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
        } catch (\Illuminate\Database\UniqueConstraintViolationException|\Illuminate\Database\QueryException $e) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            return back()->withInput()->with('error', "Logbook untuk tanggal {$request->date} sudah tersimpan.");
        }

        if ($application->mentor_id) {
            \App\Models\AppNotification::notifyUser(
                $application->mentor_id,
                'Logbook Baru Menunggu Konfirmasi',
                "{$user->name} mengisi logbook harian untuk tanggal {$request->date}.",
                'info',
                route('mentor.dashboard')
            );
        }

        return redirect()->route('logbook.index')
            ->with('success', 'Logbook hari ini berhasil disimpan!');
    }

    /**
     * Perbarui entri logbook (hanya milik sendiri, belum di-acknowledge).
     */
    public function update(Request $request, DailyLogbook $logbook): RedirectResponse
    {
        if ($logbook->user_id !== Auth::id()) {
            abort(403);
        }

        if ($logbook->is_acknowledged) {
            return back()->with('error', 'Logbook yang sudah dikonfirmasi mentor tidak bisa diubah.');
        }

        $request->validate([
            'time_in'              => ['nullable', 'date_format:H:i'],
            'time_out'             => ['nullable', 'date_format:H:i', 'after:time_in'],
            'attendance_status'    => ['required', 'in:hadir,izin,sakit'],
            'activity_description' => ['required', 'string', 'min:10', 'max:2000'],
            'photo_proof'          => ['nullable', 'image', 'max:3072'],
        ], [
            'activity_description.required' => 'Deskripsi kegiatan wajib diisi.',
            'activity_description.min'      => 'Deskripsi kegiatan minimal 10 karakter.',
            'time_out.after'                => 'Jam pulang harus setelah jam masuk.',
        ]);

        if ($request->hasFile('photo_proof')) {
            if ($logbook->photo_proof) {
                Storage::disk('public')->delete($logbook->photo_proof);
            }
            $logbook->photo_proof = $request->file('photo_proof')->store(
                "logbook/{$logbook->user_id}", 'public'
            );
        }

        $logbook->time_in              = $request->time_in;
        $logbook->time_out             = $request->time_out;
        $logbook->attendance_status    = $request->attendance_status;
        $logbook->activity_description = $request->activity_description;
        $logbook->save();

        return redirect()->route('logbook.index')
            ->with('success', 'Entri logbook berhasil diperbarui.');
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
    public function exportPdf(Request $request, InternshipApplication $application): mixed
    {
        $user = Auth::user();

        if ($user->role === 'mahasiswa') {
            if (!$application->group || !$application->group->activeMembers()->where('user_id', $user->id)->exists()) {
                abort(403);
            }
        } elseif ($user->role === 'mentor_mitra') {
            if ($application->mentor_id !== $user->id) {
                abort(403);
            }
        } elseif ($user->role === 'dpl') {
            if ($application->dpl_id !== $user->id) {
                abort(403);
            }
        } elseif (!in_array($user->role, ['koordinator', 'tu', 'kaprodi'])) {
            abort(403);
        }

        $logbookQuery = DailyLogbook::where('application_id', $application->id);
        if ($user->role === 'mahasiswa') {
            $targetStudent = $user;
            $logbookQuery->where('user_id', $user->id);
        } elseif ($request->filled('student_id')) {
            $requestedStudentId = (int) $request->input('student_id');
            // Pastikan student_id benar-benar anggota aktif kelompok pengajuan ini (cegah IDOR & pemalsuan QR)
            $isGroupStudent = $application->group
                && $application->group->activeMembers()->where('user_id', $requestedStudentId)->exists();
            if (!$isGroupStudent) {
                abort(403, 'Mahasiswa yang diminta bukan anggota aktif pada pengajuan magang ini.');
            }
            $targetStudent = \App\Models\User::findOrFail($requestedStudentId);
            $logbookQuery->where('user_id', $targetStudent->id);
        } else {
            $targetStudent = $application->group?->leader ?? $application->group?->activeUsers()->first() ?? $user;
            if ($targetStudent) {
                $logbookQuery->where('user_id', $targetStudent->id);
            }
        }

        $logbooks = $logbookQuery->orderBy('date')->get();

        $hasGd = extension_loaded('gd') && function_exists('imagecreatefrompng') && function_exists('imagepng');

        // Konversi thumbnail foto bukti ke Base64 data URI agar aman & tampil di Dompdf
        $logbooks->transform(function ($log) use ($hasGd) {
            $log->photo_data_uri = null;

            if ($log->photo_proof && Storage::disk('public')->exists($log->photo_proof)) {
                try {
                    $fullPath = Storage::disk('public')->path($log->photo_proof);
                    $rawBytes = is_file($fullPath) ? file_get_contents($fullPath) : Storage::disk('public')->get($log->photo_proof);
                    if ($rawBytes !== false && $rawBytes !== null && $rawBytes !== '') {
                        $imgInfo = @getimagesizefromstring($rawBytes);
                        $detectedMime = $imgInfo['mime'] ?? null;
                        $ext = strtolower(pathinfo($log->photo_proof, PATHINFO_EXTENSION));
                        $mime = $detectedMime ?: match ($ext) {
                            'jpg', 'jpeg' => 'image/jpeg',
                            'png'         => 'image/png',
                            'gif'         => 'image/gif',
                            'webp'        => 'image/webp',
                            default       => 'image/jpeg',
                        };

                        if (!$hasGd && $mime !== 'image/jpeg') {
                            // Anti-crash Dompdf apabila PHP GD tidak aktif untuk format PNG/GIF/WebP
                            $log->photo_data_uri = null;
                        } elseif ($mime === 'image/jpeg') {
                            $log->photo_data_uri = 'data:image/jpeg;base64,' . base64_encode($rawBytes);
                        } else {
                            if ($mime === 'image/webp' && function_exists('imagecreatefromstring')) {
                                $img = @imagecreatefromstring($rawBytes);
                                if ($img !== false) {
                                    ob_start();
                                    imagepng($img);
                                    $pngBytes = ob_get_clean();
                                    imagedestroy($img);
                                    if ($pngBytes) {
                                        $rawBytes = $pngBytes;
                                        $mime = 'image/png';
                                    }
                                }
                            }
                            $log->photo_data_uri = 'data:' . $mime . ';base64,' . base64_encode($rawBytes);
                        }
                    }
                } catch (\Throwable $e) {
                    $log->photo_data_uri = null;
                }
            }

            return $log;
        });

        $verifyCode = Str::upper(Str::random(12));
        $verifyUrl  = url("/verify-letter/{$verifyCode}");
        $qrCode     = 'data:image/svg+xml;base64,' . QrCodeService::svgBase64($verifyUrl, 95);

        DocumentVerification::updateOrCreate(
            ['verification_code' => $verifyCode],
            [
                'document_type'   => 'rekap_logbook',
                'document_title'  => 'Rekap E-Logbook Magang',
                'document_number' => 'LOG/' . now()->format('Ymd') . "/{$application->id}",
                'user_id'         => $targetStudent?->id ?? $user->id,
                'student_name'    => $targetStudent?->name ?? $user->name,
                'student_nim'     => $targetStudent?->nim ?? '-',
                'student_prodi'   => $targetStudent?->prodi ?? 'Teknik Informatika',
                'company_name'    => $application->company?->name ?? 'Mitra Program Magang',
                'signatory_name'  => $application->mentor?->name ?? $user->name,
                'signatory_title' => 'Mentor Industri / DPL',
                'issued_at'       => now(),
                'metadata'        => ['application_id' => $application->id],
            ]
        );

        $pdf = Pdf::loadView('logbook.print_pdf', [
            'logbooks'    => $logbooks,
            'application' => $application->load(['group.leader', 'company', 'mentor', 'dpl']),
            'student'     => $targetStudent,
            'verifyCode'  => $verifyCode,
            'qrCode'      => $qrCode,
        ])->setPaper('a4', 'portrait');

        $filename = "rekap-logbook-{$application->id}-" . now()->format('Ymd') . '.pdf';
        return response($pdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
