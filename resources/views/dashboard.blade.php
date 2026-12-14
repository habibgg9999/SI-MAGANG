@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
@php
    $activePeriodInfo = \App\Models\InternshipPeriod::currentActive();
    $leaderDoc = $leaderDocument ?? (
        ($myGroup?->leader_id === $user?->id)
            ? $user?->initialDocument
            : \App\Models\InitialStudentDocument::where('user_id', $myGroup?->leader_id)->latest()->first()
    );
    $wibHour = (int) now('Asia/Jakarta')->format('G');
    $greetingText = match (true) {
        $wibHour >= 4 && $wibHour < 11  => 'Selamat pagi',
        $wibHour >= 11 && $wibHour < 15 => 'Selamat siang',
        $wibHour >= 15 && $wibHour < 18 => 'Selamat sore',
        default                         => 'Selamat malam',
    };
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <!-- 1. HEADER WELCOME SECTION -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-indigo-600">
                Dashboard Mahasiswa
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                {{ $greetingText }}, {{ Str::before($user?->name ?? 'Mahasiswa', ' ') }}
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Pantau progres pengajuan magang, aktivitas kelompok, dan mitra industri dalam satu panel terpadu.
            </p>
        </div>

        <div class="shrink-0">
            <a href="{{ route('companies.index') }}"
               class="inline-flex items-center gap-2 px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"/>
                    <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>
                </svg>
                <span>Jelajahi tempat magang</span>
            </a>
        </div>
    </div>

    <!-- 2. PERJALANAN MAGANGMU (PIPELINE STEPPER) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div class="flex flex-wrap items-center gap-3 min-w-0">
                <div class="min-w-0">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600 block">Tahapan Progres Magang</span>
                    <h2 class="text-base font-semibold text-slate-900 tracking-normal">Perjalanan magangmu</h2>
                </div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 font-sans tabular-nums tracking-tight whitespace-nowrap shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                    <span>Tahap {{ $currentStep }} dari 4</span>
                </span>
            </div>
            <span class="text-xs text-slate-500 font-medium font-sans tabular-nums whitespace-nowrap shrink-0">
                {{ $activePeriodInfo?->name ?? 'Semester Ganjil 2026/2027' }}
            </span>
        </div>

        <!-- Horizontal Pipeline Track -->
        <div class="relative py-1">
            @php
                $progressWidthClass = match((int) $currentStep) {
                    1       => 'w-0',
                    2       => 'w-1/3',
                    3       => 'w-2/3',
                    default => 'w-full',
                };
                $stepDefs = [
                    1 => [
                        'title' => 'Bentuk kelompok',
                        'done'  => 'Selesai',
                        'active'=> 'Buat atau gabung kelompok',
                        'wait'  => 'Belum dimulai',
                    ],
                    2 => [
                        'title' => 'Ajukan magang',
                        'done'  => 'Diterima mitra',
                        'active'=> ($latestApp && $latestApp->status === 'menunggu') ? 'Menunggu verifikasi' : 'Pilih instansi di Radar Kuota',
                        'wait'  => 'Setelah kelompok terbentuk',
                    ],
                    3 => [
                        'title' => 'Pelaksanaan',
                        'done'  => 'Magang selesai',
                        'active'=> 'Sedang berlangsung',
                        'wait'  => 'Setelah diterima mitra',
                    ],
                    4 => [
                        'title' => 'Laporan & penilaian',
                        'done'  => 'Selesai',
                        'active'=> 'Unggah laporan & sidang',
                        'wait'  => 'Belum dimulai',
                    ],
                ];
            @endphp

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 sm:gap-2 relative">
                <!-- Connector Track Behind Steps (Desktop) -->
                <div class="hidden sm:block absolute top-4 left-[12.5%] right-[12.5%] h-0.5 bg-slate-200 z-0 rounded-full overflow-hidden">
                    <div class="h-full bg-emerald-500 transition-all duration-500 {{ $progressWidthClass }}"></div>
                </div>

                @foreach($stepDefs as $num => $meta)
                    @php
                        $isDone   = $num < $currentStep;
                        $isActive = $num === $currentStep;
                    @endphp
                    <div class="relative z-10 flex flex-col items-center text-center px-1.5 min-w-0">
                        @if($isDone)
                            <div class="w-8 h-8 rounded-full flex items-center justify-center bg-emerald-50 text-emerald-600 ring-4 ring-white shadow-2xs border border-emerald-200">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                            <p class="text-xs font-semibold text-slate-900 mt-2.5 leading-snug break-words">{{ $meta['title'] }}</p>
                            <p class="text-[11px] text-emerald-600 font-medium mt-0.5 leading-snug break-words">{{ $meta['done'] }}</p>
                        @elseif($isActive)
                            <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs tabular-nums bg-indigo-600 text-white ring-4 ring-white shadow-xs">
                                {{ $num }}
                            </div>
                            <p class="text-xs font-semibold text-slate-900 mt-2.5 leading-snug break-words">{{ $meta['title'] }}</p>
                            <p class="text-[11px] text-indigo-600 font-semibold mt-0.5 leading-snug break-words">{{ $meta['active'] }}</p>
                        @else
                            <div class="w-8 h-8 rounded-full flex items-center justify-center font-semibold text-xs tabular-nums bg-white text-slate-400 border border-slate-200 ring-4 ring-white">
                                {{ $num }}
                            </div>
                            <p class="text-xs font-medium text-slate-500 mt-2.5 leading-snug break-words">{{ $meta['title'] }}</p>
                            <p class="text-[11px] text-slate-400 mt-0.5 leading-snug break-words">{{ $meta['wait'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- 3. MIDDLE DUAL CARDS (PENGAJUAN TERBARU + KELOMPOK SAYA) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">

        <!-- Kiri: Pengajuan Terbaru (7 Cols) -->
        <div class="lg:col-span-7 min-w-0 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] flex flex-col justify-between">
            <div class="space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="font-semibold text-slate-900 text-base tracking-normal">Pengajuan terbaru</h3>
                    <a href="{{ isset($myGroup) && $myGroup ? route('groups.show', $myGroup) : route('companies.index') }}"
                       class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1 group whitespace-nowrap shrink-0">
                        <span>Lihat detail</span>
                        <svg class="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>

                @if($latestApp)
                    <!-- Instansi Info -->
                    <div class="flex items-start gap-3.5 pt-1 min-w-0">
                        <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-600/20 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="font-bold text-sm sm:text-base text-slate-900 leading-snug break-words">
                                {{ $latestApp->company?->name ?? 'Instansi Mitra' }}
                            </h4>
                            <p class="text-xs text-slate-500 mt-0.5 break-words">
                                {{ $latestApp->company?->field ?? 'Bidang Magang' }} &bull; {{ $latestApp->company?->city ?? 'Indonesia' }}
                            </p>
                        </div>
                    </div>

                    <!-- Status Metadata Row -->
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100 min-w-0">
                        <span class="text-xs text-slate-500 font-medium tabular-nums min-w-0">
                            Diajukan {{ $latestApp->applied_at ? $latestApp->applied_at->translatedFormat('d M Y') : '-' }}
                            &bull; {{ $myGroup ? $myGroup->activeMembers->count() : 1 }} mahasiswa
                        </span>
                        @php
                            $appBadgeClass = match($latestApp->status) {
                                'diterima', 'selesai' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                                'ditolak', 'dibatalkan' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
                                default => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                            };
                            $appDotClass = match($latestApp->status) {
                                'diterima', 'selesai' => 'bg-emerald-500',
                                'ditolak', 'dibatalkan' => 'bg-rose-500',
                                default => 'bg-amber-500',
                            };
                        @endphp
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold ring-1 ring-inset max-w-full shrink-0 {{ $appBadgeClass }}">
                            <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $appDotClass }}"></span>
                            <span class="truncate">
                                @if($latestApp->status === 'menunggu')
                                    {{ $latestApp->loa_file ? 'LoA (Surat Diterima) Terkirim • Menunggu Koordinator' : 'Menunggu Balasan' }}
                                @else
                                    {{ ucfirst($latestApp->status) }}
                                @endif
                            </span>
                        </span>
                    </div>

                    <!-- Status Pengajuan & Berkas Real-Time -->
                    <div class="bg-slate-50/70 border border-slate-200/70 rounded-xl p-4 space-y-3 text-xs">
                        @if($latestApp->status === 'selesai')
                            <p class="font-bold text-emerald-700">Magang Selesai di {{ $latestApp->company?->name ?? 'Instansi' }}</p>
                            <p class="text-slate-600 leading-relaxed">Selamat! Seluruh rangkaian pelaksanaan magang dan sidang akhir kelompok Anda telah dinyatakan selesai.</p>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('student.evaluations.index') }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                                    <span>Lihat Nilai &amp; Transkrip</span>
                                </a>
                                <a href="{{ route('reports.index') }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 font-semibold hover:bg-slate-50 transition-colors whitespace-nowrap shrink-0">
                                    <span>Arsip Laporan &amp; Sidang</span>
                                </a>
                            </div>
                        @elseif($latestApp->status === 'diterima')
                            <p class="font-bold text-emerald-700">Diterima oleh {{ $latestApp->company?->name ?? 'Instansi' }}</p>
                            <p class="text-slate-600 leading-relaxed">{{ $latestApp->loa_file ? 'LoA (Surat Diterima) resmi sudah diunggah dan terverifikasi.' : 'Silakan unggah LoA (Surat Diterima) resmi dari instansi beserta data Pembimbing Lapangan (Mentor Industri).' }}</p>
                            <div class="flex flex-wrap gap-2">
                                @if($leaderDoc && $leaderDoc->status === 'approved_cdc')
                                    <a href="{{ route('documents.letter.download', $leaderDoc) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        <span>Unduh Surat Permohonan Magang CDC (PDF)</span>
                                    </a>
                                @endif
                                @if($myGroup?->leader_id === $user?->id)
                                    <a href="{{ route('applications.loa.form', $latestApp) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                                        <span>{{ $latestApp->loa_file ? 'Lihat / Perbarui LoA' : 'Unggah LoA & Mentor' }}</span>
                                    </a>
                                @endif
                            </div>
                        @elseif($latestApp->status === 'ditolak')
                            <p class="font-bold text-rose-700">Pengajuan Ditolak Instansi</p>
                            <p class="text-slate-600">Bukti penolakan tercatat. Silakan pilih instansi magang baru di Radar Kuota.</p>
                            <a href="{{ route('companies.index') }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                                <span>Cari Instansi Baru</span>
                            </a>
                        @elseif($latestApp->status === 'dibatalkan')
                            <p class="font-bold text-slate-800">Pengajuan Dibatalkan</p>
                            <p class="text-slate-600">Pembatalan telah disetujui. Silakan cari dan ajukan ke instansi baru.</p>
                            <a href="{{ route('companies.index') }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                                <span>Cari Instansi Baru</span>
                            </a>
                        @elseif($leaderDoc && $leaderDoc->status === 'rejected')
                            <p class="font-bold text-amber-800">Berkas Perlu Revisi</p>
                            <p class="text-amber-700">{{ $leaderDoc->rejection_note ?: 'Silakan perbaiki proposal atau ganti instansi tujuan.' }}</p>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('documents.upload') }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                                    <span>Revisi Proposal</span>
                                </a>
                                @if($myGroup?->leader_id === $user?->id)
                                    <form action="{{ route('documents.switch-company') }}" method="POST" data-confirm="Batalkan pengajuan instansi lama dan cari instansi baru?">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-white border border-amber-300 text-amber-800 font-semibold hover:bg-amber-50 transition-colors whitespace-nowrap shrink-0">
                                            Ganti Instansi
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @elseif($latestApp->loa_file)
                            <p class="font-bold text-indigo-700">LoA (Surat Diterima) Sudah Diunggah</p>
                            <p class="text-slate-600 leading-relaxed">Berkas LoA (Surat Diterima) dari {{ $latestApp->company?->name ?? 'Instansi' }} telah tersimpan dan sedang menunggu verifikasi Koordinator Magang Program Studi untuk mengaktifkan status Diterima.</p>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('applications.loa.download', $latestApp) }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 font-semibold hover:bg-slate-50 transition-colors whitespace-nowrap shrink-0">
                                    <span>Lihat Berkas LoA</span>
                                </a>
                                @if($leaderDoc && $leaderDoc->status === 'approved_cdc')
                                    <a href="{{ route('documents.letter.download', $leaderDoc) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                                        <span>Unduh Surat Permohonan Magang CDC (PDF)</span>
                                    </a>
                                @endif
                                @if($myGroup?->leader_id === $user?->id)
                                    <a href="{{ route('applications.loa.form', $latestApp) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                                        <span>Perbarui LoA / Data Mentor</span>
                                    </a>
                                @endif
                            </div>
                        @elseif($leaderDoc && $leaderDoc->status === 'approved_cdc')
                            <p class="font-bold text-emerald-700">Surat Permohonan Magang (CDC) Terbit</p>
                            <p class="text-slate-600 leading-relaxed">Unduh surat permohonan magang dan kirim ke instansi tujuan, lalu unggah balasan berupa LoA (Surat Diterima) atau bukti penolakan.</p>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('documents.letter.download', $leaderDoc) }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                                    <span>Unduh Surat Permohonan Magang CDC (PDF)</span>
                                </a>
                                @if($myGroup?->leader_id === $user?->id)
                                    <a href="{{ route('applications.loa.form', $latestApp) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                                        <span>Unggah Hasil Instansi (LoA / Penolakan)</span>
                                    </a>
                                @endif
                            </div>
                        @elseif($leaderDoc && $leaderDoc->status === 'verified_koordinator')
                            @if($leaderDoc->tu_letter_issued_at)
                                <p class="font-bold text-indigo-800">Surat Pengantar TU ke CDC Terbit</p>
                                <p class="text-slate-600 leading-relaxed">Proposal dan Surat Pengantar TU ke CDC sedang diperiksa ulang oleh Career Development Center (CDC) sebelum menerbitkan Surat Permohonan Magang (CDC).</p>
                            @else
                                <p class="font-bold text-indigo-800">Lolos Verifikasi Koordinator</p>
                                <p class="text-slate-600">Menunggu Admin Tata Usaha (TU) menerbitkan Surat Pengantar TU ke CDC.</p>
                            @endif
                        @else
                            <p class="font-bold text-slate-800">Sedang ditinjau Koordinator</p>
                            <p class="text-slate-500">Berkas &amp; proposal sedang diperiksa oleh Koordinator Magang.</p>
                        @endif
                    </div>
                @else
                    @if(isset($leaderDocument) && $leaderDocument && $leaderDocument->status === 'approved_cdc')
                        <div class="p-3.5 rounded-xl bg-emerald-50 ring-1 ring-inset ring-emerald-600/20 text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="font-bold text-emerald-800">Surat Permohonan Magang CDC Terbit</p>
                                <p class="text-emerald-700 mt-0.5 leading-relaxed">Surat pengantar kelompok Anda sudah disetujui CDC dan siap diunduh.</p>
                            </div>
                            <a href="{{ route('documents.letter.download', $leaderDocument) }}"
                               class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold shadow-2xs whitespace-nowrap shrink-0 transition-colors">
                                Unduh Surat Permohonan Magang CDC (PDF)
                            </a>
                        </div>
                    @endif
                    <div class="py-8 text-center space-y-2.5">
                        <div class="w-11 h-11 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center mx-auto">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-sm text-slate-900">Belum Ada Pengajuan</h4>
                        <p class="text-xs text-slate-500 max-w-sm mx-auto">Kelompok Anda belum mengajukan permohonan magang ke instansi manapun.</p>
                        <div class="pt-1">
                            <a href="{{ route('companies.index') }}"
                               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all">
                                <span>Eksplor Radar Instansi</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Kanan: Kelompok Saya (5 Cols) -->
        <div class="lg:col-span-5 min-w-0 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] flex flex-col justify-between">
            <div class="space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="font-semibold text-slate-900 text-base tracking-normal">Kelompok saya</h3>
                    <a href="{{ route('groups.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1 group whitespace-nowrap shrink-0">
                        <span>Kelola</span>
                        <svg class="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>

                @if($myGroup)
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            <h4 class="font-bold text-base sm:text-lg text-slate-900 tracking-tight break-words">
                                {{ $myGroup->name }}
                            </h4>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 tabular-nums whitespace-nowrap shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span>{{ $myGroup->activeMembers->count() }} Anggota</span>
                            </span>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed break-words">
                            {{ $myGroup->description ?? 'Kelompok Magang' }}
                        </p>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-200/70 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="flex -space-x-1.5 overflow-hidden shrink-0">
                                @foreach($myGroup->activeMembers->take(4) as $m)
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-indigo-50 ring-2 ring-white text-[11px] font-bold text-indigo-700">
                                        {{ strtoupper(substr($m->user?->name ?? 'U', 0, 2)) }}
                                    </span>
                                @endforeach
                            </div>
                            <span class="text-xs font-medium text-slate-600 tabular-nums">
                                {{ $myGroup->activeMembers->count() }} anggota terdaftar
                            </span>
                        </div>
                        <span class="text-[11px] font-semibold text-slate-500 tabular-nums whitespace-nowrap shrink-0">
                            Maks. {{ $myGroup->max_members }}
                        </span>
                    </div>
                @else
                    <div class="py-6 text-center space-y-2.5">
                        <div class="w-11 h-11 rounded-xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center mx-auto">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-sm text-slate-900">Halo {{ $user->name ?? 'Mahasiswa' }}, Anda belum tergabung dalam kelompok magang.</h4>
                        <p class="text-xs text-slate-500 max-w-xs mx-auto leading-relaxed">Anda belum bergabung dengan kelompok magang manapun. Bentuk kelompok baru atau temukan rekan satu tim melalui forum.</p>
                        <div class="flex flex-wrap items-center justify-center gap-2 pt-2">
                            <a href="{{ route('groups.create') }}"
                               class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition-all">
                                + Buat Kelompok Baru
                            </a>
                            <a href="{{ route('forum.index') }}"
                               class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-all">
                                Cari Kelompok &bull; Cari di Forum Tim
                            </a>
                        </div>
                    </div>
                @endif
            </div>

            @if($myGroup)
                <div class="pt-4 mt-4 border-t border-slate-100">
                    <a href="{{ route('forum.index') }}"
                       class="w-full py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold text-center transition-colors block shadow-2xs">
                        Buka Forum Tim
                    </a>
                </div>
            @endif
        </div>

    </div>

    <!-- 4. PILIHAN MITRA UNTUKMU (COMPANY RECOMMENDATIONS) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
            <div class="min-w-0">
                <h3 class="font-semibold text-slate-900 text-base tracking-normal">Pilihan mitra untukmu</h3>
                <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">Instansi aktif dengan kuota tersedia yang selaras dengan kompetensi Program Studi.</p>
            </div>
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-1.5">
                    <button type="button" onclick="slideMitra(-1)"
                            class="w-8 h-8 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-600 flex items-center justify-center transition-colors" title="Sebelumnya">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button type="button" onclick="slideMitra(1)"
                            class="w-8 h-8 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-600 flex items-center justify-center transition-colors" title="Berikutnya">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
                <a href="{{ route('companies.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1 group">
                    <span>Lihat Radar Kuota</span>
                    <svg class="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>

        <div id="mitra-carousel" class="flex gap-4 overflow-x-auto scroll-smooth snap-x snap-mandatory pb-1 [&::-webkit-scrollbar]:hidden">
            @forelse($recommendedCompanies as $comp)
                @php
                    $remainingQuota = $comp->remaining_quota;
                    $initial = strtoupper(substr(trim(preg_replace('/^(PT|CV|UD)\s+/i', '', $comp->name)), 0, 1)) ?: 'M';
                @endphp
                <a href="{{ route('companies.show', $comp) }}"
                   class="snap-start shrink-0 w-full sm:w-[calc(50%-0.5rem)] lg:w-[calc(33.333%-0.67rem)] p-4 rounded-xl bg-slate-50/40 border border-slate-200/80 hover:border-indigo-300 hover:bg-white hover:shadow-sm transition-all group flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-600/20 font-bold text-sm flex items-center justify-center shrink-0">
                                {{ $initial }}
                            </div>
                            <svg class="w-4 h-4 text-slate-400 group-hover:text-indigo-600 transition-colors shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-sm text-slate-900 mt-3 group-hover:text-indigo-600 transition-colors line-clamp-1">
                            {{ $comp->name }}
                        </h4>
                        <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $comp->field ?? 'Teknologi' }} &bull; {{ $comp->city ?? 'Indonesia' }}</p>
                    </div>
                    <div class="pt-3 mt-3 border-t border-slate-100 flex items-center justify-between gap-2 text-xs font-semibold font-sans tabular-nums">
                        <span class="inline-flex items-center gap-1.5 {{ $remainingQuota > 0 ? 'text-emerald-700' : 'text-rose-700' }} tracking-tight whitespace-nowrap shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full {{ $remainingQuota > 0 ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                            <span>{{ $remainingQuota }} kuota tersedia</span>
                        </span>
                        <span class="text-[11px] font-medium text-slate-400 whitespace-nowrap shrink-0">dari {{ $comp->quota ?? 0 }}</span>
                    </div>
                </a>
            @empty
                <div class="w-full p-6 rounded-xl bg-slate-50 border border-slate-200/70 text-center text-xs text-slate-400">
                    Belum ada instansi mitra yang tersedia.
                </div>
            @endforelse
        </div>
        <script>
            function slideMitra(dir) {
                const el = document.getElementById('mitra-carousel');
                if (!el) return;
                const card = el.querySelector('a');
                const step = card ? (card.offsetWidth + 16) : 320;
                el.scrollBy({ left: dir * step, behavior: 'smooth' });
            }
        </script>
    </div>

    @if(isset($latestApp) && $latestApp && in_array($latestApp->status, ['menunggu', 'diterima']) && isset($myGroup) && $myGroup && $myGroup->leader_id === $user?->id)
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            @if($latestApp->cancel_requested_at)
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold text-amber-800">Permintaan Pembatalan Magang Terkirim</span>
                        <p class="text-xs text-slate-500 mt-0.5">Alasan: {{ $latestApp->cancel_reason }}</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        <span>Menunggu Koordinator</span>
                    </span>
                </div>
            @else
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h4 class="text-xs font-bold text-slate-900">
                            {{ $latestApp->status === 'menunggu' ? 'Instansi Tidak Merespon Lama? Pembatalan Sepihak' : 'Pengunduran Diri / Pembatalan Penempatan' }}
                        </h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            {{ $latestApp->status === 'menunggu' ? 'Ajukan pembatalan sepihak dengan seizin Koordinator agar kelompok bisa mencari instansi baru.' : 'Hanya digunakan jika kelompok membatalkan penempatan magang dengan persetujuan Koordinator.' }}
                        </p>
                    </div>
                    <button type="button" onclick="document.getElementById('cancel-app-form').classList.toggle('hidden')"
                            class="px-3.5 py-2 rounded-xl border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 text-xs font-semibold shrink-0 transition-colors">
                        Ajukan Pembatalan
                    </button>
                </div>
                <form id="cancel-app-form" action="{{ route('applications.request-cancel', $latestApp) }}" method="POST"
                      data-confirm="Kirim permohonan pembatalan magang ke Koordinator?"
                      class="{{ $errors->has('cancel_reason') ? '' : 'hidden' }} mt-4 pt-4 border-t border-slate-100 space-y-3">
                    @csrf
                    <textarea name="cancel_reason" rows="2" required minlength="10" placeholder="Jelaskan alasan pengunduran diri secara resmi (minimal 10 karakter)..."
                              class="w-full rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 px-3.5 py-2 text-xs text-slate-800 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">{{ old('cancel_reason') }}</textarea>
                    @error('cancel_reason')
                        <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-xs transition-colors">
                        Kirim Permohonan Pembatalan
                    </button>
                </form>
            @endif
        </div>
    @endif

    <!-- 5. FOOTER -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-2 text-xs text-slate-400">
        <div>SI-MAGANG &bull; Sistem Informasi Manajemen Magang Mahasiswa</div>
        <div class="tabular-nums">Terakhir diperbarui: {{ now()->translatedFormat('d M Y, H.i') }} WIB</div>
    </div>

</div>
@endsection
