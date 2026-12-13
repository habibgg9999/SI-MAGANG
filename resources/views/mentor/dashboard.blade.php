@extends('layouts.app')

@section('title', 'Dashboard Mentor Industri')

@section('content')
@php
    $totalStudents = $students->count();
    $scoredCount   = $students->where('is_scored', true)->count();
    $unscoredCount = max(0, $totalStudents - $scoredCount);
    $mentorReports = $applications->filter(fn($a) => $a->report);
    $companyName   = $mentor->mentorCompany?->name ?? 'Mitra Industri';
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header (polos di atas kanvas, seragam dengan seluruh role lain) --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.667 48.667 0 00-7.5 0M12 12.75h.008v.008H12v-.008z" />
                </svg>
                <span>Pembimbing Lapangan (Mentor Industri)</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Portal Mentor Industri</h1>
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-sm text-slate-600">
                <span class="font-medium text-slate-800">{{ $mentor->name }}</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-xs font-medium">{{ $companyName }}</span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('mentor.logbooks') }}"
               class="inline-flex items-center gap-1.5 h-10 px-4 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 shadow-2xs transition whitespace-nowrap shrink-0">
                Semua Logbook
            </a>
            <a href="{{ route('mentor.evaluations') }}"
               class="inline-flex items-center gap-1.5 h-10 px-4 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs transition whitespace-nowrap shrink-0">
                Rekap Penilaian
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 leading-snug break-words">Mahasiswa Bimbingan</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $totalStudents }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0z" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 leading-snug break-words">Sudah Dinilai Mentor</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-emerald-600">{{ $scoredCount }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 leading-snug break-words">Menunggu Penilaian</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-amber-600">{{ $unscoredCount }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
    </div>

    {{-- Section Review Laporan Akhir --}}
    @if($mentorReports->isNotEmpty())
        <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-semibold tracking-normal text-slate-900">Review Laporan Akhir Mahasiswa</h2>
                <span class="text-xs font-medium text-slate-500 whitespace-nowrap shrink-0"><span class="font-sans tabular-nums font-semibold text-slate-700">{{ $mentorReports->count() }}</span> laporan</span>
            </div>
            <div class="space-y-4">
                @foreach($mentorReports as $reportApp)
                    @include('partials.report_review_panel', [
                        'app'         => $reportApp,
                        'report'      => $reportApp->report,
                        'reviewRoute' => route('mentor.reports.review', $reportApp->report),
                    ])
                @endforeach
            </div>
        </div>
    @endif

    {{-- Daftar Mahasiswa & Validasi Logbook --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-base font-semibold tracking-normal text-slate-900">Daftar Mahasiswa Bimbingan</h2>
                <p class="text-xs text-slate-600">Validasi logbook harian dan input nilai kinerja soft skills &amp; hard skills.</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 whitespace-nowrap shrink-0">
                <span class="font-sans tabular-nums font-semibold">{{ $totalStudents }}</span> mahasiswa
            </span>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($students as $item)
                @php
                    $student     = $item['student'];
                    $app         = $item['application'];
                    $eval        = $item['evaluation'];
                    $isScored    = $item['is_scored'];
                    $pendingLogsQuery = \App\Models\DailyLogbook::where('application_id', $app->id)
                        ->where('user_id', $student->id)
                        ->where('is_acknowledged', false);
                    $pendingLogsTotal = (clone $pendingLogsQuery)->count();
                    $pendingLogs = (clone $pendingLogsQuery)
                        ->orderByDesc('date')
                        ->limit(5)
                        ->get();
                @endphp
                <div class="p-6 space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="flex items-start gap-4 min-w-0">
                            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-700 font-bold text-sm flex items-center justify-center shrink-0 border border-indigo-100">
                                {{ strtoupper(substr($student->name, 0, 2)) }}
                            </div>
                            <div class="space-y-1 min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-semibold tracking-normal text-slate-900 break-words">{{ $student->name }}</h3>
                                    <span class="text-xs font-mono tabular-nums text-slate-500 shrink-0">({{ $student->nim ?? '-' }})</span>
                                </div>
                                <p class="text-xs text-slate-600 flex flex-wrap items-center gap-1.5 min-w-0">
                                    <span class="font-medium text-slate-800 break-words">{{ $app->group?->name ?? 'Kelompok' }}</span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="font-sans tabular-nums">{{ $item['logbook_count'] }} entri logbook</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                            <a href="{{ route('logbook.export-pdf', [$app, 'student_id' => $student->id]) }}" target="_blank"
                               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition whitespace-nowrap shrink-0">
                                <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                </svg>
                                Rekap Logbook PDF
                            </a>

                            @if($isScored)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 whitespace-nowrap shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Nilai: <span class="font-sans tabular-nums font-semibold">{{ number_format((float) $eval->mentor_final_score, 1) }}</span>
                                </span>
                                <a href="{{ route('mentor.evaluate', [$app, $student]) }}"
                                   class="inline-flex items-center h-9 px-3.5 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200/70 transition whitespace-nowrap shrink-0">
                                    Lihat Nilai
                                </a>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 whitespace-nowrap shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    Belum Dinilai
                                </span>
                                <a href="{{ route('mentor.evaluate', [$app, $student]) }}"
                                   class="inline-flex items-center h-9 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-xs transition whitespace-nowrap shrink-0">
                                    Beri Nilai
                                </a>
                            @endif
                        </div>
                    </div>

                    @if($pendingLogs->isNotEmpty())
                        <div class="bg-slate-50/70 rounded-xl border border-slate-200/70 p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-slate-800">
                                    Logbook Menunggu Konfirmasi (<span class="font-sans tabular-nums">{{ $pendingLogsTotal }}</span>)
                                    @if($pendingLogsTotal > 5)
                                        <span class="font-normal text-slate-500">&mdash; menampilkan 5 terbaru</span>
                                    @endif
                                </p>
                                <form action="{{ route('mentor.logbooks.acknowledge-all', [$app, $student]) }}" method="POST"
                                      data-confirm="Konfirmasi semua {{ $pendingLogsTotal }} logbook {{ $student->name }}?">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center gap-1.5 h-8 px-3 rounded-lg text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 transition whitespace-nowrap shrink-0">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                        Konfirmasi Semua
                                    </button>
                                </form>
                            </div>

                            <div class="divide-y divide-slate-200/70 bg-white rounded-xl border border-slate-200/70">
                                @foreach($pendingLogs as $log)
                                    <div class="p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="space-y-0.5 flex-1 min-w-0">
                                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                                <span class="font-semibold font-sans tabular-nums text-slate-800">{{ \Carbon\Carbon::parse($log->date)->translatedFormat('d M Y') }}</span>
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-slate-100 text-slate-600 whitespace-nowrap shrink-0">{{ $log->attendance_status }}</span>
                                            </div>
                                            <p class="text-xs text-slate-600 break-words">{{ $log->activity_description }}</p>
                                        </div>
                                        <form action="{{ route('mentor.logbook.acknowledge', $log) }}" method="POST" class="shrink-0">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1 h-8 px-3 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition whitespace-nowrap shrink-0">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                </svg>
                                                Konfirmasi
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <div class="px-6 py-14 text-center space-y-2">
                    <div class="w-11 h-11 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0z" />
                        </svg>
                    </div>
                    <p class="text-sm font-medium text-slate-600">Tidak ada mahasiswa yang ditugaskan ke Anda.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
