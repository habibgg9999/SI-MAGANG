<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman formulir login.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi pengguna (Mendukung Username, Email, Nama, NIM, atau NIP).
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'login'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required'    => 'Silakan masukkan Username atau Email Anda.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginInput = trim($request->input('login'));
        $password = $request->input('password');
        $remember = $request->boolean('remember');

        // Cari seluruh kandidat berdasarkan username, email, NIM, atau NIP (aman jika NIP tidak unik)
        $candidates = User::query()
            ->where('username', $loginInput)
            ->orWhere('email', $loginInput)
            ->orWhere('nim', $loginInput)
            ->orWhere('nip', $loginInput)
            ->get();

        $user = $candidates->first(fn (User $candidate) => Hash::check($password, $candidate->password));

        if (!$user) {
            throw ValidationException::withMessages([
                'login' => ['Kredensial tidak valid. Periksa kembali username/email dan password Anda.'],
            ]);
        }

        if (!($user->is_active ?? true)) {
            throw ValidationException::withMessages([
                'login' => ['Akun Anda sedang dinonaktifkan. Hubungi Koordinator Magang.'],
            ]);
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        // Bersihkan intended URL jika mengarah ke portal role yang tidak diizinkan bagi pengguna ini
        $intended = $request->session()->get('url.intended');
        if ($intended) {
            $intendedPath = '/' . ltrim((string) parse_url($intended, PHP_URL_PATH), '/');
            $portalGuards = [
                '/admin'            => ['koordinator'],
                '/tu'               => ['tu', 'koordinator', 'kaprodi'],
                '/cdc'              => ['cdc', 'koordinator'],
                '/kaprodi'          => ['kaprodi'],
                '/dpl'              => ['dpl'],
                '/mentor'           => ['mentor_mitra'],
                '/documents'        => ['mahasiswa'],
                '/logbook'          => ['mahasiswa'],
                '/consultations'    => ['mahasiswa'],
                '/reports'          => ['mahasiswa'],
                '/company-requests' => ['mahasiswa'],
                '/my-evaluations'   => ['mahasiswa'],
                '/emergency'        => ['mahasiswa'],
            ];
            foreach ($portalGuards as $prefix => $allowedRoles) {
                if (($intendedPath === $prefix || str_starts_with($intendedPath, $prefix . '/'))
                    && !in_array($user->role, $allowedRoles, true)) {
                    $request->session()->forget('url.intended');
                    break;
                }
            }
        }

        $destination = match ($user->role) {
            'koordinator'  => route('admin.dashboard'),
            'kaprodi'      => route('kaprodi.dashboard'),
            'tu'           => route('tu.dashboard'),
            'cdc'          => route('cdc.dashboard'),
            'dpl'          => route('dpl.dashboard'),
            'mentor_mitra' => route('mentor.dashboard'),
            default        => route('dashboard'),
        };
        return redirect()->intended($destination)
            ->with('success', "Selamat datang kembali, {$user->name}!");
    }

    /**
     * Tampilkan halaman formulir pendaftaran akun baru dengan pemilihan role.
     */
    public function showRegistrationForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.register');
    }

    /**
     * Proses registrasi akun baru (Mahasiswa atau Dosen/Koordinator).
     */
    public function register(Request $request): RedirectResponse
    {
        $role = $request->input('role', 'mahasiswa');

        if ($role === 'koordinator') {
            $configuredCode = config('app.coordinator_registration_code');

            if (!app()->environment('testing') && empty($configuredCode)) {
                return back()->withInput()->withErrors([
                    'role' => 'Registrasi koordinator publik dinonaktifkan karena kode otorisasi belum dikonfigurasi. Hubungi Admin Kampus.',
                ]);
            }

            $expectedCode = (string) ($configuredCode ?: (app()->environment('testing') ? 'KOORDINATOR2026' : ''));
            $providedCode = (string) $request->input('coordinator_code', '');
            if ($expectedCode === '' || !hash_equals($expectedCode, $providedCode)) {
                return back()->withInput()->withErrors([
                    'coordinator_code' => 'Kode otorisasi koordinator tidak valid atau belum diisi.',
                ]);
            }
        }

        $rules = [
            'name'                  => ['required', 'string', 'max:255'],
            'email'                 => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'username'              => ['nullable', 'string', 'max:50', 'unique:users,username'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'role'                  => ['required', 'in:mahasiswa,koordinator'],
            'nim'                   => ['nullable', 'string', 'max:30', 'unique:users,nim'],
            'nip'                   => ['nullable', 'string', 'max:30'],
            'prodi'                 => ['nullable', 'string', 'max:100'],
            'angkatan'              => ['nullable', 'string', 'max:10'],
            'jabatan'               => ['nullable', 'string', 'max:100'],
            'phone'                 => ['nullable', 'string', 'max:20'],
            'semester'              => ['nullable', 'integer', 'min:1', 'max:14'],
            'ipk'                   => ['nullable', 'numeric', 'min:0.00', 'max:4.00'],
        ];

        $customMessages = [
            'name.required'         => 'Nama lengkap wajib diisi.',
            'email.required'        => 'Alamat email wajib diisi.',
            'email.email'           => 'Format email tidak valid.',
            'email.unique'          => 'Alamat email ini sudah terdaftar.',
            'username.unique'       => 'Username ini sudah digunakan, silakan pilih yang lain.',
            'nim.unique'            => 'NIM ini sudah terdaftar pada akun lain.',
            'password.required'     => 'Password wajib diisi.',
            'password.min'          => 'Password minimal harus 8 karakter.',
            'password.confirmed'    => 'Konfirmasi password tidak cocok.',
            'role.required'         => 'Role pengguna wajib dipilih.',
            'role.in'               => 'Role wajib salah satu dari: mahasiswa atau koordinator.',
        ];

        $validated = $request->validate($rules, $customMessages);

        // Jika username tidak diisi, buat otomatis dari email
        $username = !empty($validated['username']) 
            ? $validated['username'] 
            : explode('@', $validated['email'])[0];

        // Pastikan username unik
        $baseUsername = $username;
        $counter = 1;
        while (User::where('username', $username)->exists()) {
            $username = $baseUsername . $counter;
            $counter++;
        }

        $user = new User([
            'name'     => $validated['name'],
            'username' => $username,
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'nim'      => !empty($validated['nim']) ? $validated['nim'] : null,
            'nip'      => !empty($validated['nip']) ? $validated['nip'] : null,
            'prodi'    => $validated['prodi'] ?? ($role === 'mahasiswa' ? 'Teknik Informatika' : ($validated['jabatan'] ?? 'Koordinator Magang')),
            'angkatan' => $validated['angkatan'] ?? ($role === 'mahasiswa' ? date('Y') : null),
            'jabatan'  => $validated['jabatan'] ?? ($role === 'koordinator' ? 'Koordinator Magang' : null),
            'phone'    => $validated['phone'] ?? null,
            'semester' => $validated['semester'] ?? null,
            'ipk'      => $validated['ipk'] ?? null,
        ]);
        // Penetapan role dilakukan eksplisit setelah otorisasi kode koordinator terverifikasi
        $user->setRawRole($role === 'koordinator' ? 'koordinator' : 'mahasiswa');
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        $destination = match ($user->role) {
            'koordinator'  => route('admin.dashboard'),
            'kaprodi'      => route('kaprodi.dashboard'),
            'tu'           => route('tu.dashboard'),
            'cdc'          => route('cdc.dashboard'),
            'dpl'          => route('dpl.dashboard'),
            'mentor_mitra' => route('mentor.dashboard'),
            default        => route('dashboard'),
        };
        $roleLabel = $user->isKoordinator() ? 'Dosen / Koordinator' : 'Mahasiswa';

        return redirect($destination)
            ->with('success', "Pendaftaran berhasil! Selamat datang, {$user->name} ({$roleLabel}).");
    }

    /**
     * Logout pengguna dari sesi saat ini.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('companies.index')
            ->with('success', 'Anda telah berhasil keluar dari akun.');
    }

    /**
     * Tampilkan profil pengguna yang sedang login.
     */
    public function showProfile(): View
    {
        $user = Auth::user();
        $myGroup = $user->currentActiveGroup();

        return view('profile.show', compact('user', 'myGroup'));
    }

    /**
     * Perbarui data profil pengguna.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $rules = [
            'name'   => ['required', 'string', 'max:255'],
            'phone'  => ['nullable', 'string', 'max:20'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        $hasActiveGroup = $user->isMahasiswa() && $user->hasActiveGroup();

        if ($user->isMahasiswa()) {
            $rules['prodi']     = [$hasActiveGroup && filled($user->prodi) ? 'nullable' : 'required', 'string', 'max:100'];
            $rules['angkatan']  = [$hasActiveGroup && filled($user->angkatan) ? 'nullable' : 'required', 'string', 'max:10'];
            $rules['semester']  = ['nullable', 'integer', 'min:1', 'max:14'];
            $rules['ipk']       = ['nullable', 'numeric', 'min:0.00', 'max:4.00'];
        } else {
            $rules['jabatan']  = ['required', 'string', 'max:100'];
        }

        if ($request->filled('password')) {
            $rules['current_password'] = ['required', 'current_password'];
            $rules['password']         = ['required', 'string', 'min:8', 'confirmed'];
        }

        $validated = $request->validate($rules, [
            'current_password.required'         => 'Password saat ini wajib diisi untuk mengganti password.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.min'                      => 'Password baru minimal harus 8 karakter.',
            'password.confirmed'                => 'Konfirmasi password baru tidak cocok.',
            'avatar.image'                      => 'Foto profil harus berupa file gambar yang valid.',
            'avatar.mimes'                      => 'Foto profil harus berformat JPG, JPEG, PNG, atau WEBP.',
            'avatar.max'                        => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                \App\Services\FileResponseService::safeDelete($user->avatar, ['public']);
            }
            $user->avatar = $request->file('avatar')->store("avatars/{$user->id}", 'public');
        }

        $user->name = $validated['name'];
        $user->phone = $validated['phone'] ?? null;

        if ($user->isMahasiswa()) {
            // Kunci prodi/angkatan/semester selama mahasiswa tergabung dalam kelompok aktif untuk mencegah bypass 1-cohort & syarat semester
            if (!$hasActiveGroup || !filled($user->prodi)) {
                $user->prodi = $validated['prodi'] ?? $user->prodi;
            }
            if (!$hasActiveGroup || !filled($user->angkatan)) {
                $user->angkatan = $validated['angkatan'] ?? $user->angkatan;
            }
            if ($user->semester === null) {
                $user->semester = $validated['semester'] ?? $user->semester;
            }
            $user->ipk = $validated['ipk'] ?? $user->ipk;
        } else {
            $user->jabatan = $validated['jabatan'];
        }

        if ($request->filled('password')) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return back()->with('success', 'Profil Anda berhasil diperbarui!');
    }
}
