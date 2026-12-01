<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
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
        return view('admin.users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'role'     => ['required', 'in:' . implode(',', User::ROLES)],
            'password' => ['required', 'string', 'min:6'],
            'nim'      => ['nullable', 'string', 'max:30'],
            'nip'      => ['nullable', 'string', 'max:30'],
            'prodi'    => ['nullable', 'string', 'max:100'],
            'jabatan'  => ['nullable', 'string', 'max:100'],
            'phone'    => ['nullable', 'string', 'max:20'],
        ]);

        $created = User::create([
            'name'      => $validated['name'],
            'email'     => $validated['email'],
            'username'  => $validated['username'],
            'role'      => $validated['role'],
            'password'  => Hash::make($validated['password']),
            'nim'       => $validated['nim'] ?? null,
            'nip'       => $validated['nip'] ?? null,
            'prodi'     => $validated['prodi'] ?? null,
            'jabatan'   => $validated['jabatan'] ?? null,
            'phone'     => $validated['phone'] ?? null,
            'is_active' => true,
        ]);

        AdminAuditLog::record('user.created', "Membuat akun baru {$created->name} ({$created->role}).", $created);

        return redirect()->route('admin.users.index')
            ->with('success', "Akun {$validated['name']} ({$validated['role']}) berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        $roles = User::ROLES;
        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'username' => ['required', 'string', 'max:50', 'unique:users,username,' . $user->id],
            'role'     => ['required', 'in:' . implode(',', User::ROLES)],
            'prodi'    => ['nullable', 'string', 'max:100'],
            'nim'      => ['nullable', 'string', 'max:30'],
            'phone'    => ['nullable', 'string', 'max:20'],
        ]);

        $user->update([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'username' => $validated['username'],
            'role'     => $validated['role'],
            'prodi'    => $validated['prodi'] ?? null,
            'nim'      => $validated['role'] === 'mahasiswa' ? ($validated['nim'] ?? null) : $user->nim,
            'nip'      => $validated['role'] !== 'mahasiswa' ? ($validated['nim'] ?? $user->nip) : $user->nip,
            'phone'    => $validated['phone'] ?? null,
        ]);

        AdminAuditLog::record('user.updated', "Memperbarui data pengguna {$user->name} ({$user->role}).", $user);

        return redirect()->route('admin.users.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function toggleActive(User $user): RedirectResponse
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $statusLabel = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        AdminAuditLog::record('user.toggled', "Akun {$user->name} {$statusLabel}.", $user);
        return back()->with('success', "Akun {$user->name} berhasil {$statusLabel}.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:6'],
        ]);

        $user->password = Hash::make($validated['new_password']);
        $user->setRememberToken(Str::random(60));
        $user->save();

        AdminAuditLog::record('user.password_reset', "Mereset password akun {$user->name}.", $user);
        return back()->with('success', "Password untuk {$user->name} berhasil direset.");
    }
}
