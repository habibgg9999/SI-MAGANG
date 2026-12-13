@extends('layouts.app')

@section('title', 'Dashboard Kaprodi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                </svg>
                <span>Ketua Program Studi (Kaprodi)</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Dashboard Kaprodi</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Ringkasan eksekutif kinerja program magang, distribusi nilai mutu, dan pembimbingan akademik.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ route('kaprodi.academic_report') }}"
               class="inline-flex items-center gap-2 h-10 px-4 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                </svg>
                Laporan Akademik
            </a>
            <a href="{{ route('kaprodi.export_pdf') }}" target="_blank"
               class="inline-flex items-center gap-2 h-10 px-4 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-xs whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Ekspor PDF
            </a>
        </div>
    </div>

    {{-- 5 KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4">
        @php
            $stats = [
                [
                    'label' => 'Total Mahasiswa',
                    'value' => $totalMahasiswa,
                    'icon'  => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0z',
                    'bg'    => 'bg-indigo-50 text-indigo-600',
                    'text'  => 'text-indigo-600',
                ],
                [
                    'label' => 'Rasio Penempatan',
                    'value' => $placementRate . '%',
                    'icon'  => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                    'bg'    => 'bg-emerald-50 text-emerald-600',
                    'text'  => 'text-emerald-600',
                ],
                [
                    'label' => 'Rata-rata Nilai Akhir',
                    'value' => number_format($avgNilaiAkhir ?? 0, 2),
                    'icon'  => 'M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z',
                    'bg'    => 'bg-indigo-50 text-indigo-600',
                    'text'  => 'text-indigo-600',
                ],
                [
                    'label' => 'DPL Aktif',
                    'value' => $totalDplAktif,
                    'icon'  => 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z',
                    'bg'    => 'bg-slate-100 text-slate-700',
                    'text'  => 'text-slate-900',
                ],
                [
                    'label' => 'Instansi Mitra',
                    'value' => $totalInstansiMitra,
                    'icon'  => 'M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21',
                    'bg'    => 'bg-slate-100 text-slate-700',
                    'text'  => 'text-slate-900',
                ],
            ];
        @endphp
        @foreach($stats as $stat)
            <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex flex-col gap-3">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center {{ $stat['bg'] }} shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $stat['icon'] }}" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 leading-snug">{{ $stat['label'] }}</p>
                    <p class="text-2xl font-bold tracking-tight font-sans tabular-nums mt-1 {{ $stat['text'] }}">{{ $stat['value'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Alert Boxes --}}
    @if($alertNoDpl->isNotEmpty() || $alertNoEvaluation->isNotEmpty())
        <div class="grid md:grid-cols-2 gap-4">
            @if($alertNoDpl->isNotEmpty())
                <div class="min-w-0 bg-white rounded-2xl border border-amber-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </div>
                    <div class="space-y-1.5 min-w-0">
                        @php
                            $alertNoDplStudents = $alertNoDpl->sum(fn($a) => $a->group?->activeUsers?->count() ?? 0);
                        @endphp
                        <h3 class="font-semibold text-amber-900 text-sm tabular-nums">
                            {{ $alertNoDpl->count() }} Kelompok ({{ $alertNoDplStudents }} Mahasiswa) Belum Punya DPL
                        </h3>
                        <p class="text-xs text-amber-700">Status pengajuan diterima namun belum memiliki pembimbing akademik.</p>
                        <ul class="space-y-1 pt-1">
                            @foreach($alertNoDpl->take(5) as $app)
                                <li class="text-xs text-slate-700 flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                    <span>{{ $app->group?->leader?->name ?? 'Kelompok #' . $app->group_id }} — {{ $app->company?->name ?? '-' }}</span>
                                </li>
                            @endforeach
                            @if($alertNoDpl->count() > 5)
                                <li class="text-xs font-medium text-amber-700 tabular-nums">+{{ $alertNoDpl->count() - 5 }} lainnya</li>
                            @endif
                        </ul>
                    </div>
                </div>
            @endif

            @if($alertNoEvaluation->isNotEmpty())
                <div class="min-w-0 bg-white rounded-2xl border border-rose-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="space-y-1.5 min-w-0">
                        <h3 class="font-semibold text-rose-900 text-sm tabular-nums">
                            {{ $alertNoEvaluation->count() }} Kelompok Belum Memiliki Nilai (&gt;1 Bulan)
                        </h3>
                        <p class="text-xs text-rose-700">Sudah diterima lebih dari 1 bulan namun belum ada evaluasi nilai.</p>
                        <ul class="space-y-1 pt-1">
                            @foreach($alertNoEvaluation->take(5) as $app)
                                <li class="text-xs text-slate-700 flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                                    <span>{{ $app->group?->leader?->name ?? 'Kelompok #' . $app->group_id }} — {{ $app->company?->name ?? '-' }}</span>
                                </li>
                            @endforeach
                            @if($alertNoEvaluation->count() > 5)
                                <li class="text-xs font-medium text-rose-700 tabular-nums">+{{ $alertNoEvaluation->count() - 5 }} lainnya</li>
                            @endif
                        </ul>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Distribusi Huruf Mutu --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6">
        <div class="flex items-center justify-between mb-5">
            <div class="min-w-0">
                <h2 class="text-base font-semibold tracking-normal text-slate-900">Distribusi Huruf Mutu</h2>
                <p class="text-xs text-slate-600">Sebaran konversi nilai akhir seluruh mahasiswa magang</p>
            </div>
        </div>
        @php
            $gradeColors = [
                'A'  => ['bar' => 'bg-emerald-600', 'badge' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'],
                'AB' => ['bar' => 'bg-emerald-500', 'badge' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20'],
                'B'  => ['bar' => 'bg-indigo-600', 'badge' => 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20'],
                'BC' => ['bar' => 'bg-sky-500', 'badge' => 'bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20'],
                'C'  => ['bar' => 'bg-amber-500', 'badge' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20'],
                'D'  => ['bar' => 'bg-rose-500', 'badge' => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20'],
                'E'  => ['bar' => 'bg-rose-800', 'badge' => 'bg-rose-100 text-rose-900 ring-1 ring-inset ring-rose-600/30'],
            ];
        @endphp
        <div class="space-y-3">
            @foreach($gradeDistribution as $grade => $data)
                <div class="flex items-center gap-4">
                    <div class="w-12 shrink-0">
                        <span class="inline-flex w-10 justify-center items-center text-xs font-semibold font-sans px-2 py-1 rounded-full {{ $gradeColors[$grade]['badge'] }}">
                            {{ $grade }}
                        </span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="relative h-3 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500 {{ $gradeColors[$grade]['bar'] }}"
                                 style="width: {{ $data['percent'] }}%"></div>
                        </div>
                    </div>
                    <div class="w-28 text-right font-sans tabular-nums shrink-0">
                        <span class="text-sm font-semibold text-slate-900">{{ $data['count'] }}</span>
                        <span class="text-xs text-slate-500 ml-1">({{ $data['percent'] }}%)</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- DPL Monitoring Ringkas --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-base font-semibold tracking-normal text-slate-900">Monitoring DPL (Top 10)</h2>
                <p class="text-xs text-slate-600">Beban bimbingan dan progres penginputan nilai oleh Dosen Pembimbing Lapangan (DPL)</p>
            </div>
            <a href="{{ route('kaprodi.dpl_monitoring') }}"
               class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-700 whitespace-nowrap shrink-0">
                Lihat Semua
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                </svg>
            </a>
        </div>

        @if($dplList->isEmpty())
            <div class="py-10 text-center text-slate-500 text-sm">Belum ada data DPL</div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                    <thead class="bg-slate-50/80 border-b border-slate-200/80">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nama DPL</th>
                            <th class="px-5 py-3.5 text-center text-[11px] font-semibold uppercase tracking-wider text-slate-500">Bimbingan</th>
                            <th class="px-5 py-3.5 text-center text-[11px] font-semibold uppercase tracking-wider text-slate-500">Sudah Dinilai</th>
                            <th class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Rata-rata Nilai DPL</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($dplList as $d)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-xs font-bold shrink-0">
                                            {{ strtoupper(substr($d['user']->name, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-slate-900 break-words">{{ $d['user']->name }}</p>
                                            <p class="text-xs font-mono tabular-nums text-slate-500">{{ $d['user']->nip ?? '-' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5 text-center font-semibold font-sans tabular-nums text-slate-700">{{ $d['active_bimbingan'] }}</td>
                                <td class="px-5 py-3.5 text-center">
                                    @if($d['active_bimbingan'] > 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold font-sans tabular-nums bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 whitespace-nowrap shrink-0">
                                            {{ $d['scored'] }}/{{ $d['active_bimbingan'] }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right font-sans tabular-nums">
                                    @if($d['avg_dpl'] !== null)
                                        <span class="font-semibold text-indigo-600">{{ number_format($d['avg_dpl'], 2) }}</span>
                                    @else
                                        <span class="text-xs font-sans text-slate-400">Belum ada</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Quick Nav Modules --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @php
            $navs = [
                [
                    'href'  => route('kaprodi.academic_report'),
                    'label' => 'Laporan Akademik',
                    'desc'  => 'Nilai & rekap seluruh mahasiswa magang',
                    'icon'  => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
                ],
                [
                    'href'  => route('kaprodi.dpl_monitoring'),
                    'label' => 'Monitoring DPL',
                    'desc'  => 'Progres bimbingan & beban pembimbing',
                    'icon'  => 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z',
                ],
                [
                    'href'  => route('kaprodi.company_analysis'),
                    'label' => 'Analisis Instansi',
                    'desc'  => 'Kinerja & sebaran mitra industri',
                    'icon'  => 'M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21',
                ],
            ];
        @endphp
        @foreach($navs as $nav)
            <a href="{{ $nav['href'] }}"
               class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-start gap-4 group hover:border-indigo-300 transition">
                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $nav['icon'] }}" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <p class="font-semibold text-slate-900 group-hover:text-indigo-600 transition-colors">{{ $nav['label'] }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $nav['desc'] }}</p>
                </div>
            </a>
        @endforeach
    </div>
</div>
@endsection
