<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Company;
use App\Models\InternshipApplication;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $role = $request->input('role');
        $search = $request->input('search');

        $query = User::query()->orderByDesc('created_at');

        if ($role && in_array($role, User::ROLES)) {
            $query->where('role', $role);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%")
                  ->orWhere('nim', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();
        $roles = User::ROLES;

        return view('admin.users.index', compact('users', 'roles', 'role', 'search'));
    }

    public function create(): View
    {
        $roles = User::ROLES;
        $companies = Company::where('is_approved', true)->orderBy('name')->get(['id', 'name', 'city']);
        return view('admin.users.create', compact('roles', 'companies'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email', 'max:255', 'unique:users,email'],
            'username'   => ['required', 'string', 'max:50', 'unique:users,username'],
            'role'       => ['required', 'in:' . implode(',', User::ROLES)],
            'password'   => ['required', 'string', 'min:8'],
            'nim'        => ['nullable', 'string', 'max:30', 'unique:users,nim'],
            'nip'        => ['nullable', 'string', 'max:30'],
            'prodi'      => ['nullable', 'string', 'max:100'],
            'angkatan'   => ['nullable', 'string', 'max:10'],
            'semester'   => ['nullable', 'integer', 'min:1', 'max:14'],
            'jabatan'    => ['nullable', 'string', 'max:100'],
            'phone'      => ['nullable', 'string', 'max:20'],
            'company_id' => ['nullable', 'exists:companies,id'],
        ], [
            'nim.unique'   => 'NIM ini sudah terdaftar pada akun lain.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $isMahasiswa = $validated['role'] === 'mahasiswa';
        $created = User::create([
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'username'   => $validated['username'],
            'role'       => $validated['role'],
            'password'   => Hash::make($validated['password']),
            'nim'        => $isMahasiswa && !empty($validated['nim']) ? $validated['nim'] : null,
            'nip'        => !$isMahasiswa && !empty($validated['nip']) ? $validated['nip'] : null,
            'prodi'      => $validated['prodi'] ?? null,
            'angkatan'   => $isMahasiswa ? ($validated['angkatan'] ?? null) : null,
            'semester'   => $isMahasiswa ? ($validated['semester'] ?? null) : null,
            'jabatan'    => $validated['jabatan'] ?? null,
            'phone'      => $validated['phone'] ?? null,
            'company_id' => $validated['role'] === 'mentor_mitra' ? ($validated['company_id'] ?? null) : null,
            'is_active'  => true,
        ]);

        AdminAuditLog::record('user.created', "Membuat akun baru {$created->name} ({$created->role}).", $created);

        return redirect()->route('admin.users.index')
            ->with('success', "Akun {$validated['name']} ({$validated['role']}) berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        $roles = User::ROLES;
        $companies = Company::where('is_approved', true)->orderBy('name')->get(['id', 'name', 'city']);
        return view('admin.users.edit', compact('user', 'roles', 'companies'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'username'   => ['required', 'string', 'max:50', 'unique:users,username,' . $user->id],
            'role'       => ['required', 'in:' . implode(',', User::ROLES)],
            'prodi'      => ['nullable', 'string', 'max:100'],
            'angkatan'   => ['nullable', 'string', 'max:10'],
            'semester'   => ['nullable', 'integer', 'min:1', 'max:14'],
            'nim'        => ['nullable', 'string', 'max:30', 'unique:users,nim,' . $user->id],
            'nip'        => ['nullable', 'string', 'max:30'],
            'jabatan'    => ['nullable', 'string', 'max:100'],
            'phone'      => ['nullable', 'string', 'max:20'],
            'company_id' => ['nullable', 'exists:companies,id'],
        ], [
            'nim.unique' => 'NIM ini sudah digunakan oleh pengguna lain.',
        ]);

        // Cegah Koordinator menurunkan role dirinya sendiri (self-lockout)
        if ((int) $user->id === (int) Auth::id() && $validated['role'] !== 'koordinator') {
            return back()->withInput()->with('error', 'Anda tidak dapat mengubah role akun Koordinator milik Anda sendiri.');
        }

        // Lindungi integritas penugasan aktif saat role berubah
        if ($validated['role'] !== $user->role) {
            if ($user->role === 'dpl' && InternshipApplication::where('dpl_id', $user->id)->where('status', 'diterima')->exists()) {
                return back()->withInput()->with('error', 'Role DPL tidak dapat diubah selama masih memiliki kelompok bimbingan aktif. Alihkan plotting DPL terlebih dahulu.');
            }
            if ($user->role === 'mentor_mitra' && InternshipApplication::where('mentor_id', $user->id)->where('status', 'diterima')->exists()) {
                return back()->withInput()->with('error', 'Role Mentor Mitra tidak dapat diubah selama masih membimbing pengajuan magang aktif.');
            }
            if ($user->role === 'mahasiswa') {
                $activeGroup = $user->currentActiveGroup();
                if ($activeGroup && $activeGroup->hasBlockingApplication()) {
                    return back()->withInput()->with('error', 'Role mahasiswa tidak dapat diubah selama tergabung pada pengajuan magang aktif (Menunggu/Diterima/Selesai).');
                }
            }
        }

        $isMahasiswa = $validated['role'] === 'mahasiswa';
        $nimValue = $isMahasiswa
            ? ($request->has('nim') ? (filled($validated['nim'] ?? null) ? $validated['nim'] : null) : $user->nim)
            : null;
        $nipValue = !$isMahasiswa
            ? ($request->has('nip') ? (filled($validated['nip'] ?? null) ? $validated['nip'] : null) : $user->nip)
            : null;
        $jabatanValue = $request->has('jabatan')
            ? (filled($validated['jabatan'] ?? null) ? $validated['jabatan'] : null)
            : $user->jabatan;
        $companyIdValue = $validated['role'] === 'mentor_mitra'
            ? ($request->has('company_id') ? ($validated['company_id'] ?: null) : $user->company_id)
            : null;

        $user->update([
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'username'   => $validated['username'],
            'role'       => $validated['role'],
            'prodi'      => $validated['prodi'] ?? null,
            'angkatan'   => $isMahasiswa ? ($request->has('angkatan') ? ($validated['angkatan'] ?: null) : $user->angkatan) : null,
            'semester'   => $isMahasiswa ? ($request->has('semester') ? ($validated['semester'] ?: null) : $user->semester) : null,
            'nim'        => $nimValue,
            'nip'        => $nipValue,
            'jabatan'    => $jabatanValue,
            'phone'      => $validated['phone'] ?? null,
            'company_id' => $companyIdValue,
        ]);

        AdminAuditLog::record('user.updated', "Memperbarui data pengguna {$user->name} ({$user->role}).", $user);

        return redirect()->route('admin.users.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function toggleActive(User $user): RedirectResponse
    {
        if ((int) $user->id === (int) Auth::id()) {
            return back()->with('error', 'Tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->is_active = !$user->is_active;
        if (!$user->is_active) {
            $user->setRememberToken(Str::random(60));
        }
        $user->save();

        // Putus semua sesi aktif pengguna yang baru dinonaktifkan
        if (!$user->is_active && \Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $statusLabel = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        AdminAuditLog::record('user.toggled', "Akun {$user->name} {$statusLabel}.", $user);
        return back()->with('success', "Akun {$user->name} berhasil {$statusLabel}.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:8'],
        ], [
            'new_password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $user->password = Hash::make($validated['new_password']);
        $user->setRememberToken(Str::random(60));
        $user->save();

        // Putus semua sesi aktif pengguna setelah reset password oleh admin
        if (\Illuminate\Support\Facades\Schema::hasTable('sessions')) {
            \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        AdminAuditLog::record('user.password_reset', "Mereset password akun {$user->name}.", $user);
        return back()->with('success', "Password untuk {$user->name} berhasil direset.");
    }
}
