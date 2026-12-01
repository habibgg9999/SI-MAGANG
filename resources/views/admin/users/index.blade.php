@extends('layouts.app')

@section('title', 'Manajemen Pengguna — Admin SIMAGANG')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900">Manajemen Pengguna & Role</h1>
            <p class="text-sm text-slate-500">Kelola akun Mahasiswa, DPL, CDC, TU, Kaprodi, Koordinator, dan Mentor.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold">
            + Tambah Akun Baru
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-2xl p-4 bg-emerald-50 border border-emerald-200 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-2xl p-4 bg-rose-50 border border-rose-200 text-sm font-semibold text-rose-800">{{ session('error') }}</div>
    @endif

    <form method="GET" class="flex flex-wrap gap-3 bg-white p-4 rounded-2xl border border-slate-200">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, email, NIM/NIP..." class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm flex-1 min-w-[200px]">
        <select name="role" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            <option value="">Semua Role</option>
            @foreach($roles as $r)
                <option value="{{ $r }}" @selected($role === $r)>{{ strtoupper($r) }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-sm font-bold">Filter</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Nama & Email</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $u->name }}</div>
                                <div class="text-xs text-slate-500">{{ $u->email }} ({{ $u->username }})</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-800">{{ $u->role }}</span>
                            </td>
                            <td class="px-4 py-3">
                                @if($u->is_active ?? true)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Aktif</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.users.edit', $u) }}" class="px-3 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-semibold hover:bg-indigo-100">Edit</a>
                                    <form action="{{ route('admin.users.toggle-active', $u) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 rounded-lg border border-slate-300 text-xs font-semibold hover:bg-slate-50">
                                            {{ ($u->is_active ?? true) ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.users.reset-password', $u) }}" method="POST" class="flex items-center gap-1">
                                        @csrf
                                        <input type="text" name="new_password" placeholder="Password baru" required minlength="6" class="px-2 py-1 rounded-lg border border-slate-300 text-xs w-28">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-600 text-white text-xs font-semibold">Reset</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{ $users->links() }}
</div>
@endsection
