@extends('layouts.app')
@section('title', 'Daftar Pengajuan Magang – Tata Usaha')

@section('content')
<div style="background:#F8FAF6; min-height:100vh;" class="px-4 py-8">
<div class="max-w-7xl mx-auto space-y-7">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('tu.dashboard') }}" class="hover:underline" style="color:#0E3D32;">Portal TU</a>
                <span>›</span>
                <span class="font-bold text-slate-700">Daftar Pengajuan Magang</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight" style="color:#0E3D32;">Pengajuan Magang Mahasiswa</h1>
            <p class="text-sm text-slate-500 mt-0.5">Monitoring permohonan magang, plotting pembimbing, dan status penempatan mitra</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('tu.dashboard') }}"
               class="px-4 py-2 rounded-full text-xs font-bold transition hover:bg-slate-200"
               style="background:#EAF2EC; color:#0E3D32;">
                ← Kembali ke Dashboard TU
            </a>
        </div>
    </div>

    {{-- Filter Card --}}
    <div class="rounded-3xl p-6 shadow-sm" style="background:white; border:1px solid #EAF2EC;">
        <form method="GET" action="{{ route('tu.applications') }}" class="flex flex-wrap gap-4 items-end">
            {{-- Search input --}}
            <div class="flex-1 min-w-[220px]">
                <label class="block text-xs font-bold text-slate-600 mb-1.5 uppercase tracking-wider">Cari Kelompok / Instansi</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Ketik nama ketua kelompok atau instansi..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-2xl text-sm border focus:ring-2 focus:outline-none"
                           style="border-color:#D0E0D4; background:#F8FAF6;">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
            </div>

            {{-- Status dropdown --}}
            <div class="w-full sm:w-56">
                <label class="block text-xs font-bold text-slate-600 mb-1.5 uppercase tracking-wider">Status Pengajuan</label>
                <select name="status"
                        class="w-full px-4 py-2.5 rounded-2xl text-sm border focus:ring-2 focus:outline-none"
                        style="border-color:#D0E0D4; background:#F8FAF6;">
                    <option value="">Semua Status</option>
                    @foreach($appStatuses as $key => $label)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Action buttons --}}
            <div class="flex gap-2">
                <button type="submit"
                        class="px-5 py-2.5 rounded-full text-xs font-bold text-white transition hover:opacity-90"
                        style="background:#0E3D32;">
                    Filter
                </button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('tu.applications') }}"
                       class="px-4 py-2.5 rounded-full text-xs font-bold text-slate-600 hover:bg-slate-100 border border-slate-200">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Pengajuan --}}
    <div class="rounded-3xl shadow-sm overflow-hidden" style="background:white; border:1px solid #EAF2EC;">
        <div class="px-6 py-4 flex items-center justify-between border-b" style="border-color:#EAF2EC;">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full" style="background:#0E3D32;"></span>
                <h3 class="text-sm font-bold text-slate-800">Daftar Pengajuan Magang</h3>
            </div>
            <span class="text-xs font-bold text-slate-500">
                Total: {{ $applications->total() }} Pengajuan
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="text-xs uppercase tracking-wider font-bold text-slate-500 border-b"
                        style="background:#F8FAF6; border-color:#EAF2EC;">
                        <th class="py-3.5 px-6">Kelompok / Mahasiswa</th>
                        <th class="py-3.5 px-4">Instansi Mitra</th>
                        <th class="py-3.5 px-4">Tipe</th>
                        <th class="py-3.5 px-4">DPL (Dosen)</th>
                        <th class="py-3.5 px-4">Mentor Mitra</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">Tgl Pengajuan</th>
                    </tr>
                </thead>
                <tbody class="divide-y" style="border-color:#EAF2EC;">
                    @forelse($applications as $app)
                        @php
                            $leader = $app->group?->leader;
                            $membersCount = $app->group?->activeMembers?->count() ?? 1;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            {{-- Info Kelompok --}}
                            <td class="py-4 px-6">
                                <div class="font-bold text-slate-900">{{ $app->group?->name ?? 'Kelompok Mandiri' }}</div>
                                <div class="text-xs text-slate-500">
                                    Ketua: {{ $leader?->name ?? 'Tidak Ada' }}
                                    @if($membersCount > 1)
                                        • <span class="text-emerald-700 font-semibold">{{ $membersCount }} anggota</span>
                                    @endif
                                </div>
                            </td>

                            {{-- Instansi --}}
                            <td class="py-4 px-4">
                                <div class="font-bold text-slate-900">{{ $app->company?->name ?? 'Instansi Mandiri' }}</div>
                                <div class="text-xs text-slate-500">{{ $app->company?->city ?? 'Indonesia' }}</div>
                            </td>

                            {{-- Tipe --}}
                            <td class="py-4 px-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider {{ ($app->apply_type ?? 'individu') === 'kelompok' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800' }}">
                                    {{ $app->apply_type ?? 'individu' }}
                                </span>
                            </td>

                            {{-- DPL --}}
                            <td class="py-4 px-4">
                                @if($app->dpl)
                                    <div class="font-medium text-slate-900">{{ $app->dpl->name }}</div>
                                    <div class="text-xs text-slate-400">NIP: {{ $app->dpl->nip ?? '-' }}</div>
                                @else
                                    <span class="text-xs font-semibold text-amber-600 bg-amber-50 px-2.5 py-1 rounded-xl">
                                        Belum Ditugaskan
                                    </span>
                                @endif
                            </td>

                            {{-- Mentor --}}
                            <td class="py-4 px-4">
                                @if($app->mentor)
                                    <div class="font-medium text-slate-900">{{ $app->mentor->name }}</div>
                                    <div class="text-xs text-slate-400">{{ $app->mentor->jabatan ?? 'Mentor' }}</div>
                                @else
                                    <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-xl">
                                        Menunggu LoA
                                    </span>
                                @endif
                            </td>

                            {{-- Status --}}
                            <td class="py-4 px-4">
                                @php
                                    $appBadge = match($app->status) {
                                        'menunggu' => ['bg' => 'bg-amber-100', 'text' => 'text-amber-800', 'label' => 'Menunggu'],
                                        'diterima' => ['bg' => 'bg-emerald-100', 'text' => 'text-emerald-800', 'label' => 'Diterima'],
                                        'selesai' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'label' => 'Selesai'],
                                        'ditolak' => ['bg' => 'bg-rose-100', 'text' => 'text-rose-800', 'label' => 'Ditolak'],
                                        'dibatalkan' => ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'label' => 'Dibatalkan'],
                                        default => ['bg' => 'bg-slate-100', 'text' => 'text-slate-600', 'label' => $app->status],
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold {{ $appBadge['bg'] }} {{ $appBadge['text'] }}">
                                    {{ $appBadge['label'] }}
                                </span>
                            </td>

                            {{-- Tanggal --}}
                            <td class="py-4 px-4 text-xs text-slate-500">
                                {{ $app->applied_at ? $app->applied_at->format('d M Y') : $app->created_at->format('d M Y') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="text-3xl">📂</div>
                                    <p class="font-bold text-slate-700">Tidak ada pengajuan ditemukan</p>
                                    <p class="text-xs text-slate-400">Belum ada pengajuan magang yang sesuai dengan filter pencarian.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($applications->hasPages())
            <div class="px-6 py-4 border-t" style="border-color:#EAF2EC;">
                {{ $applications->links() }}
            </div>
        @endif
    </div>

</div>
</div>
@endsection
