@extends('layouts.app')

@section('title', 'Dashboard Kaprodi')

@section('content')
<div class="min-h-screen" style="background-color: #F8FAF6;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        {{-- ── Header ──────────────────────────────────────────────────────── --}}
        <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold" style="color: #0E3D32;">
                    Dashboard Kaprodi
                </h1>
                <p class="mt-1 text-sm text-gray-500">Laporan eksekutif program magang — SIMAGANG v3.0</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('kaprodi.academic_report') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white rounded-full transition"
                   style="background-color: #0E3D32;">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 17v-2m3 2v-4m3 4v-6M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"/>
                    </svg>
                    Laporan Akademik
                </a>
                <a href="{{ route('kaprodi.export_pdf') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold rounded-full border transition"
                   style="color: #0E3D32; border-color: #0E3D32;">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/>
                    </svg>
                    Export PDF
                </a>
            </div>
        </div>

        {{-- ── 6 Stat Cards ─────────────────────────────────────────────────── --}}
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-8">
            @php
                $stats = [
                    ['label' => 'Total Mahasiswa',   'value' => $totalMahasiswa,            'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', 'color' => '#0E3D32'],
                    ['label' => 'Placement Rate',    'value' => $placementRate . '%',       'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'color' => '#059669'],
                    ['label' => 'Avg IPK Magang',    'value' => number_format($avgIpk ?? 0, 2), 'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z', 'color' => '#d97706'],
                    ['label' => 'Avg Nilai Akhir',   'value' => number_format($avgNilaiAkhir ?? 0, 2), 'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', 'color' => '#7c3aed'],
                    ['label' => 'DPL Aktif',         'value' => $totalDplAktif,             'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', 'color' => '#2563eb'],
                    ['label' => 'Instansi Mitra',    'value' => $totalInstansiMitra,        'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4', 'color' => '#dc2626'],
                ];
            @endphp
            @foreach($stats as $stat)
            <div class="bg-white rounded-3xl p-5 shadow-sm border border-gray-50 flex flex-col gap-3">
                <div class="w-10 h-10 rounded-2xl flex items-center justify-center"
                     style="background-color: #EAF2EC;">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         style="color: {{ $stat['color'] }}">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="{{ $stat['icon'] }}"/>
                    </svg>
                </div>
                <div>
                    <p class="text-xs text-gray-500 font-medium">{{ $stat['label'] }}</p>
                    <p class="text-2xl font-bold mt-0.5" style="color: {{ $stat['color'] }}">
                        {{ $stat['value'] }}
                    </p>
                </div>
            </div>
            @endforeach
        </div>

        {{-- ── Alert Boxes ───────────────────────────────────────────────────── --}}
        @if($alertNoDpl->isNotEmpty() || $alertNoEvaluation->isNotEmpty())
        <div class="grid md:grid-cols-2 gap-4 mb-8">

            @if($alertNoDpl->isNotEmpty())
            <div class="bg-white rounded-3xl p-5 shadow-sm border-l-4" style="border-left-color: #f59e0b;">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center bg-amber-50 flex-shrink-0">
                        <svg class="w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-semibold text-amber-800 text-sm">
                            {{ $alertNoDpl->count() }} Mahasiswa Belum Punya DPL
                        </h3>
                        <p class="text-xs text-amber-600 mt-0.5 mb-2">Status diterima namun belum ditugaskan DPL</p>
                        <ul class="space-y-1">
                            @foreach($alertNoDpl->take(5) as $app)
                            <li class="text-xs text-gray-700 flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400 flex-shrink-0"></span>
                                {{ $app->group?->leader?->name ?? 'Kelompok #' . $app->group_id }}
                                — {{ $app->company?->name ?? '—' }}
                            </li>
                            @endforeach
                            @if($alertNoDpl->count() > 5)
                            <li class="text-xs text-amber-500">+{{ $alertNoDpl->count() - 5 }} lainnya</li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>
            @endif

            @if($alertNoEvaluation->isNotEmpty())
            <div class="bg-white rounded-3xl p-5 shadow-sm border-l-4" style="border-left-color: #ef4444;">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center bg-red-50 flex-shrink-0">
                        <svg class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-semibold text-red-800 text-sm">
                            {{ $alertNoEvaluation->count() }} Nilai Belum Diinput (>1 Bulan)
                        </h3>
                        <p class="text-xs text-red-600 mt-0.5 mb-2">Sudah diterima >1 bulan namun belum ada evaluasi</p>
                        <ul class="space-y-1">
                            @foreach($alertNoEvaluation->take(5) as $app)
                            <li class="text-xs text-gray-700 flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-400 flex-shrink-0"></span>
                                {{ $app->group?->leader?->name ?? 'Kelompok #' . $app->group_id }}
                                — {{ $app->company?->name ?? '—' }}
                            </li>
                            @endforeach
                            @if($alertNoEvaluation->count() > 5)
                            <li class="text-xs text-red-500">+{{ $alertNoEvaluation->count() - 5 }} lainnya</li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>
            @endif

        </div>
        @endif

        {{-- ── Distribusi Huruf Mutu ─────────────────────────────────────────── --}}
        <div class="bg-white rounded-3xl p-6 shadow-sm mb-8">
            <h2 class="text-lg font-bold mb-5" style="color: #0E3D32;">Distribusi Huruf Mutu</h2>
            @php
                $gradeColors = [
                    'A'  => ['bar' => '#059669', 'badge' => 'bg-emerald-100 text-emerald-800'],
                    'AB' => ['bar' => '#10b981', 'badge' => 'bg-emerald-50 text-emerald-700'],
                    'B'  => ['bar' => '#2563eb', 'badge' => 'bg-blue-100 text-blue-800'],
                    'BC' => ['bar' => '#60a5fa', 'badge' => 'bg-blue-50 text-blue-700'],
                    'C'  => ['bar' => '#d97706', 'badge' => 'bg-amber-100 text-amber-800'],
                    'D'  => ['bar' => '#ef4444', 'badge' => 'bg-red-100 text-red-800'],
                    'E'  => ['bar' => '#7f1d1d', 'badge' => 'bg-red-200 text-red-900'],
                ];
            @endphp
            <div class="space-y-3">
                @foreach($gradeDistribution as $grade => $data)
                <div class="flex items-center gap-4">
                    <div class="w-10 text-center">
                        <span class="text-sm font-bold px-2 py-0.5 rounded-full {{ $gradeColors[$grade]['badge'] }}">
                            {{ $grade }}
                        </span>
                    </div>
                    <div class="flex-1">
                        <div class="relative h-6 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500"
                                 style="width: {{ $data['percent'] }}%; background-color: {{ $gradeColors[$grade]['bar'] }};"></div>
                        </div>
                    </div>
                    <div class="w-20 text-right">
                        <span class="text-sm font-semibold text-gray-700">{{ $data['count'] }}</span>
                        <span class="text-xs text-gray-400 ml-1">({{ $data['percent'] }}%)</span>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- ── DPL Monitoring Ringkas ───────────────────────────────────────── --}}
        <div class="bg-white rounded-3xl p-6 shadow-sm mb-8">
            <div class="flex items-center justify-between mb-5">
                <h2 class="text-lg font-bold" style="color: #0E3D32;">DPL Monitoring (Top 10)</h2>
                <a href="{{ route('kaprodi.dpl_monitoring') }}"
                   class="text-xs font-semibold px-3 py-1.5 rounded-full"
                   style="background-color: #EAF2EC; color: #0E3D32;">
                    Lihat Semua →
                </a>
            </div>
            @if($dplList->isEmpty())
                <div class="py-8 text-center text-gray-400">
                    <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <p class="text-sm">Belum ada data DPL</p>
                </div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left" style="color: #0E3D32;">
                            <th class="pb-3 font-semibold">Nama DPL</th>
                            <th class="pb-3 font-semibold text-center">Bimbingan</th>
                            <th class="pb-3 font-semibold text-center">Sudah Dinilai</th>
                            <th class="pb-3 font-semibold text-center">Avg Nilai DPL</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($dplList as $d)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold text-white flex-shrink-0"
                                         style="background-color: #0E3D32;">
                                        {{ strtoupper(substr($d['user']->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-800">{{ $d['user']->name }}</p>
                                        <p class="text-xs text-gray-400">{{ $d['user']->nip ?? '—' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 text-center font-semibold text-gray-700">
                                {{ $d['active_bimbingan'] }}
                            </td>
                            <td class="py-3 text-center">
                                @if($d['active_bimbingan'] > 0)
                                    <span class="text-xs px-2 py-1 rounded-full bg-blue-50 text-blue-700 font-semibold">
                                        {{ $d['scored'] }}/{{ $d['active_bimbingan'] }}
                                    </span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="py-3 text-center">
                                @if($d['avg_dpl'])
                                    <span class="font-bold" style="color: #0E3D32;">
                                        {{ number_format($d['avg_dpl'], 2) }}
                                    </span>
                                @else
                                    <span class="text-gray-400 text-xs">Belum ada</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>

        {{-- ── Quick Nav ─────────────────────────────────────────────────────── --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @php
                $navs = [
                    ['href' => route('kaprodi.academic_report'), 'label' => 'Laporan Akademik', 'desc' => 'Nilai & rekap seluruh mahasiswa magang', 'icon' => 'M9 17v-2m3 2v-4m3 4v-6M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z'],
                    ['href' => route('kaprodi.dpl_monitoring'), 'label' => 'Monitoring DPL', 'desc' => 'Progress bimbingan & penilaian DPL', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                    ['href' => route('kaprodi.company_analysis'), 'label' => 'Analisis Instansi', 'desc' => 'Kinerja & distribusi instansi mitra', 'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4'],
                ];
            @endphp
            @foreach($navs as $nav)
            <a href="{{ $nav['href'] }}"
               class="bg-white rounded-3xl p-5 shadow-sm flex items-start gap-4 group hover:shadow-md transition-shadow">
                <div class="w-11 h-11 rounded-2xl flex items-center justify-center flex-shrink-0"
                     style="background-color: #EAF2EC;">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         style="color: #0E3D32;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="{{ $nav['icon'] }}"/>
                    </svg>
                </div>
                <div>
                    <p class="font-semibold text-gray-800 group-hover:text-[#0E3D32] transition-colors">
                        {{ $nav['label'] }}
                    </p>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $nav['desc'] }}</p>
                </div>
            </a>
            @endforeach
        </div>

    </div>
</div>
@endsection
