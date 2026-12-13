<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Tampilkan formulir pendaftaran akun baru dengan pilihan multi-role.
     */
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.register');
    }

    /**
     * Alias method create untuk kompatibilitas route / controller lama.
     */
    public function showRegistrationForm(): View|RedirectResponse
    {
        return $this->create();
    }

    /**
     * Proses pendaftaran akun pengguna baru (Mahasiswa atau Koordinator/Dosen).
     * Mencegah privilege escalation dan menegakkan invariant data.
     */
    public function store(Request $request): RedirectResponse
    {
        $role = $request->input('role');

        $rules = [
            'name'                  => ['required', 'string', 'max:255'],
            'email'                 => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'role'                  => ['required', 'in:mahasiswa,koordinator'],
        ];

        $customMessages = [
            'name.required'         => 'Nama lengkap wajib diisi.',
            'email.required'        => 'Alamat email wajib diisi.',
            'email.email'           => 'Format email tidak valid.',
            'email.unique'          => 'Alamat email ini sudah terdaftar.',
            'password.required'     => 'Kata sandi wajib diisi.',
            'password.min'          => 'Kata sandi minimal harus 8 karakter.',
            'password.confirmed'    => 'Konfirmasi kata sandi tidak cocok.',
            'role.required'         => 'Pilihan peran pengguna wajib ditentukan.',
            'role.in'               => 'Peran hanya boleh Mahasiswa atau Koordinator.',
            'nim.required'          => 'NIM wajib diisi untuk pendaftaran Mahasiswa.',
            'nim.unique'            => 'NIM ini sudah terdaftar sebelumnya.',
            'prodi.required'        => 'Program Studi wajib diisi.',
            'angkatan.required'     => 'Tahun angkatan wajib diisi.',
            'phone.required'        => 'Nomor WhatsApp aktif wajib diisi.',
            'phone.regex'           => 'Nomor WhatsApp harus berupa angka numerik valid.',
            'nip.required'          => 'NIP / Kode Dosen wajib diisi untuk Koordinator.',
            'nip.unique'            => 'NIP ini sudah terdaftar sebelumnya.',
            'jabatan.required'      => 'Jabatan / Unit kerja wajib diisi.',
            'coordinator_code.in'   => 'Kode otorisasi koordinator tidak valid.',
        ];

        if ($role === 'mahasiswa') {
            $rules['nim']      = ['required', 'string', 'max:30', 'unique:users,nim'];
            $rules['prodi']    = ['required', 'string', 'max:100'];
            $rules['angkatan'] = ['required', 'string', 'max:10'];
            $rules['phone']    = ['required', 'string', 'max:20', 'regex:/^[0-9]+$/'];
        } elseif ($role === 'koordinator') {
            $configuredCode = config('app.coordinator_registration_code');
            if (app()->environment('production') && empty($configuredCode)) {
                return back()->withInput()->withErrors([
                    'role' => 'Registrasi koordinator publik dinonaktifkan di production.',
                ]);
            }
            $expectedCode = (string) ($configuredCode ?: (app()->environment('production') ? '' : 'KOORDINATOR2026'));
            $providedCode = (string) $request->input('coordinator_code', '');
            if ($expectedCode === '' || !hash_equals($expectedCode, $providedCode)) {
                return back()->withInput()->withErrors([
                    'coordinator_code' => 'Kode otorisasi koordinator tidak valid atau belum diisi.',
                ]);
            }

            $rules['nip']      = ['required', 'string', 'max:30', 'unique:users,nip'];
            $rules['jabatan']  = ['required', 'string', 'max:100'];
            $rules['phone']    = ['nullable', 'string', 'max:20'];
        }

        $validated = $request->validate($rules, $customMessages);

        // Simpan data akun bersih dengan hash Bcrypt
        $user = new User([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
            'nim'      => $role === 'mahasiswa' ? $validated['nim'] : null,
            'nip'      => $role === 'koordinator' ? $validated['nip'] : null,
            'prodi'    => $role === 'mahasiswa' ? $validated['prodi'] : ($validated['jabatan'] ?? null),
            'angkatan' => $role === 'mahasiswa' ? $validated['angkatan'] : null,
            'jabatan'  => $role === 'koordinator' ? $validated['jabatan'] : null,
            'phone'    => $validated['phone'] ?? null,
        ]);
        $user->setRawRole($role === 'koordinator' ? 'koordinator' : 'mahasiswa');
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        $destination = $user->isKoordinator() ? route('admin.dashboard') : route('dashboard');
        $roleLabel = $user->isKoordinator() ? 'Dosen / Koordinator Magang' : 'Mahasiswa';

        return redirect($destination)
            ->with('success', "Pendaftaran berhasil! Akun Anda telah aktif sebagai {$roleLabel}.");
    }

    /**
     * Alias method store untuk kompatibilitas route / controller lama.
     */
    public function register(Request $request): RedirectResponse
    {
        return $this->store($request);
    }
}
