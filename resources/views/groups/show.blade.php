@extends('layouts.app')

@section('title', 'Detail Kelompok - ' . $group->name)

@section('content')
@php
    $activeMembersCount = $group->activeMembers->count();
    $isFull = $group->isFull();
    $isOpen = $group->is_open && !$isFull;
    $latestApp = $group->latestApplication;
    $canViewPrivate = $isMember || ($currentUser && !$currentUser->isMahasiswa());
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <!-- 1. HEADER SECTION -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-indigo-600">
                Detail Kelompok
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                Bersama menuju satu tujuan.
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Kelola anggota tim, pantau riwayat pengajuan mitra, dan akses berkas pengajuan.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('groups.index') }}"
               class="inline-flex items-center gap-1.5 px-3.5 h-10 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold border border-slate-200/80 shadow-2xs transition-all whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Direktori</span>
            </a>

            <a href="{{ route('forum.index') }}"
               class="inline-flex items-center gap-2 px-4 h-10 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold border border-slate-200/80 shadow-2xs transition-all whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
                <span>Buka Forum Tim</span>
            </a>

            @if($isLeader && !$isFull && !$group->hasBlockingApplication())
                <button type="button"
                        onclick="document.getElementById('inviteMemberSection')?.scrollIntoView({ behavior: 'smooth' })"
                        class="inline-flex items-center gap-2 px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Undang Anggota</span>
                </button>
            @endif
        </div>
    </div>

    <!-- 2. KELOMPOK HERO CARD -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="flex items-start sm:items-center gap-4 min-w-0">
            <div class="w-14 h-14 rounded-2xl bg-indigo-600 text-white font-bold text-xl flex items-center justify-center shrink-0 shadow-xs">
                {{ strtoupper(substr($group->name, 0, 1) . substr(strstr($group->name, ' ') ?: ' ', 1, 1)) }}
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight leading-snug break-words">
                        {{ $group->name }}
                    </h2>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                        <span>{{ $isLeader ? 'Ketua Kelompok' : ($isMember ? 'Anggota Tim' : 'Kelompok Mahasiswa') }}</span>
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 mt-1.5">
                    <span>{{ $group->description ?? ($group->leader?->prodi ?? 'Mahasiswa') }}</span>
                    <span class="text-slate-300">&bull;</span>
                    <span>Ketua: <strong class="font-semibold text-slate-800">{{ $group->leader?->name ?? '-' }}</strong></span>
                    <span class="text-slate-300">&bull;</span>
                    <span>Prodi: <strong class="font-semibold text-slate-800">{{ $group->leader?->prodi ?? '-' }}</strong> (<span class="tabular-nums">{{ $group->leader?->angkatan ?? '-' }}</span>)</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="tabular-nums">Kapasitas: <strong class="font-semibold text-slate-800">{{ $activeMembersCount }}/{{ $group->max_members }}</strong> Mahasiswa</span>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-4 border-t lg:border-t-0 pt-4 lg:pt-0 border-slate-100 shrink-0">
            @if($latestApp)
                <div class="text-left lg:text-right">
                    <span class="text-[11px] text-slate-400 block font-medium">Status Pengajuan Mitra</span>
                    @if($latestApp->status === 'selesai')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 mt-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                            <span>Magang Selesai</span>
                        </span>
                    @elseif($latestApp->status === 'diterima')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 mt-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>Diterima Mitra</span>
                        </span>
                    @elseif($latestApp->status === 'ditolak')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 mt-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            <span>Pengajuan Ditolak</span>
                        </span>
                    @elseif($latestApp->status === 'dibatalkan')
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-300 mt-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            <span>Pengajuan Dibatalkan</span>
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 mt-1">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>Menunggu verifikasi</span>
                        </span>
                    @endif
                    <span class="text-[11px] text-slate-400 block mt-1 tabular-nums">
                        Diajukan {{ $latestApp->applied_at ? $latestApp->applied_at->translatedFormat('d M Y') : '-' }}
                    </span>
                </div>
            @else
                <div class="text-left lg:text-right">
                    <span class="text-[11px] text-slate-400 block font-medium">Status Pengajuan Mitra</span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 mt-1">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                        <span>Belum Mengajukan Mitra</span>
                    </span>
                </div>
            @endif
        </div>
    </div>

    <!-- 3. TWO COLUMNS LAYOUT -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- KIRI: DAFTAR ANGGOTA & PENGAJUAN (8 cols) -->
        <div class="lg:col-span-8 min-w-0 space-y-6">

            <!-- Card 1: Anggota Kelompok -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-slate-900 text-base tracking-normal">Anggota kelompok</h3>
                        <p class="text-xs text-slate-500 mt-0.5 tabular-nums">
                            {{ $activeMembersCount }} dari {{ $group->max_members }} anggota terdaftar resmi
                            &bull; 1 Prodi ({{ $group->leader?->prodi ?? '-' }}) &amp; Angkatan ({{ $group->leader?->angkatan ?? '-' }})
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if($group->max_members === 1)
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                                Jalur Individu (Solo)
                            </span>
                        @elseif($isFull)
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 tabular-nums">
                                Kuota penuh ({{ $activeMembersCount }}/{{ $group->max_members }})
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 tabular-nums">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span>Tersedia {{ $group->max_members - $activeMembersCount }} slot</span>
                            </span>
                        @endif

                        @if($isLeader && $group->max_members > 1 && ($group->is_open || (!$isFull && !$group->hasBlockingApplication())))
                            <form action="{{ route('groups.toggle-open', $group) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1 rounded-full text-xs font-semibold ring-1 ring-inset transition-colors {{ $group->is_open ? 'ring-amber-600/25 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'ring-emerald-600/25 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}">
                                    {{ $group->is_open ? 'Tutup Pendaftaran' : 'Buka Pendaftaran' }}
                                </button>
                            </form>
                        @elseif($canJoin)
                            <form action="{{ route('groups.join', $group) }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition-colors">
                                    + Gabung Kelompok Ini
                                </button>
                            </form>
                        @endif
                        @if($isLeader && !$group->hasBlockingApplication())
                            <form action="{{ route('groups.dissolve', $group) }}" method="POST"
                                  data-confirm="Yakin ingin membubarkan kelompok {{ $group->name }}? Seluruh anggota akan dilepas."
                                  class="inline">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-1 rounded-full text-xs font-semibold ring-1 ring-inset ring-rose-600/25 bg-rose-50 text-rose-700 hover:bg-rose-100 transition-colors">
                                    Bubarkan Kelompok
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <!-- Form Tambah Anggota (terkunci saat pengajuan aktif: Menunggu/Diterima/Selesai) -->
                @if($group->hasBlockingApplication())
                    <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-200/80 text-xs text-slate-600 flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <span>Susunan anggota terkunci selama pengajuan magang sedang diproses/aktif demi konsistensi surat resmi dan kuota instansi.</span>
                    </div>
                @elseif($isLeader && !$isFull)
                    <div id="inviteMemberSection" class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/80 space-y-2.5">
                        <span class="text-xs font-semibold text-slate-800 block">Tambah / Undang Anggota Baru (1 Prodi &amp; Angkatan)</span>
                        @if($availableStudents->isNotEmpty())
                            <form action="{{ route('groups.members.add', $group) }}" method="POST" class="flex flex-col sm:flex-row items-center gap-2">
                                @csrf
                                <select name="user_id" required class="flex-1 w-full text-xs bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                                    <option value="">-- Pilih Mahasiswa Seangkatan &amp; Seprodi --</option>
                                    @foreach($availableStudents as $student)
                                        <option value="{{ $student->id }}">
                                            {{ $student->name }} ({{ $student->nim ?? 'NIM -' }} &bull; {{ $student->prodi ?? '-' }} &bull; Angkatan {{ $student->angkatan ?? '-' }})
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="w-full sm:w-auto px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs rounded-xl shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-colors shrink-0">
                                    + Undang Anggota
                                </button>
                            </form>
                        @else
                            <p class="text-xs text-slate-500">
                                Tidak ada mahasiswa lain yang tersedia dari Prodi {{ $group->leader?->prodi ?? '-' }} Angkatan {{ $group->leader?->angkatan ?? '-' }}.
                            </p>
                        @endif
                    </div>
                @endif

                <!-- List Anggota Kelompok -->
                <div class="divide-y divide-slate-100">
                    @foreach($group->activeMembers as $gm)
                        @php
                            $u = $gm->user;
                            $in = $u ? strtoupper(substr($u->name, 0, 1)) : 'M';
                            $parts = $u ? explode(' ', $u->name) : [];
                            if (count($parts) > 1) {
                                $in .= strtoupper(substr($parts[1], 0, 1));
                            }
                            $isLeaderRow = $gm->user_id === $group->leader_id;
                        @endphp
                        <div class="py-3.5 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3 min-w-0">
                                @if($u?->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($u->avatar))
                                    <a href="{{ asset('storage/' . $u->avatar) }}" target="_blank" rel="noopener noreferrer"
                                       data-lightbox-src="{{ asset('storage/' . $u->avatar) }}"
                                       data-lightbox-title="Foto Profil — {{ $u->name }}"
                                       title="Klik untuk memperbesar foto profil"
                                       class="shrink-0 group block rounded-full focus:outline-none focus:ring-2 focus:ring-indigo-500/40">
                                        <img src="{{ asset('storage/' . $u->avatar) }}" alt="{{ $u->name }}"
                                             class="w-9 h-9 rounded-full object-cover ring-1 ring-slate-200 group-hover:ring-indigo-400 transition-all">
                                    </a>
                                @else
                                    <div class="w-9 h-9 rounded-full {{ $isLeaderRow ? 'bg-indigo-50 text-indigo-700 ring-indigo-600/20' : 'bg-slate-100 text-slate-700 ring-slate-200' }} ring-1 ring-inset font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ $in }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h4 class="font-semibold text-xs sm:text-sm text-slate-900 break-words">{{ $u?->name ?? 'Mahasiswa' }}</h4>
                                        @if($isLeaderRow)
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 whitespace-nowrap shrink-0">
                                                Ketua
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 whitespace-nowrap shrink-0">
                                                Anggota
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-0.5 tabular-nums">
                                        @if($canViewPrivate)
                                            NIM: <span class="font-mono font-semibold text-slate-700">{{ $u?->nim ?? '-' }}</span> &bull;
                                        @endif
                                        {{ $u?->prodi ?? '-' }} &bull; Angkatan {{ $u?->angkatan ?? '-' }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2 shrink-0">
                                <span class="hidden sm:inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    <span>Aktif</span>
                                </span>

                                @if(!$isLeaderRow && !$group->hasBlockingApplication() && $isLeader && $u)
                                    <form action="{{ route('groups.transfer-leader', [$group, $u]) }}" method="POST"
                                          data-confirm="Alihkan jabatan Ketua Kelompok kepada {{ $u->name }}?"
                                          class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-indigo-200 bg-indigo-50/70 text-xs text-indigo-700 hover:bg-indigo-100 font-semibold transition-colors whitespace-nowrap">
                                            Jadikan Ketua
                                        </button>
                                    </form>
                                @endif

                                @if(!$isLeaderRow && !$group->hasBlockingApplication() && ($isLeader || ($currentUser && $currentUser->id === $gm->user_id)) && $u)
                                    <form action="{{ route('groups.members.remove', [$group, $u]) }}" method="POST"
                                          data-confirm="{{ $currentUser && $currentUser->id === $gm->user_id ? 'Keluar dari kelompok ' . $group->name . '?' : 'Keluarkan ' . $u->name . ' dari kelompok?' }}"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 bg-white text-xs text-rose-600 hover:bg-rose-50 font-semibold transition-colors whitespace-nowrap">
                                            {{ $currentUser && $currentUser->id === $gm->user_id ? 'Keluar' : 'Keluarkan' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <p class="text-[11px] text-slate-400 pt-2 border-t border-slate-100">
                    Setiap anggota kelompok memiliki hak akses ke forum diskusi internal dan dokumen pengajuan.
                </p>
            </div>

            <!-- Card 2: Pengajuan Instansi Mitra & Timeline -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <h3 class="font-semibold text-slate-900 text-base tracking-normal">Pengajuan instansi mitra</h3>
                    @if($isLeader && (!$latestApp || in_array($latestApp->status, ['ditolak', 'dibatalkan'])))
                        <a href="{{ route('companies.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-700 whitespace-nowrap shrink-0">
                            <span>Ajukan ke Mitra Baru</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                        </a>
                    @endif
                </div>

                @if($latestApp)
                    <div class="p-4 rounded-xl border border-slate-200/80 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="font-semibold text-sm text-slate-900 break-words">{{ $latestApp->company?->name ?? 'Instansi Mitra' }}</h4>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold uppercase ring-1 ring-inset whitespace-nowrap shrink-0 {{ ($latestApp->apply_type ?? 'kelompok') === 'individu' ? 'bg-sky-50 text-sky-700 ring-sky-600/20' : 'bg-indigo-50 text-indigo-700 ring-indigo-600/20' }}">
                                    {{ $latestApp->apply_type ?? 'kelompok' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                {{ $latestApp->company?->city ?? '-' }} &bull; {{ ucfirst($latestApp->company?->type ?? 'swasta') }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if($latestApp->company)
                                <a href="{{ route('companies.show', $latestApp->company) }}" class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 shadow-2xs transition-colors">
                                    Lihat Radar Mitra
                                </a>
                            @endif
                            @if($currentUser && $currentUser->isKoordinator() && $latestApp->status === 'menunggu')
                                <button type="button"
                                        data-app-id="{{ $latestApp->id }}"
                                        data-company-name="{{ $latestApp->company?->name ?? 'Instansi' }}"
                                        onclick="openUpdateStatusModal(this.dataset.appId, this.dataset.companyName)"
                                        class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-2xs transition-colors">
                                    Update Status (Koordinator)
                                </button>
                            @endif
                        </div>
                    </div>

                    @if($canViewPrivate && $latestApp->statusLogs->isNotEmpty())
                        <div class="pt-3 border-t border-slate-100 space-y-3">
                            <span class="text-xs font-bold text-slate-700 block">Riwayat Audit Perubahan Status</span>
                            <ol class="relative border-l border-slate-200 ml-2.5 space-y-4">
                                @foreach($latestApp->statusLogs as $log)
                                    <li class="pl-5 relative">
                                        <span class="absolute -left-1.5 top-1.5 w-3 h-3 rounded-full bg-indigo-600 ring-4 ring-white"></span>
                                        <div class="p-3 rounded-xl bg-slate-50/70 border border-slate-200/70 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-xs">
                                            <div>
                                                <span class="font-bold text-slate-900 uppercase tracking-wide">{{ $log->status_after }}</span>
                                                <span class="text-slate-300 mx-1">&bull;</span>
                                                <span class="text-slate-600">Oleh: <strong class="font-semibold text-slate-800">{{ $log->changedBy?->name ?? 'Sistem Koordinator' }}</strong></span>
                                                @if($log->reason)
                                                    <p class="text-slate-500 mt-1 italic">"{{ $log->reason }}"</p>
                                                @endif
                                            </div>
                                            <span class="text-[11px] text-slate-400 shrink-0 tabular-nums">
                                                {{ $log->changed_at ? $log->changed_at->translatedFormat('d M Y, H:i') : $log->created_at?->translatedFormat('d M Y, H:i') }}
                                            </span>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endif
                @else
                    <div class="p-8 rounded-xl bg-slate-50/70 border border-slate-200/80 text-center space-y-3">
                        <p class="text-xs font-medium text-slate-600">
                            Kelompok ini belum memilih instansi mitra untuk pengajuan magang.
                        </p>
                        @if($isLeader)
                            <a href="{{ route('companies.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs rounded-xl shadow-xs transition-colors">
                                Cari di Radar Kuota &amp; Ajukan Magang
                            </a>
                        @endif
                    </div>
                @endif
            </div>

        </div>

        <!-- KANAN: DOKUMEN & KETENTUAN (4 cols) -->
        <div class="lg:col-span-4 min-w-0 space-y-6">

            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <h3 class="font-semibold text-slate-900 text-base tracking-normal">Dokumen pengajuan</h3>
                    @if($isMember)
                        <a href="{{ route('documents.upload') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1">
                            <span>Kelola Berkas</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    @endif
                </div>

                @if($canViewPrivate)
                @php
                    $doc = $group->leader?->initialDocument
                        ?? \App\Models\InitialStudentDocument::where('user_id', $group->leader_id)->latest()->first();
                    $hasProposal = !empty($doc?->proposal_file);
                    $hasKrs = !empty($doc?->krs_file);
                    $hasUkt = !empty($doc?->ukt_proof_file);
                    $hasCv = !empty($doc?->cv_file);
                    $hasTuLetter = !empty($doc?->tu_letter_path) && !empty($doc?->tu_letter_issued_at);
                    $hasIntro = $doc?->status === \App\Models\InitialStudentDocument::STATUS_APPROVED_CDC && !empty($doc?->introduction_letter_path);
                    $hasLoa = !empty($latestApp?->loa_file);
                    $appReports = ($latestApp?->reports ?? collect())
                        ->filter(fn($r) => !empty($r->report_file))
                        ->values();
                    $appReportsByUser = $appReports->keyBy('user_id');
                    $hasReport = $appReports->isNotEmpty();

                    $canAccessInitialDocs = $isMember || ($currentUser && in_array($currentUser->role, ['koordinator', 'tu', 'cdc', 'kaprodi'], true));
                    $canAccessLoa = $canAccessInitialDocs || ($latestApp && $currentUser && ((int) $latestApp->dpl_id === (int) $currentUser->id || (int) $latestApp->mentor_id === (int) $currentUser->id));
                    $canAccessReport = $isMember || ($currentUser && in_array($currentUser->role, ['koordinator', 'tu', 'kaprodi'], true)) || ($latestApp && $currentUser && ((int) $latestApp->dpl_id === (int) $currentUser->id || (int) $latestApp->mentor_id === (int) $currentUser->id));

                    $fileExtBadge = static function (?string $path, string $fallback = 'PDF'): string {
                        if (!$path) {
                            return $fallback;
                        }
                        $ext = strtoupper((string) pathinfo($path, PATHINFO_EXTENSION));
                        return $ext !== '' ? $ext : $fallback;
                    };
                @endphp

                <div class="space-y-2.5">
                    {{-- 1. Proposal Magang --}}
                    <div class="p-3 rounded-xl bg-slate-50/70 border border-slate-200/70 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 font-sans font-semibold text-[11px] shrink-0">{{ $fileExtBadge($doc?->proposal_file, 'PDF') }}</span>
                            <div class="min-w-0">
                                <h5 class="font-semibold text-slate-900 truncate">Proposal Magang</h5>
                                <p class="text-[11px] text-slate-500 truncate">{{ $hasProposal ? 'Berkas sudah diunggah' : 'Wajib diunggah' }}</p>
                            </div>
                        </div>
                        @if($hasProposal && $doc && $canAccessInitialDocs)
                            <a href="{{ route('documents.file.download', [$doc, 'proposal_file']) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 ring-1 ring-inset ring-indigo-600/20 text-[11px] font-semibold transition-colors whitespace-nowrap shrink-0">
                                <span>Lihat</span>
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                            </a>
                        @else
                            <span class="text-[11px] font-semibold whitespace-nowrap shrink-0 {{ $hasProposal ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ $hasProposal ? 'Siap' : 'Belum ada' }}
                            </span>
                        @endif
                    </div>

                    {{-- 2. Curriculum Vitae (CV) --}}
                    <div class="p-3 rounded-xl bg-slate-50/70 border border-slate-200/70 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200 font-sans font-semibold text-[11px] shrink-0">{{ $fileExtBadge($doc?->cv_file, 'PDF') }}</span>
                            <div class="min-w-0">
                                <h5 class="font-semibold text-slate-900 truncate">Curriculum Vitae (CV)</h5>
                                <p class="text-[11px] text-slate-500 truncate">{{ $hasCv ? 'Berkas sudah diunggah' : 'Belum diunggah' }}</p>
                            </div>
                        </div>
                        @if($hasCv && $doc && $canAccessInitialDocs)
                            <a href="{{ route('documents.file.download', [$doc, 'cv_file']) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 ring-1 ring-inset ring-indigo-600/20 text-[11px] font-semibold transition-colors whitespace-nowrap shrink-0">
                                <span>Lihat</span>
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                            </a>
                        @else
                            <span class="text-[11px] font-semibold whitespace-nowrap shrink-0 {{ $hasCv ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ $hasCv ? 'Siap' : 'Belum ada' }}
                            </span>
                        @endif
                    </div>

                    {{-- 3. KRS Semester Berjalan --}}
                    <div class="p-3 rounded-xl bg-slate-50/70 border border-slate-200/70 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20 font-sans font-semibold text-[11px] shrink-0">{{ $fileExtBadge($doc?->krs_file, 'PDF') }}</span>
                            <div class="min-w-0">
                                <h5 class="font-semibold text-slate-900 truncate">KRS Semester Berjalan</h5>
                                <p class="text-[11px] text-slate-500 truncate">{{ $hasKrs ? 'Berkas sudah diunggah' : 'Belum diunggah' }}</p>
                            </div>
                        </div>
                        @if($hasKrs && $doc && $canAccessInitialDocs)
                            <a href="{{ route('documents.file.download', [$doc, 'krs_file']) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 ring-1 ring-inset ring-indigo-600/20 text-[11px] font-semibold transition-colors whitespace-nowrap shrink-0">
                                <span>Lihat</span>
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                            </a>
                        @else
                            <span class="text-[11px] font-semibold whitespace-nowrap shrink-0 {{ $hasKrs ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ $hasKrs ? 'Siap' : 'Belum ada' }}
                            </span>
                        @endif
                    </div>

                    {{-- 4. Bukti Pembayaran UKT --}}
                    <div class="p-3 rounded-xl bg-slate-50/70 border border-slate-200/70 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 font-sans font-semibold text-[11px] shrink-0">{{ $fileExtBadge($doc?->ukt_proof_file, 'PDF') }}</span>
                            <div class="min-w-0">
                                <h5 class="font-semibold text-slate-900 truncate">Bukti Pembayaran UKT</h5>
                                <p class="text-[11px] text-slate-500 truncate">{{ $hasUkt ? 'Berkas sudah diunggah' : 'Belum diunggah' }}</p>
                            </div>
                        </div>
                        @if($hasUkt && $doc && $canAccessInitialDocs)
                            <a href="{{ route('documents.file.download', [$doc, 'ukt_proof_file']) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 ring-1 ring-inset ring-indigo-600/20 text-[11px] font-semibold transition-colors whitespace-nowrap shrink-0">
                                <span>Lihat</span>
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                            </a>
                        @else
                            <span class="text-[11px] font-semibold whitespace-nowrap shrink-0 {{ $hasUkt ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ $hasUkt ? 'Siap' : 'Belum ada' }}
                            </span>
                        @endif
                    </div>

                    {{-- 5. Surat Pengantar TU ke CDC --}}
                    <div class="p-3 rounded-xl bg-slate-50/70 border border-slate-200/70 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 font-sans font-semibold text-[11px] shrink-0">PDF</span>
                            <div class="min-w-0">
                                <h5 class="font-semibold text-slate-900 truncate">Surat Pengantar TU ke CDC</h5>
                                <p class="text-[11px] text-slate-500 truncate">{{ $hasTuLetter ? 'Sudah dibuat Admin Tata Usaha (TU)' : 'Menunggu Admin Tata Usaha (TU)' }}</p>
                            </div>
                        </div>
                        @if($hasTuLetter && $doc && $canAccessInitialDocs)
                            <a href="{{ route('tu.documents.download-cdc-letter', $doc) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 ring-1 ring-inset ring-indigo-600/20 text-[11px] font-semibold transition-colors whitespace-nowrap shrink-0">
                                <span>Lihat</span>
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                            </a>
                        @else
                            <span class="text-[11px] font-medium text-slate-400 whitespace-nowrap shrink-0">Belum tersedia</span>
                        @endif
                    </div>

                    {{-- 6. Surat Permohonan Magang (CDC) --}}
                    <div class="p-3 rounded-xl bg-slate-50/70 border border-slate-200/70 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 font-sans font-semibold text-[11px] shrink-0">PDF</span>
                            <div class="min-w-0">
                                <h5 class="font-semibold text-slate-900 truncate">Surat Permohonan Magang (CDC)</h5>
                                <p class="text-[11px] text-slate-500 truncate">{{ $hasIntro ? 'Sudah diterbitkan CDC' : 'Menunggu persetujuan CDC' }}</p>
                            </div>
                        </div>
                        @if($hasIntro && $doc && $canAccessInitialDocs)
                            <a href="{{ route('documents.letter.download', $doc) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 ring-1 ring-inset ring-emerald-600/20 text-[11px] font-semibold transition-colors whitespace-nowrap shrink-0">
                                <span>Lihat</span>
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                            </a>
                        @else
                            <span class="text-[11px] font-medium text-slate-400 whitespace-nowrap shrink-0">Belum tersedia</span>
                        @endif
                    </div>

                    {{-- 7. LoA (Surat Diterima Instansi) --}}
                    @if($latestApp && ($hasLoa || in_array($latestApp->status, ['diterima', 'selesai'], true)))
                        <div class="p-3 rounded-xl bg-slate-50/70 border border-slate-200/70 flex items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 font-sans font-semibold text-[11px] shrink-0">{{ $fileExtBadge($latestApp->loa_file, 'PDF') }}</span>
                                <div class="min-w-0">
                                    <h5 class="font-semibold text-slate-900 truncate">LoA (Surat Diterima Mitra)</h5>
                                    <p class="text-[11px] text-slate-500 truncate">{{ $hasLoa ? 'Berkas LoA sudah diunggah' : 'Belum diunggah mahasiswa' }}</p>
                                </div>
                            </div>
                            @if($hasLoa && $canAccessLoa)
                                <a href="{{ route('applications.loa.download', $latestApp) }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 ring-1 ring-inset ring-emerald-600/20 text-[11px] font-semibold transition-colors whitespace-nowrap shrink-0">
                                    <span>Lihat</span>
                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                                </a>
                            @else
                                <span class="text-[11px] font-medium text-slate-400 whitespace-nowrap shrink-0">Belum tersedia</span>
                            @endif
                        </div>
                    @endif

                    {{-- 8. Laporan Akhir Magang (Individu Per Mahasiswa) --}}
                    @if($hasReport)
                        <div class="p-3 rounded-xl bg-slate-50/70 border border-slate-200/70 space-y-2 text-xs">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="px-1.5 py-0.5 rounded bg-violet-50 text-violet-700 ring-1 ring-inset ring-violet-600/20 font-sans font-semibold text-[11px] shrink-0">PDF</span>
                                    <div class="min-w-0">
                                        <h5 class="font-semibold text-slate-900 truncate">Laporan Akhir Individu</h5>
                                        <p class="text-[11px] text-slate-500 truncate">{{ $appReports->count() }} dari {{ $group->activeMembers->count() }} anggota telah mengunggah</p>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full bg-violet-50 text-violet-700 ring-1 ring-inset ring-violet-600/20 text-[11px] font-semibold font-sans tabular-nums shrink-0">
                                    {{ $appReports->count() }}/{{ $group->activeMembers->count() }}
                                </span>
                            </div>
                            <div class="space-y-1 pt-1 border-t border-slate-200/60">
                                @foreach($appReports as $memberReport)
                                    <div class="flex items-center justify-between gap-2 text-[11px]">
                                        <span class="text-slate-700 font-medium truncate min-w-0">
                                            {{ $memberReport->user?->name ?? 'Mahasiswa' }}
                                        </span>
                                        @if($canAccessReport)
                                            <a href="{{ route('reports.download', $memberReport) }}" target="_blank" rel="noopener noreferrer"
                                               class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-violet-50 text-violet-700 hover:bg-violet-100 ring-1 ring-inset ring-violet-600/20 font-semibold transition-colors whitespace-nowrap shrink-0">
                                                <span>Lihat</span>
                                                <svg class="w-2.5 h-2.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                                            </a>
                                        @else
                                            <span class="font-semibold text-emerald-700 whitespace-nowrap shrink-0">Tersimpan</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Berkas Individu Seluruh Anggota Kelompok (untuk Koordinator/TU/CDC/Kaprodi & Anggota Tim) --}}
                @if($canAccessInitialDocs && $group->activeMembers->isNotEmpty())
                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Berkas Per Anggota Kelompok</span>
                        <div class="space-y-1.5">
                            @foreach($group->activeMembers as $gm)
                                @php
                                    $mUser = $gm->user;
                                    $mDoc = $mUser?->initialDocument;
                                    $mReport = $mUser ? ($appReportsByUser->get($mUser->id)) : null;
                                @endphp
                                @if($mUser)
                                    <div class="px-3 py-2 rounded-xl bg-slate-50/70 border border-slate-200/70 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                        <span class="font-semibold text-slate-800 truncate min-w-0">{{ $mUser->name }}</span>
                                        <div class="flex flex-wrap items-center gap-1 shrink-0">
                                            @foreach(['cv_file' => 'CV', 'krs_file' => 'KRS', 'ukt_proof_file' => 'UKT'] as $mField => $mLabel)
                                                @if($mDoc && $mDoc->$mField)
                                                    <a href="{{ route('documents.file.download', [$mDoc, $mField]) }}" target="_blank" rel="noopener noreferrer"
                                                       class="px-2 py-0.5 rounded-md font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 ring-1 ring-inset ring-indigo-600/20 transition-colors">
                                                        {{ $mLabel }}
                                                    </a>
                                                @else
                                                    <span class="px-2 py-0.5 rounded-md text-slate-400 bg-slate-100">{{ $mLabel }}</span>
                                                @endif
                                            @endforeach
                                            @if($mReport && $canAccessReport)
                                                <a href="{{ route('reports.download', $mReport) }}" target="_blank" rel="noopener noreferrer"
                                                   class="px-2 py-0.5 rounded-md font-semibold text-violet-700 bg-violet-50 hover:bg-violet-100 ring-1 ring-inset ring-violet-600/20 transition-colors">
                                                    Laporan
                                                </a>
                                            @else
                                                <span class="px-2 py-0.5 rounded-md text-slate-400 bg-slate-100" title="Belum mengunggah laporan akhir">Laporan</span>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($isLeader && $latestApp && in_array($latestApp->status, ['menunggu', 'diterima']))
                    <div class="pt-3 border-t border-slate-100">
                        @if($latestApp->status === 'diterima' || $hasIntro)
                            <a href="{{ route('applications.loa.form', $latestApp) }}"
                               class="w-full h-10 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold flex items-center justify-center shadow-xs transition-colors whitespace-nowrap">
                                {{ $latestApp->status === 'diterima' ? 'Perbarui LoA & Data Mentor' : 'Unggah Hasil Instansi (LoA / Penolakan)' }}
                            </a>
                        @else
                            <div class="p-3 rounded-xl bg-amber-50/80 ring-1 ring-inset ring-amber-600/20 text-[11px] text-amber-800 leading-relaxed">
                                Unggah LoA / Bukti Penolakan instansi akan terbuka otomatis setelah <strong>Surat Permohonan Magang (CDC)</strong> terbit.
                            </div>
                        @endif
                    </div>
                @endif

                <p class="text-[11px] text-slate-400 pt-2 border-t border-slate-100">
                    Berkas dikunci otomatis selama proses verifikasi Koordinator Magang Program Studi, Admin Tata Usaha (TU), dan Career Development Center (CDC).
                </p>
                @else
                    <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/70 text-xs text-slate-600 leading-relaxed">
                        Berkas administrasi, NIM anggota, dan log verifikasi bersifat privat dan hanya dapat dilihat oleh anggota kelompok serta staf akademik terkait.
                    </div>
                @endif
            </div>

            <div class="bg-indigo-50/70 ring-1 ring-inset ring-indigo-600/15 rounded-2xl p-5 space-y-2">
                <div class="flex items-center gap-2 text-indigo-800 text-xs font-bold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>Ketentuan Verifikasi</span>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Pengajuan magang hanya disetujui jika seluruh anggota kelompok melengkapi biodata dan kuota mitra masih mencukupi.
                </p>
            </div>

        </div>

    </div>

    <!-- 4. FOOTER -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-4 border-t border-slate-200/80 text-xs text-slate-400">
        <div>Detail Kelompok &bull; SI-MAGANG</div>
        <div class="tabular-nums">{{ now()->translatedFormat('d M Y • H.i') }} WIB</div>
    </div>

</div>

<!-- MODAL UPDATE STATUS PENGAJUAN -->
<div id="updateStatusModal" class="fixed inset-0 z-50 hidden bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl p-6 max-w-lg w-full shadow-2xl border border-slate-200 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Perbarui Status Pengajuan Magang</h3>
                <p id="modalCompanyName" class="text-xs text-slate-500 mt-0.5">Instansi</p>
            </div>
            <button type="button" onclick="closeUpdateStatusModal()" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="updateStatusForm" method="POST" action="" class="space-y-4">
            @csrf
            @method('PATCH')

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Status Baru *</label>
                <div class="grid grid-cols-3 gap-2 text-xs">
                    <label class="cursor-pointer border border-slate-200 rounded-xl p-3 text-center has-checked:border-emerald-500 has-checked:bg-emerald-50 transition-colors">
                        <input type="radio" name="status" value="diterima" required class="sr-only">
                        <span class="block font-bold text-emerald-700">DITERIMA</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5">Disetujui</span>
                    </label>
                    <label class="cursor-pointer border border-slate-200 rounded-xl p-3 text-center has-checked:border-rose-500 has-checked:bg-rose-50 transition-colors">
                        <input type="radio" name="status" value="ditolak" class="sr-only">
                        <span class="block font-bold text-rose-700">DITOLAK</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5">Penuh/batal</span>
                    </label>
                    <label class="cursor-pointer border border-slate-200 rounded-xl p-3 text-center has-checked:border-slate-500 has-checked:bg-slate-100 transition-colors">
                        <input type="radio" name="status" value="dibatalkan" class="sr-only">
                        <span class="block font-bold text-slate-700">BATAL</span>
                        <span class="block text-[11px] text-slate-500 mt-0.5">Mandiri</span>
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alasan / Catatan Perubahan *</label>
                <textarea name="reason" rows="3" required placeholder="Catatan perubahan status pengajuan..."
                          class="w-full text-xs bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl p-3 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeUpdateStatusModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs rounded-xl shadow-xs transition-colors">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const appStatusBaseUrl = @json(url('/applications'));
    function openUpdateStatusModal(appId, companyName) {
        const form = document.getElementById('updateStatusForm');
        form.action = `${appStatusBaseUrl}/${encodeURIComponent(appId)}/status`;
        document.getElementById('modalCompanyName').textContent = 'Instansi: ' + companyName;
        document.getElementById('updateStatusModal').classList.remove('hidden');
    }

    function closeUpdateStatusModal() {
        document.getElementById('updateStatusModal').classList.add('hidden');
    }
</script>
@endpush
@endsection
