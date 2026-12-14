@extends('layouts.app')

@section('title', 'Kehadiran & Validasi Logbook — ' . $student->name)

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    {{-- Header & Breadcrumb --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <a href="{{ route('mentor.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Kembali ke Portal Mentor
            </a>
            <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">Monitoring Kehadiran &amp; Validasi Logbook (Mentor Industri)</p>
            <div class="flex items-center gap-3 pt-0.5">
                @if($student->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($student->avatar))
                    <a href="{{ asset('storage/' . $student->avatar) }}" target="_blank" rel="noopener noreferrer"
                       data-lightbox-src="{{ asset('storage/' . $student->avatar) }}"
                       data-lightbox-title="Foto Profil — {{ $student->name }}"
                       class="shrink-0 block rounded-xl">
                        <img src="{{ asset('storage/' . $student->avatar) }}" alt="{{ $student->name }}"
                             class="w-11 h-11 rounded-xl object-cover ring-1 ring-slate-200 hover:ring-indigo-400 transition">
                    </a>
                @else
                    <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-700 font-bold text-sm flex items-center justify-center shrink-0 border border-indigo-100">
                        {{ strtoupper(substr($student->name, 0, 2)) }}
                    </div>
                @endif
                <div class="min-w-0">
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug break-words">
                        Kehadiran {{ $student->name }}
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-600 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                        <span class="font-mono tabular-nums text-slate-700">{{ $student->nim ?? '-' }}</span>
                        <span class="text-slate-300">&bull;</span>
                        <span class="font-medium text-slate-800">{{ $application->group?->name ?? 'Kelompok' }}</span>
                        <span class="text-slate-300">&bull;</span>
                        <span>{{ $application->company?->name ?? '-' }}</span>
                    </p>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if($overallStats['pending_ack'] > 0)
                <form action="{{ route('mentor.logbooks.acknowledge-all', [$application, $student]) }}" method="POST"
                      data-confirm="Konfirmasi seluruh {{ $overallStats['pending_ack'] }} logbook {{ $student->name }} yang belum dikonfirmasi?">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        Konfirmasi Seluruh Logbook ({{ $overallStats['pending_ack'] }})
                    </button>
                </form>
            @endif

            <a href="{{ route('logbook.export-pdf', [$application, 'student_id' => $student->id, 'month' => $monthKey]) }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl border border-emerald-200/80 bg-emerald-50 hover:bg-emerald-100 text-xs font-semibold text-emerald-700 transition whitespace-nowrap">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                PDF Bulan Ini
            </a>

            <a href="{{ route('logbook.export-pdf', [$application, 'student_id' => $student->id]) }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 shadow-2xs transition whitespace-nowrap">
                <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Rekap Semua PDF
            </a>

            <a href="{{ route('mentor.evaluate', [$application, $student]) }}"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition whitespace-nowrap">
                Penilaian Mentor
            </a>
        </div>
    </div>

    {{-- Navigator Bulan & Konfirmasi Bulan Ini --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('mentor.attendance', [$application, $student, 'month' => $prevMonth]) }}"
               class="inline-flex items-center gap-1 h-9 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition whitespace-nowrap">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                </svg>
                Bulan Lalu
            </a>
            <div class="px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-800 border border-indigo-200/70 text-sm font-bold tracking-tight whitespace-nowrap">
                {{ $selectedMonth->translatedFormat('F Y') }}
            </div>
            <a href="{{ route('mentor.attendance', [$application, $student, 'month' => $nextMonth]) }}"
               class="inline-flex items-center gap-1 h-9 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 transition whitespace-nowrap">
                Bulan Depan
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                </svg>
            </a>

            @if($monthStats['pending_ack'] > 0)
                <form action="{{ route('mentor.logbooks.acknowledge-bulk') }}" method="POST"
                      data-confirm="Konfirmasi {{ $monthStats['pending_ack'] }} entri logbook bulan {{ $selectedMonth->translatedFormat('F Y') }} untuk {{ $student->name }}?">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                    <input type="hidden" name="month" value="{{ $monthKey }}">
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        Konfirmasi Bulan Ini ({{ $monthStats['pending_ack'] }})
                    </button>
                </form>
            @endif
        </div>

        <form method="GET" action="{{ route('mentor.attendance', [$application, $student]) }}" class="flex items-center gap-2">
            <label for="mentor-month-select" class="text-xs font-semibold text-slate-500 whitespace-nowrap">Pilih Bulan:</label>
            <select id="mentor-month-select" name="month" onchange="this.form.submit()"
                    class="h-9 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white px-3 text-xs font-semibold text-slate-800 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                @foreach($availableMonths as $mOpt)
                    <option value="{{ $mOpt['key'] }}" @selected($mOpt['key'] === $monthKey)>
                        {{ $mOpt['label'] }}@if($mOpt['count'] > 0) ({{ $mOpt['count'] }} entri)@endif
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    {{-- KPI Kehadiran Bulan Ini --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Hadir Bulan Ini</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-emerald-600">{{ $monthStats['hadir'] }}</p>
                <p class="text-[11px] text-slate-400 tabular-nums">Total semua bulan: {{ $overallStats['hadir'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Izin</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-amber-600">{{ $monthStats['izin'] }}</p>
                <p class="text-[11px] text-slate-400 tabular-nums">Total semua bulan: {{ $overallStats['izin'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Sakit</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-rose-600">{{ $monthStats['sakit'] }}</p>
                <p class="text-[11px] text-slate-400 tabular-nums">Total semua bulan: {{ $overallStats['sakit'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Dikonfirmasi Mentor</p>
                <p class="mt-1 text-2xl font-bold tabular-nums text-indigo-600">{{ $monthStats['acknowledged'] }}<span class="text-sm font-medium text-slate-400">/{{ $monthStats['total'] }}</span></p>
                <p class="text-[11px] text-slate-400 tabular-nums">Menunggu bulan ini: {{ $monthStats['pending_ack'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                </svg>
            </div>
        </div>
    </div>

    {{-- Kalender Bulanan Hari ke Hari --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 sm:p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Kalender Kehadiran &mdash; {{ $selectedMonth->translatedFormat('F Y') }}</h2>
                <p class="text-xs text-slate-500">Klik tanggal yang berisi logbook untuk melihat rincian dan mengonfirmasi kegiatan hari tersebut.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-[11px] font-medium text-slate-600">
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Hadir</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Izin</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Sakit</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span> Belum Diisi / Libur</span>
            </div>
        </div>

        <div class="grid grid-cols-7 gap-1.5 sm:gap-2 text-center">
            @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $idx => $dayHead)
                <div class="py-1.5 text-[11px] font-bold uppercase tracking-wider {{ $idx >= 5 ? 'text-rose-500' : 'text-slate-500' }}">
                    {{ $dayHead }}
                </div>
            @endforeach

            @for($blank = 0; $blank < $leadingBlankDays; $blank++)
                <div class="h-16 sm:h-20 rounded-xl bg-slate-50/40"></div>
            @endfor

            @foreach($calendarDays as $cell)
                @php
                    $firstLog = $cell['logbooks']->first();
                    $hasPendingOnDay = $cell['logbooks']->contains(fn($l) => !$l->is_acknowledged);
                    $tileClass = match($cell['status']) {
                        'hadir' => 'bg-emerald-50/90 border-emerald-200 text-emerald-900 hover:border-emerald-400 cursor-pointer',
                        'izin'  => 'bg-amber-50/90 border-amber-200 text-amber-900 hover:border-amber-400 cursor-pointer',
                        'sakit' => 'bg-rose-50/90 border-rose-200 text-rose-900 hover:border-rose-400 cursor-pointer',
                        default => $cell['is_weekend']
                            ? 'bg-slate-50/80 border-slate-200/50 text-slate-400'
                            : 'bg-white border-slate-200/70 text-slate-500',
                    };
                    $pillClass = match($cell['status']) {
                        'hadir' => 'bg-emerald-600 text-white',
                        'izin'  => 'bg-amber-500 text-white',
                        'sakit' => 'bg-rose-600 text-white',
                        default => '',
                    };
                @endphp
                @if($firstLog)
                    <a href="#day-{{ $cell['date_str'] }}"
                       class="h-16 sm:h-20 p-1.5 sm:p-2 rounded-xl border flex flex-col justify-between text-left transition {{ $tileClass }} {{ $cell['is_today'] ? 'ring-2 ring-indigo-500' : '' }}">
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-xs font-bold tabular-nums">{{ $cell['day'] }}</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[10px] font-semibold uppercase leading-none {{ $pillClass }}">
                                {{ $cell['status'] }}
                            </span>
                        </div>
                        <div class="hidden sm:flex items-center justify-between gap-1 text-[10px] font-mono tabular-nums opacity-85">
                            <span class="truncate">{{ $firstLog->time_in ? substr($firstLog->time_in, 0, 5) : '' }}{{ $firstLog->time_out ? '–' . substr($firstLog->time_out, 0, 5) : '' }}</span>
                            @if($hasPendingOnDay)
                                <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0" title="Menunggu konfirmasi Mentor"></span>
                            @endif
                        </div>
                    </a>
                @else
                    <div class="h-16 sm:h-20 p-1.5 sm:p-2 rounded-xl border flex flex-col justify-between text-left {{ $tileClass }} {{ $cell['is_today'] ? 'ring-2 ring-indigo-500' : '' }}">
                        <span class="text-xs font-semibold tabular-nums">{{ $cell['day'] }}</span>
                        <span class="hidden sm:block text-[10px] truncate opacity-70">
                            {{ $cell['is_weekend'] ? 'Akhir Pekan' : '-' }}
                        </span>
                    </div>
                @endif
            @endforeach
        </div>
    </div>

    {{-- Tabel Rincian Kehadiran Hari ke Hari & Aksi Konfirmasi --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Rincian Kehadiran &amp; Validasi Harian</h2>
                <p class="text-xs text-slate-500">Daftar lengkap tanggal 1&ndash;{{ $selectedMonth->daysInMonth }} {{ $selectedMonth->translatedFormat('F Y') }} beserta konfirmasi logbook.</p>
            </div>
            <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter harian">
                <button type="button" data-att-filter="all"
                        class="att-filter-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-indigo-600 text-white shadow-2xs transition">
                    Semua Hari (1&ndash;{{ $selectedMonth->daysInMonth }})
                </button>
                <button type="button" data-att-filter="logged"
                        class="att-filter-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200/70 transition">
                    Berisi Logbook ({{ $monthStats['total'] }})
                </button>
                <button type="button" data-att-filter="pending"
                        class="att-filter-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200/70 transition">
                    Menunggu ({{ $monthStats['pending_ack'] }})
                </button>
                <button type="button" data-att-filter="hadir"
                        class="att-filter-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200/70 transition">
                    Hadir ({{ $monthStats['hadir'] }})
                </button>
                <button type="button" data-att-filter="izin_sakit"
                        class="att-filter-btn px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200/70 transition">
                    Izin/Sakit ({{ $monthStats['izin'] + $monthStats['sakit'] }})
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full divide-y divide-slate-200/80 text-sm">
                <thead class="bg-slate-50/80 border-b border-slate-200/80">
                    <tr>
                        <th class="pl-4 pr-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tanggal / Hari</th>
                        <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Status</th>
                        <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Jam</th>
                        <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Aktivitas Harian</th>
                        <th class="px-3 py-3 text-center text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Bukti Foto</th>
                        <th class="pl-3 pr-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Konfirmasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="mentor-attendance-tbody">
                    @foreach($calendarDays as $cell)
                        @php
                            $dayLogs = $cell['logbooks'];
                            $hasLog = $dayLogs->isNotEmpty();
                            $rowStatus = $cell['status'] ?? ($cell['is_weekend'] ? 'weekend' : 'empty');
                        @endphp
                        @if($hasLog)
                            @foreach($dayLogs as $log)
                                @php
                                    $stBadge = match($log->attendance_status) {
                                        'hadir' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                                        'izin'  => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
                                        'sakit' => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
                                        default => 'bg-slate-100 text-slate-600',
                                    };
                                    $stDot = match($log->attendance_status) {
                                        'hadir' => 'bg-emerald-500',
                                        'izin'  => 'bg-amber-500',
                                        'sakit' => 'bg-rose-500',
                                        default => 'bg-slate-400',
                                    };
                                @endphp
                                <tr @if($loop->first) id="day-{{ $cell['date_str'] }}" @endif
                                    data-att-row="logged"
                                    data-att-status="{{ $log->attendance_status }}"
                                    data-att-ack="{{ $log->is_acknowledged ? '1' : '0' }}"
                                    class="hover:bg-slate-50/70 transition align-top scroll-mt-24">
                                    <td class="pl-4 pr-3 py-3 whitespace-nowrap">
                                        <p class="text-xs font-bold text-slate-900 tabular-nums">{{ $cell['date_obj']->translatedFormat('d M Y') }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $cell['day_name'] }}</p>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold uppercase {{ $stBadge }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $stDot }}"></span>
                                            {{ $log->attendance_label }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap font-mono text-xs tabular-nums text-slate-700">
                                        @if($log->time_in)
                                            {{ substr($log->time_in, 0, 5) }} &ndash; {{ $log->time_out ? substr($log->time_out, 0, 5) : '...' }}
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 min-w-0">
                                        <p class="text-xs text-slate-700 leading-relaxed break-words">{{ $log->activity_description }}</p>
                                    </td>
                                    <td class="px-3 py-3 text-center whitespace-nowrap">
                                        @if($log->photo_proof && \Illuminate\Support\Facades\Storage::disk('public')->exists($log->photo_proof))
                                            <a href="{{ asset('storage/' . $log->photo_proof) }}" target="_blank" rel="noopener noreferrer"
                                               data-lightbox-src="{{ asset('storage/' . $log->photo_proof) }}"
                                               data-lightbox-title="Bukti Kehadiran — {{ $student->name }} ({{ $cell['date_obj']->translatedFormat('d M Y') }})"
                                               title="Klik untuk memperbesar foto bukti"
                                               class="inline-block group">
                                                <img src="{{ asset('storage/' . $log->photo_proof) }}" alt="Bukti {{ $cell['date_obj']->translatedFormat('d M Y') }}"
                                                     class="h-12 w-18 object-cover rounded-lg border border-slate-200 group-hover:border-indigo-400 transition shadow-2xs">
                                            </a>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="pl-3 pr-4 py-3 text-right whitespace-nowrap">
                                        @if($log->is_acknowledged)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                </svg>
                                                Diakui
                                            </span>
                                        @else
                                            <form action="{{ route('mentor.logbook.acknowledge', $log) }}" method="POST" class="inline-block">
                                                @csrf
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1 h-8 px-3 rounded-lg text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-2xs transition whitespace-nowrap">
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                    </svg>
                                                    Konfirmasi
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr id="day-{{ $cell['date_str'] }}"
                                data-att-row="empty"
                                data-att-status="{{ $rowStatus }}"
                                data-att-ack="none"
                                class="{{ $cell['is_weekend'] ? 'bg-slate-50/60 text-slate-400' : 'text-slate-500' }} align-middle">
                                <td class="pl-4 pr-3 py-2.5 whitespace-nowrap">
                                    <p class="text-xs font-semibold tabular-nums {{ $cell['is_weekend'] ? 'text-slate-400' : 'text-slate-700' }}">{{ $cell['date_obj']->translatedFormat('d M Y') }}</p>
                                    <p class="text-[11px] {{ $cell['is_weekend'] ? 'text-rose-400' : 'text-slate-400' }}">{{ $cell['day_name'] }}</p>
                                </td>
                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    @if($cell['is_weekend'])
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-500">Akhir Pekan</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-400">Belum Diisi</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-xs text-slate-400">-</td>
                                <td class="px-3 py-2.5 text-xs text-slate-400 italic">
                                    {{ $cell['is_weekend'] ? 'Hari libur akhir pekan.' : 'Belum ada catatan logbook pada tanggal ini.' }}
                                </td>
                                <td class="px-3 py-2.5 text-center text-xs text-slate-400">-</td>
                                <td class="pl-3 pr-4 py-2.5 text-right text-xs text-slate-400">-</td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>

@push('scripts')
<script>
(function initMentorAttendanceFilter() {
    const buttons = document.querySelectorAll('.att-filter-btn');
    const rows = document.querySelectorAll('#mentor-attendance-tbody tr[data-att-row]');
    if (!buttons.length || !rows.length) return;

    function applyFilter(filter) {
        buttons.forEach(function (b) {
            const active = b.getAttribute('data-att-filter') === filter;
            b.classList.toggle('bg-indigo-600', active);
            b.classList.toggle('text-white', active);
            b.classList.toggle('shadow-2xs', active);
            b.classList.toggle('bg-slate-100', !active);
            b.classList.toggle('text-slate-700', !active);
            b.classList.toggle('hover:bg-slate-200/70', !active);
        });

        rows.forEach(function (row) {
            const rowType = row.getAttribute('data-att-row');
            const status = row.getAttribute('data-att-status');
            const ack = row.getAttribute('data-att-ack');
            let show = true;
            if (filter === 'logged') show = (rowType === 'logged');
            else if (filter === 'pending') show = (ack === '0');
            else if (filter === 'hadir') show = (status === 'hadir');
            else if (filter === 'izin_sakit') show = (status === 'izin' || status === 'sakit');
            row.classList.toggle('hidden', !show);
        });
    }

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyFilter(btn.getAttribute('data-att-filter'));
        });
    });

    // Pastikan klik tanggal di kalender tetap melompat mulus walau baris sedang tersembunyi oleh filter
    document.querySelectorAll('a[href^="#day-"]').forEach(function (link) {
        link.addEventListener('click', function () {
            const targetId = link.getAttribute('href').slice(1);
            const targetRow = document.getElementById(targetId);
            if (targetRow && targetRow.classList.contains('hidden')) {
                applyFilter('all');
            }
        });
    });
})();
</script>
@endpush
@endsection
