@extends('layouts.app')

@section('title', 'Monitoring DPL — Kaprodi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="min-w-0 space-y-1.5">
        <a href="{{ route('kaprodi.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Dashboard
        </a>
        <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">Ketua Program Studi (Kaprodi)</p>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Monitoring Dosen Pembimbing Lapangan (DPL)</h1>
        <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Progres bimbingan, rasio penilaian, dan catatan logbook tertunda seluruh Dosen Pembimbing Lapangan (DPL).</p>
    </div>

    {{-- Summary KPI Strip --}}
    @php
        $totalDpl     = count($dpls);
        $totalBimb    = $dpls->sum('total_bimbingan');
        $totalScored  = $dpls->sum('sudah_dinilai');
        $totalPending = $dpls->sum('logbook_pending');
    @endphp
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total DPL</p>
            <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-indigo-600">{{ $totalDpl }}</p>
        </div>
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Bimbingan</p>
            <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-sky-600">{{ $totalBimb }}</p>
        </div>
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Sudah Dinilai</p>
            <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-emerald-600">{{ $totalScored }}</p>
        </div>
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Logbook Menunggu</p>
            <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-amber-600">{{ $totalPending }}</p>
        </div>
    </div>

    {{-- DPL Cards Grid --}}
    @if(empty($dpls) || count($dpls) === 0)
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-16 text-center text-slate-500">
            <p class="text-base font-medium">Belum ada data DPL</p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($dpls as $d)
                @php
                    $pct = $d['total_bimbingan'] > 0
                        ? round(($d['sudah_dinilai'] / $d['total_bimbingan']) * 100)
                        : 0;
                    $isActive = $d['total_bimbingan'] > 0;
                    $barColor = $pct >= 80 ? 'bg-emerald-600' : ($pct >= 50 ? 'bg-amber-500' : 'bg-rose-500');
                @endphp
                <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 flex flex-col gap-4">
                    {{-- Header --}}
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold shrink-0">
                                {{ strtoupper(substr($d['user']->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900 break-words">{{ $d['user']->name }}</p>
                                <p class="text-xs font-mono tabular-nums text-slate-500">{{ $d['user']->nip ?? 'NIP tidak tersedia' }}</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-0.5 rounded-full whitespace-nowrap shrink-0 {{ $isActive ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-slate-100 text-slate-500' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $isActive ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                            {{ $isActive ? 'Aktif' : 'Tidak Aktif' }}
                        </span>
                    </div>

                    {{-- Stats --}}
                    <div class="grid grid-cols-3 gap-2.5 text-center">
                        <div class="min-w-0 bg-slate-50/70 rounded-xl border border-slate-200/70 py-3 px-1">
                            <p class="text-xl font-bold tracking-tight font-sans tabular-nums text-indigo-600">{{ $d['total_bimbingan'] }}</p>
                            <p class="text-[11px] font-medium text-slate-500">Bimbingan</p>
                        </div>
                        <div class="min-w-0 bg-sky-50/70 rounded-xl border border-sky-200/60 py-3 px-1">
                            <p class="text-xl font-bold tracking-tight font-sans tabular-nums text-sky-700">{{ $d['sudah_dinilai'] }}</p>
                            <p class="text-[11px] font-medium text-slate-500">Dinilai</p>
                        </div>
                        <div class="min-w-0 bg-slate-50/70 rounded-xl border border-slate-200/70 py-3 px-1">
                            <p class="text-xl font-bold tracking-tight font-sans tabular-nums text-slate-900">
                                {{ $d['avg_nilai'] !== null ? number_format($d['avg_nilai'], 1) : '-' }}
                            </p>
                            <p class="text-[11px] font-medium text-slate-500">Rata-rata</p>
                        </div>
                    </div>

                    {{-- Progress Bar --}}
                    <div>
                        <div class="flex justify-between text-xs text-slate-500 mb-1.5">
                            <span>Progres Penilaian</span>
                            <span class="font-semibold font-sans tabular-nums text-indigo-600">{{ $pct }}%</span>
                        </div>
                        <div class="h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all {{ $barColor }}" style="width: {{ $pct }}%"></div>
                        </div>
                        <p class="text-xs text-slate-500 mt-1.5">
                            <span class="font-sans tabular-nums font-semibold text-slate-700">{{ $d['sudah_dinilai'] }}/{{ $d['total_bimbingan'] }}</span> mahasiswa sudah dinilai
                        </p>
                    </div>

                    @if($d['logbook_pending'] > 0)
                        <div class="flex items-center gap-2 px-3 py-2 bg-amber-50 border border-amber-200/70 rounded-xl text-xs text-amber-800">
                            <svg class="w-4 h-4 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                            </svg>
                            <span><span class="font-sans tabular-nums font-semibold">{{ $d['logbook_pending'] }}</span> logbook mahasiswa belum dikonfirmasi</span>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
