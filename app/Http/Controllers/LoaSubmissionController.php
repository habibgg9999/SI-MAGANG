<?php

namespace App\Http\Controllers;

use App\Mail\MentorAccountCreatedMail;
use App\Models\Company;
use App\Models\InternshipApplication;
use App\Models\User;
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

        if ($application->status !== 'diterima') {
            return back()->with('error', 'LOA hanya bisa diunggah setelah pengajuan magang diterima.');
        }

        return view('applications.upload_loa', compact('application', 'user'));
    }

    /**
     * Simpan LOA & data mentor lapangan yang diisi mahasiswa.
     */
    public function uploadLoa(Request $request, InternshipApplication $application): RedirectResponse
    {
        $user = Auth::user();

        if ($application->group->leader_id !== $user->id) {
            abort(403);
        }

        $request->validate([
            'loa_file'          => ['required', 'file', 'mimes:pdf,jpg,png', 'max:5120'],
            'mentor_name'       => ['required', 'string', 'max:255'],
            'mentor_email'      => ['required', 'email', 'max:255'],
            'mentor_phone'      => ['nullable', 'string', 'max:20'],
            'mentor_jabatan'    => ['required', 'string', 'max:100'],
        ], [
            'loa_file.required' => 'File LOA wajib diunggah.',
            'loa_file.mimes'    => 'LOA harus berformat PDF, JPG, atau PNG.',
            'mentor_name.required'    => 'Nama mentor wajib diisi.',
            'mentor_email.required'   => 'Email kantor mentor wajib diisi.',
            'mentor_jabatan.required' => 'Jabatan mentor wajib diisi.',
        ]);

        // Simpan file LOA
        $loaPath = $request->file('loa_file')->store(
            "loa/{$application->id}", 'public'
        );

        $application->loa_file         = $loaPath;
        $application->loa_uploaded_at  = now();

        // Simpan data mentor sementara di notes (akan diproses saat koordinator approve)
        $mentorData = json_encode([
            'name'    => $request->mentor_name,
            'email'   => $request->mentor_email,
            'phone'   => $request->mentor_phone,
            'jabatan' => $request->mentor_jabatan,
        ]);
        $application->notes = $application->notes
            ? $application->notes . "\n[MENTOR_DATA]:{$mentorData}"
            : "[MENTOR_DATA]:{$mentorData}";
        $application->save();

        return redirect()->route('dashboard')
            ->with('success', 'LOA berhasil diunggah! Koordinator akan memverifikasi dan membuatkan akun mentor industri.');
    }

    /**
     * [KOORDINATOR] Setujui LOA + auto-create akun Mentor Mitra.
     */
    public function approveLoa(Request $request, InternshipApplication $application): RedirectResponse
    {
        if (!in_array(Auth::user()->role, ['koordinator'])) {
            abort(403);
        }

        if (!$application->loa_file) {
            return back()->with('error', 'LOA belum diunggah mahasiswa.');
        }

        // Parsing data mentor dari notes
        $mentorData = $this->parseMentorData($application->notes);
        if (!$mentorData) {
            return back()->with('error', 'Data mentor tidak ditemukan. Minta mahasiswa mengisi ulang.');
        }

        // Cek apakah akun mentor sudah ada (by email)
        $mentor = User::where('email', $mentorData['email'])->first();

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
                // Jika mail belum dikonfigurasi, cukup log
                \Illuminate\Support\Facades\Log::info("Mentor account created: {$mentor->email} | pass: {$randomPassword}");
            }
        } else {
            // Update company_id jika mentor sudah ada
            $mentor->company_id = $application->company_id;
            $mentor->save();
        }

        // Binding mentor ke aplikasi
        $application->mentor_id = $mentor->id;
        $application->save();

        return back()->with('success',
            "LOA disetujui. Akun Mentor Mitra untuk {$mentor->name} berhasil dibuat/ditautkan. "
            . "Informasi login dikirim ke {$mentor->email}."
        );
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
