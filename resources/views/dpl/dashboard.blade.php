@extends('layouts.app')

@section('title', 'Dashboard DPL')

@section('content')
@php
    $totalStudents = $students->count();
    $scoredCount   = $students->where('is_scored', true)->count();
    $unscoredCount = max(0, $totalStudents - $scoredCount);
    $dplReports    = $applications->filter(fn($a) => $a->report);
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header (polos di atas kanvas, seragam dengan Koordinator, TU, CDC, Kaprodi) --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5" />
                </svg>
                <span>Dosen Pembimbing Lapangan (DPL)</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Dashboard Dosen Pembimbing Lapangan</h1>
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-sm text-slate-600">
                <span class="font-medium text-slate-800">{{ $dpl->name }}</span>
                @if($dpl->nip)
                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 font-mono tabular-nums text-xs">NIP: {{ $dpl->nip }}</span>
                @endif
            </div>
        </div>

        <div class="inline-flex items-center gap-2 px-3.5 h-10 rounded-xl bg-indigo-50 text-indigo-700 border border-indigo-200/80 text-xs font-semibold self-start sm:self-auto whitespace-nowrap shrink-0">
            <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
            Pembimbing Akademik Aktif
        </div>
    </div>

    {{-- KPI Cards (lg:grid-cols-3 + flex-1 min-w-0 agar ikon tidak menumpuk teks di layar 1280px) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 leading-snug break-words">Mahasiswa Bimbingan</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $totalStudents }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 leading-snug break-words">Sudah Dinilai DPL</p>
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
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 leading-snug break-words">Menunggu Penilaian DPL</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-amber-600">{{ $unscoredCount }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" />
                </svg>
            </div>
        </div>
    </div>

    {{-- Section Review Laporan Akhir --}}
    @if($dplReports->isNotEmpty())
        <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-base font-semibold tracking-normal text-slate-900">Review Laporan Akhir Mahasiswa</h2>
                <span class="text-xs font-medium text-slate-500 whitespace-nowrap shrink-0"><span class="font-sans tabular-nums font-semibold text-slate-700">{{ $dplReports->count() }}</span> laporan masuk</span>
            </div>
            <div class="space-y-4">
                @foreach($dplReports as $reportApp)
                    @include('partials.report_review_panel', [
                        'app'         => $reportApp,
                        'report'      => $reportApp->report,
                        'reviewRoute' => route('dpl.reports.review', $reportApp->report),
                    ])
                @endforeach
            </div>
        </div>
    @endif

    {{-- Mahasiswa Bimbingan List --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-base font-semibold tracking-normal text-slate-900">Mahasiswa Bimbingan Anda</h2>
                <p class="text-xs text-slate-600">Evaluasi logbook, laporan akhir, dan input nilai sidang independen.</p>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 whitespace-nowrap shrink-0">
                <span class="font-sans tabular-nums font-semibold">{{ $totalStudents }}</span> mahasiswa
            </span>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($students as $item)
                @php
                    $student    = $item['student'];
                    $app        = $item['application'];
                    $eval       = $item['evaluation'];
                    $isScored   = $item['is_scored'];
                    $mentorDone = $item['mentor_done'];

                    $logTotal = \App\Models\DailyLogbook::where('application_id', $app->id)->where('user_id', $student->id)->count();
                    $logHadir = \App\Models\DailyLogbook::where('application_id', $app->id)->where('user_id', $student->id)->where('attendance_status', 'hadir')->count();
                    $logIzinSakit = \App\Models\DailyLogbook::where('application_id', $app->id)->where('user_id', $student->id)->whereIn('attendance_status', ['izin', 'sakit'])->count();
                @endphp
                <div class="p-6 hover:bg-slate-50/50 transition space-y-4">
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
                                    <span class="break-words">{{ $app->company?->name ?? '-' }}</span>
                                </p>
                                <div class="flex flex-wrap items-center gap-2 pt-1 text-xs">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full font-medium bg-slate-100 text-slate-700 max-w-full">
                                        Logbook: <span class="font-sans tabular-nums font-semibold ml-1">{{ $logTotal }}</span>&nbsp;(Hadir <span class="font-sans tabular-nums font-semibold mx-0.5">{{ $logHadir }}</span>, Izin/Sakit <span class="font-sans tabular-nums font-semibold ml-0.5">{{ $logIzinSakit }}</span>)
                                    </span>
                                    @if($mentorDone)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 whitespace-nowrap shrink-0">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Mentor: <span class="font-sans tabular-nums font-semibold">{{ number_format((float) $eval->mentor_final_score, 1) }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 whitespace-nowrap shrink-0">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            Mentor Belum Nilai
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                            @if(str_contains($app->notes ?? '', '[DPL_LETTER]:'))
                                <a href="{{ route('dpl.download-letter', $app) }}"
                                   class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 transition whitespace-nowrap shrink-0">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                    </svg>
                                    Unduh Surat Tugas
                                </a>
                            @endif

                            @if($isScored)
                                <a href="{{ route('dpl.evaluate', [$app, $student]) }}"
                                   class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition whitespace-nowrap shrink-0">
                                    <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                    </svg>
                                    Lihat Nilai DPL (<span class="font-sans tabular-nums">{{ number_format((float) $eval->dpl_final_score, 1) }}</span>)
                                </a>
                            @else
                                <a href="{{ route('dpl.evaluate', [$app, $student]) }}"
                                   class="inline-flex items-center gap-1.5 h-9 px-4 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition whitespace-nowrap shrink-0">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                    </svg>
                                    Input Nilai DPL
                                </a>
                            @endif
                        </div>
                    </div>

                    @if($eval && $eval->final_combined_score !== null)
                        <div class="bg-slate-50/70 rounded-xl border border-slate-200/70 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                            <span class="text-xs font-medium text-slate-600">Nilai Akhir Gabungan (50% Mentor + 50% DPL)</span>
                            <div class="flex items-center gap-2.5 shrink-0">
                                <span class="text-lg font-bold font-sans tabular-nums text-indigo-700">{{ number_format($eval->final_combined_score, 2) }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold font-sans bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 whitespace-nowrap shrink-0">
                                    Mutu {{ $eval->grade_letter ?? '-' }}
                                </span>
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
