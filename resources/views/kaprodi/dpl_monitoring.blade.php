@extends('layouts.app')

@section('title', 'Monitoring DPL — Kaprodi')

@section('content')
<div class="min-h-screen" style="background-color: #F8FAF6;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        {{-- Header --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-1">
                <a href="{{ route('kaprodi.dashboard') }}" class="text-sm font-medium hover:underline" style="color: #0E3D32;">
                    ← Dashboard
                </a>
            </div>
            <h1 class="text-2xl font-bold" style="color: #0E3D32;">Monitoring DPL</h1>
            <p class="text-sm text-gray-500 mt-0.5">Progress bimbingan & penilaian semua Dosen Pembimbing Lapangan</p>
        </div>

        {{-- Summary strip --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            @php
                $totalDpl     = count($dpls);
                $totalBimb    = $dpls->sum('total_bimbingan');
                $totalScored  = $dpls->sum('sudah_dinilai');
                $totalPending = $dpls->sum('logbook_pending');
            @endphp
            @foreach([
                ['Total DPL',      $totalDpl,      'text-[#0E3D32]'],
                ['Total Bimbingan',$totalBimb,     'text-blue-700'],
                ['Sudah Dinilai',  $totalScored,   'text-emerald-700'],
                ['Logbook Pending',$totalPending,  'text-amber-700'],
            ] as [$label, $val, $cls])
            <div class="bg-white rounded-2xl p-4 shadow-sm text-center">
                <p class="text-2xl font-bold {{ $cls }}">{{ $val }}</p>
                <p class="text-xs text-gray-500 mt-0.5">{{ $label }}</p>
            </div>
            @endforeach
        </div>

        {{-- Cards grid --}}
        @if(empty($dpls) || count($dpls) === 0)
            <div class="bg-white rounded-3xl p-16 text-center text-gray-400 shadow-sm">
                <svg class="w-14 h-14 mx-auto mb-4 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                          d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <p class="text-base font-medium">Belum ada data DPL</p>
            </div>
        @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            @foreach($dpls as $d)
            @php
                $pct = $d['total_bimbingan'] > 0
                    ? round(($d['sudah_dinilai'] / $d['total_bimbingan']) * 100)
                    : 0;
                $statusLabel = $d['total_bimbingan'] > 0 ? 'Aktif' : 'Tidak Aktif';
                $statusClass = $d['total_bimbingan'] > 0
                    ? 'bg-emerald-100 text-emerald-800'
                    : 'bg-gray-100 text-gray-500';
            @endphp
            <div class="bg-white rounded-3xl p-6 shadow-sm flex flex-col gap-4">
                {{-- DPL Header --}}
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-2xl flex items-center justify-center text-white font-bold flex-shrink-0"
                             style="background-color: #0E3D32;">
                            {{ strtoupper(substr($d['user']->name, 0, 1)) }}
                        </div>
                        <div>
                            <p class="font-semibold text-gray-800">{{ $d['user']->name }}</p>
                            <p class="text-xs text-gray-400">{{ $d['user']->nip ?? 'NIP tidak tersedia' }}</p>
                        </div>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $statusClass }}">
                        {{ $statusLabel }}
                    </span>
                </div>

                {{-- Stats grid --}}
                <div class="grid grid-cols-3 gap-2 text-center">
                    <div class="bg-gray-50 rounded-2xl py-3">
                        <p class="text-lg font-bold" style="color: #0E3D32;">{{ $d['total_bimbingan'] }}</p>
                        <p class="text-xs text-gray-500">Bimbingan</p>
                    </div>
                    <div class="bg-blue-50 rounded-2xl py-3">
                        <p class="text-lg font-bold text-blue-700">{{ $d['sudah_dinilai'] }}</p>
                        <p class="text-xs text-gray-500">Dinilai</p>
                    </div>
                    <div class="rounded-2xl py-3" style="background-color: #EAF2EC;">
                        <p class="text-lg font-bold" style="color: #0E3D32;">
                            {{ $d['avg_nilai'] ? number_format($d['avg_nilai'], 1) : '—' }}
                        </p>
                        <p class="text-xs text-gray-500">Avg Nilai</p>
                    </div>
                </div>

                {{-- Progress bar penilaian --}}
                <div>
                    <div class="flex justify-between text-xs text-gray-500 mb-1.5">
                        <span>Progress Penilaian</span>
                        <span class="font-semibold" style="color: #0E3D32;">{{ $pct }}%</span>
                    </div>
                    <div class="h-2.5 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full rounded-full transition-all"
                             style="width: {{ $pct }}%; background-color: {{ $pct >= 80 ? '#059669' : ($pct >= 50 ? '#d97706' : '#ef4444') }};"></div>
                    </div>
                    <p class="text-xs text-gray-400 mt-1">
                        {{ $d['sudah_dinilai'] }}/{{ $d['total_bimbingan'] }} mahasiswa sudah dinilai
                    </p>
                </div>

                {{-- Logbook pending --}}
                @if($d['logbook_pending'] > 0)
                <div class="flex items-center gap-2 px-3 py-2 bg-amber-50 rounded-xl text-xs text-amber-700">
                    <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                    {{ $d['logbook_pending'] }} logbook mahasiswa belum dikonfirmasi
                </div>
                @endif
            </div>
            @endforeach
        </div>
        @endif

    </div>
</div>
@endsection
