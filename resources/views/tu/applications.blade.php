@extends('layouts.app')

@section('title', 'Daftar Pengajuan Magang — Tata Usaha')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 space-y-1.5">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold uppercase tracking-wider">
                <a href="{{ route('tu.dashboard') }}" class="text-indigo-600 hover:text-indigo-700 transition-colors">Admin Tata Usaha (TU)</a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-500">Daftar Pengajuan Magang</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Monitoring Pengajuan Magang</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Pantau status pengajuan kelompok, instansi mitra tujuan, serta penugasan Dosen Pembimbing Lapangan (DPL) dan Pembimbing Lapangan (Mentor Industri).</p>
        </div>
        <a href="{{ route('tu.dashboard') }}"
           class="inline-flex items-center gap-1.5 h-10 px-4 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-xs self-start sm:self-auto whitespace-nowrap shrink-0">
            <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Dashboard
        </a>
    </div>

    {{-- Filter & Search --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4">
        <form method="GET" action="{{ route('tu.applications') }}" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
            <div class="flex-1 min-w-0">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Cari Kelompok / Instansi</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Nama kelompok, ketua, atau instansi tujuan..."
                           class="w-full h-10 pl-10 pr-4 text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>
            </div>

            <div class="sm:w-52">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Status Pengajuan</label>
                <select name="status"
                        class="w-full h-10 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                    <option value="">Semua Status</option>
                    @foreach($appStatuses as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="submit"
                        class="h-10 px-5 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs transition whitespace-nowrap shrink-0">
                    Terapkan Filter
                </button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('tu.applications') }}"
                       class="inline-flex items-center h-10 px-4 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200/70 rounded-xl transition whitespace-nowrap shrink-0">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Applications Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-base font-semibold tracking-normal text-slate-900">Daftar Pengajuan Magang</h3>
            <span class="px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 whitespace-nowrap shrink-0">
                Total: <span class="font-semibold font-sans tabular-nums">{{ $applications->total() }}</span> Pengajuan
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200/80 text-sm">
                <thead class="bg-slate-50/80 border-b border-slate-200/80">
                    <tr>
                        <th class="pl-4 pr-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Kelompok / Mahasiswa</th>
                        <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Instansi Mitra</th>
                        <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Tipe</th>
                        <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">DPL</th>
                        <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mentor Industri</th>
                        <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Status</th>
                        <th class="pl-3 pr-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tgl Pengajuan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($applications as $app)
                        @php
                            $leader = $app->group?->leader;
                            $membersCount = $app->group?->activeMembers?->count() ?? 1;
                            $appBadge = match($app->status) {
                                'menunggu'   => ['pill' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20', 'dot' => 'bg-amber-500', 'label' => 'Menunggu'],
                                'diterima'   => ['pill' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20', 'dot' => 'bg-emerald-500', 'label' => 'Diterima'],
                                'selesai'    => ['pill' => 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20', 'dot' => 'bg-indigo-500', 'label' => 'Selesai'],
                                'ditolak'    => ['pill' => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20', 'dot' => 'bg-rose-500', 'label' => 'Ditolak'],
                                'dibatalkan' => ['pill' => 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-300/60', 'dot' => 'bg-slate-400', 'label' => 'Dibatalkan'],
                                default      => ['pill' => 'bg-slate-100 text-slate-600', 'dot' => 'bg-slate-400', 'label' => ucfirst($app->status)],
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition align-middle">
                            <td class="pl-4 pr-3 py-3 min-w-0 max-w-[190px]">
                                <p class="font-semibold text-xs sm:text-sm text-slate-900 break-words">{{ $app->group?->name ?? 'Kelompok Mandiri' }}</p>
                                <p class="text-[11px] text-slate-500 break-words">
                                    Ketua: {{ $leader?->name ?? 'Tidak Ada' }}
                                    @if($membersCount > 1)
                                        <span class="mx-1 text-slate-300">|</span>
                                        <span class="text-emerald-700 font-semibold font-sans tabular-nums">{{ $membersCount }} anggota</span>
                                    @endif
                                </p>
                            </td>

                            <td class="px-3 py-3 min-w-0 max-w-[175px]">
                                <p class="font-semibold text-xs sm:text-sm text-slate-900 break-words leading-snug">{{ $app->company?->name ?? 'Instansi Mandiri' }}</p>
                                <p class="text-[11px] text-slate-500 break-words">{{ $app->company?->city ?? 'Indonesia' }}</p>
                            </td>

                            <td class="px-3 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold uppercase tracking-wider whitespace-nowrap shrink-0 {{ ($app->apply_type ?? 'individu') === 'kelompok' ? 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20' : 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-300/60' }}">
                                    {{ $app->apply_type ?? 'individu' }}
                                </span>
                            </td>

                            <td class="px-3 py-3 min-w-0 max-w-[140px]">
                                @if($app->dpl)
                                    <p class="font-medium text-slate-900 text-xs break-words leading-snug">{{ $app->dpl->name }}</p>
                                    <p class="text-[11px] font-mono tabular-nums text-slate-500 truncate">NIP: {{ $app->dpl->nip ?? '-' }}</p>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 whitespace-nowrap shrink-0">
                                        Belum Ditugaskan
                                    </span>
                                @endif
                            </td>

                            <td class="px-3 py-3 min-w-0 max-w-[140px]">
                                @if($app->mentor)
                                    <p class="font-medium text-slate-900 text-xs break-words leading-snug">{{ $app->mentor->name }}</p>
                                    <p class="text-[11px] text-slate-500 truncate">{{ $app->mentor->jabatan ?? 'Mentor Industri' }}</p>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600 whitespace-nowrap shrink-0">
                                        Menunggu LoA
                                    </span>
                                @endif
                            </td>

                            <td class="px-3 py-3">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold whitespace-nowrap shrink-0 {{ $appBadge['pill'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $appBadge['dot'] }}"></span>
                                    {{ $appBadge['label'] }}
                                </span>
                            </td>

                            <td class="pl-3 pr-4 py-3 text-right text-xs font-sans tabular-nums text-slate-500 whitespace-nowrap">
                                {{ $app->applied_at ? $app->applied_at->format('d M Y') : $app->created_at->format('d M Y') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-14 px-6 text-center text-slate-500">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-10 h-10 mx-auto rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                                        </svg>
                                    </div>
                                    <p class="font-semibold text-sm text-slate-800">Tidak ada pengajuan ditemukan</p>
                                    <p class="text-xs text-slate-500">Belum ada pengajuan magang yang sesuai dengan filter pencarian.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($applications->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40">
                {{ $applications->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
