@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 space-y-1">
            <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                </svg>
                <span>Koordinator Magang Program Studi</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Manajemen Pengguna &amp; Akun</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Kelola akun mahasiswa, Dosen Pembimbing Lapangan (DPL), Pembimbing Lapangan (Mentor Industri), Admin Tata Usaha (TU), Career Development Center (CDC), dan Ketua Program Studi (Kaprodi).</p>
        </div>
        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.dashboard') }}"
               class="inline-flex items-center gap-2 px-4 h-10 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-xs whitespace-nowrap shrink-0">
                Dashboard
            </a>
            <a href="{{ route('admin.users.create') }}"
               class="inline-flex items-center gap-2 px-4 h-10 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah Pengguna
            </a>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4">
        <form action="{{ route('admin.users.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                </svg>
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, email, NIM/NIP, atau username..."
                       class="w-full h-10 pl-10 pr-4 text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
            </div>
            <select name="role"
                    class="sm:w-52 h-10 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                <option value="">Semua Role</option>
                @foreach ($roles as $r)
                    <option value="{{ $r }}" @selected($role === $r)>{{ strtoupper(str_replace('_', ' ', $r)) }}</option>
                @endforeach
            </select>
            <div class="flex items-center gap-2">
                <button type="submit"
                        class="h-10 px-5 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs transition whitespace-nowrap shrink-0">
                    Cari
                </button>
                @if ($search || $role)
                    <a href="{{ route('admin.users.index') }}"
                       class="h-10 inline-flex items-center px-4 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200/70 rounded-xl transition whitespace-nowrap shrink-0">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Users Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                <thead class="bg-slate-50/80 border-b border-slate-200/80">
                    <tr>
                        <th class="px-4 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Pengguna</th>
                        <th class="px-4 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Username</th>
                        <th class="px-4 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Role</th>
                        <th class="px-4 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Status</th>
                        <th class="px-4 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Reset Password</th>
                        <th class="px-4 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $u)
                        @php $isActive = $u->is_active ?? true; @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-4 py-3.5 min-w-0 max-w-xs">
                                <p class="font-semibold text-slate-900 break-words">{{ $u->name }}</p>
                                <p class="text-xs text-slate-500 break-words">{{ $u->email }}</p>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs tabular-nums text-slate-700 whitespace-nowrap">{{ $u->username }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                                    {{ strtoupper(str_replace('_', ' ', $u->role)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium {{ $isActive ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isActive ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                    {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <form action="{{ route('admin.users.reset-password', $u) }}" method="POST" class="flex items-center gap-1.5">
                                    @csrf
                                    <input type="password" name="new_password" required minlength="8" placeholder="Min. 8 karakter"
                                           class="w-32 h-8 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-lg px-2.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 focus:outline-none">
                                    <button type="submit"
                                            class="h-8 px-2.5 text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200/80 rounded-lg transition whitespace-nowrap shrink-0">
                                        Reset
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.users.edit', $u) }}"
                                       class="inline-flex items-center h-8 px-3 text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 rounded-lg transition whitespace-nowrap shrink-0">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.users.toggle-active', $u) }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                                class="h-8 px-3 text-xs font-semibold rounded-lg border transition whitespace-nowrap shrink-0 {{ $isActive ? 'text-rose-700 bg-rose-50 border-rose-200 hover:bg-rose-100' : 'text-emerald-700 bg-emerald-50 border-emerald-200 hover:bg-emerald-100' }}">
                                            {{ $isActive ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-14 px-6 text-center text-sm text-slate-500">
                                Tidak ada pengguna yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
