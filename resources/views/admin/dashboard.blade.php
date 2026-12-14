@extends('layouts.app')

@section('title', 'Panel Koordinator - Monitoring Magang')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <!-- 1. HEADER SECTION -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                Dashboard Koordinator Magang
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                Pantau penempatan dan kelola mitra.
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Statistik keseluruhan mahasiswa, verifikasi berkas, LoA (Surat Diterima) mitra, dan kuota penempatan Koordinator Magang Program Studi.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('admin.export.csv') }}"
               class="inline-flex items-center gap-1.5 px-3.5 h-10 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold border border-slate-200/80 shadow-2xs transition-all whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                <span>Unduh Rekap CSV</span>
            </a>

            <a href="{{ route('admin.plotting-dpl.index') }}"
               class="inline-flex items-center gap-1.5 px-3.5 h-10 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold border border-slate-200/80 shadow-2xs transition-all whitespace-nowrap shrink-0">
                <span>Plotting DPL</span>
            </a>

            <a href="{{ route('admin.requests.index') }}"
               class="inline-flex items-center gap-1.5 px-3.5 h-10 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold border border-slate-200/80 shadow-2xs transition-all whitespace-nowrap shrink-0">
                <span>Tinjau Usulan</span>
                @if($pendingRequestsCount > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[11px] font-semibold font-sans tabular-nums bg-rose-600 text-white">
                        {{ $pendingRequestsCount }}
                    </span>
                @endif
            </a>

            <a href="{{ route('admin.companies.index') }}"
               class="inline-flex items-center gap-1.5 px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all whitespace-nowrap shrink-0">
                <span>Kelola Mitra</span>
            </a>
        </div>
    </div>

    <!-- QUICK MODULE LINKS -->
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="{{ route('admin.evaluations.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200/80 text-slate-600 hover:text-indigo-700 hover:border-indigo-200 font-semibold shadow-2xs transition-colors whitespace-nowrap shrink-0">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            <span>Rekap Nilai Prodi</span>
        </a>
        <a href="{{ route('admin.defenses.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200/80 text-slate-600 hover:text-indigo-700 hover:border-indigo-200 font-semibold shadow-2xs transition-colors whitespace-nowrap shrink-0">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <span>Penjadwalan Sidang</span>
        </a>
        <a href="{{ route('admin.emergencies.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200/80 text-rose-600 hover:bg-rose-50 hover:border-rose-200 font-semibold shadow-2xs transition-colors whitespace-nowrap shrink-0">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <span>Laporan Darurat</span>
        </a>
    </div>

    <!-- 2. STATS COUNTER CARDS (4 COLS) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-3">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 block">Total Mahasiswa</span>
            <div class="flex items-baseline justify-between gap-2">
                <span class="text-2xl font-bold text-slate-900 font-sans tabular-nums tracking-tight">{{ $totalStudents }}</span>
                <span class="text-xs text-slate-500 font-medium">Mahasiswa</span>
            </div>
            <p class="text-[11px] text-slate-500 pt-2 border-t border-slate-100">
                Aktif terdaftar magang
            </p>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-3">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600 block">Sudah Diterima</span>
            <div class="flex items-baseline justify-between gap-2 font-sans tabular-nums tracking-tight">
                <span class="text-2xl font-bold text-emerald-700">{{ $placedStudents }}</span>
                <span class="text-xs text-emerald-700 font-semibold">{{ $placementPercentage }}%</span>
            </div>
            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full bg-emerald-500 rounded-full" style="width: {{ min(100, $placementPercentage) }}%"></div>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-3">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-600 block">Belum Penempatan</span>
            <div class="flex items-baseline justify-between gap-2 font-sans tabular-nums tracking-tight">
                <span class="text-2xl font-bold text-amber-600">{{ $unplacedStudents }}</span>
                <span class="text-xs text-amber-700 font-semibold">{{ $totalStudents > 0 ? round(($unplacedStudents / $totalStudents) * 100, 1) : 0 }}%</span>
            </div>
            <p class="text-[11px] text-slate-500 pt-2 border-t border-slate-100">
                Proses pengajuan / pencarian tim
            </p>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-3">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600 block">Total Kelompok</span>
            <div class="flex items-baseline justify-between gap-2 font-sans tabular-nums tracking-tight">
                <span class="text-2xl font-bold text-slate-900">{{ $totalGroups }}</span>
                <span class="text-xs text-slate-500 font-medium">Kelompok</span>
            </div>
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100 text-[11px] font-sans tabular-nums">
                <span class="text-emerald-700 font-semibold">{{ $placedGroups }} diterima</span>
                <span class="text-slate-300">&bull;</span>
                <span class="text-amber-700 font-semibold">{{ $pendingGroups }} menunggu</span>
            </div>
        </div>
    </div>

    <!-- 2.5 VERIFIKASI BERKAS MAHASISWA -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
            <div class="min-w-0">
                <h3 class="font-semibold text-slate-900 text-base tracking-normal">Verifikasi Berkas Mahasiswa</h3>
                <p class="text-xs text-slate-600 mt-0.5">Tinjau proposal &amp; berkas awal mahasiswa sebelum diteruskan ke Admin TU &amp; CDC.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 font-sans tabular-nums whitespace-nowrap shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                <span>{{ ($pendingDocuments ?? collect())->count() }} Menunggu</span>
            </span>
        </div>

        @if(isset($pendingDocuments) && $pendingDocuments->isNotEmpty())
            <div class="divide-y divide-slate-100">
                @foreach($pendingDocuments as $doc)
                    @php
                        $docGroup = $doc->user?->currentActiveGroup();
                        $docCompany = $docGroup?->latestApplication?->company;
                    @endphp
                    <div class="py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="space-y-2 min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-sm text-slate-900 break-words">{{ $docGroup ? $docGroup->name : ($doc->user?->name ?? 'Mahasiswa') }}</span>
                                @if($docGroup)
                                    <span class="text-xs text-slate-500 font-sans tabular-nums">&bull; Ketua: {{ $doc->user?->name ?? '-' }} (<span class="font-mono">{{ $doc->user?->nim ?? '-' }}</span>)</span>
                                @else
                                    <span class="text-xs text-slate-400 font-mono tabular-nums">({{ $doc->user?->nim ?? '-' }})</span>
                                @endif
                                @if($docCompany)
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 max-w-full break-words">
                                        {{ $docCompany->name }}
                                    </span>
                                @endif
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 whitespace-nowrap shrink-0">
                                    {{ $doc->status_label }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 text-xs">
                                @if($doc->proposal_file)
                                    <a href="{{ route('documents.file.download', [$doc, 'proposal_file']) }}" target="_blank" class="inline-flex items-center gap-1 text-indigo-600 hover:text-indigo-700 font-semibold">
                                        <span>Lihat Proposal</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                                    </a>
                                @else
                                    <span class="text-slate-400">Proposal belum diunggah</span>
                                @endif
                                @if(!$docGroup && $doc->krs_file)
                                    <a href="{{ route('documents.file.download', [$doc, 'krs_file']) }}" target="_blank" class="text-slate-600 hover:text-indigo-600 font-semibold">
                                        KRS &rarr;
                                    </a>
                                @endif
                                @if(!$docGroup && $doc->ukt_proof_file)
                                    <a href="{{ route('documents.file.download', [$doc, 'ukt_proof_file']) }}" target="_blank" class="text-slate-600 hover:text-indigo-600 font-semibold">
                                        Bukti UKT &rarr;
                                    </a>
                                @endif
                            </div>

                            @if($docGroup && $docGroup->activeMembers->isNotEmpty())
                                <div class="space-y-1.5 pt-2 border-t border-slate-100">
                                    <span class="text-[11px] font-semibold text-slate-500 block">Berkas Anggota Kelompok (CV, KRS &amp; Bukti UKT):</span>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($docGroup->activeMembers as $gm)
                                            @php
                                                $mUser = $gm->user;
                                                $mDoc = $mUser?->initialDocument;
                                            @endphp
                                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50/70 border border-slate-200/80 text-[11px]">
                                                <span class="font-semibold text-slate-700">{{ Str::before($mUser?->name ?? 'Anggota', ' ') }}:</span>
                                                @if($mDoc && $mDoc->cv_file)
                                                    <a href="{{ route('documents.file.download', [$mDoc, 'cv_file']) }}" target="_blank" class="text-indigo-600 hover:underline font-semibold">CV</a>
                                                @else
                                                    <span class="text-slate-400">CV(-)</span>
                                                @endif
                                                <span class="text-slate-300">&bull;</span>
                                                @if($mDoc && $mDoc->krs_file)
                                                    <a href="{{ route('documents.file.download', [$mDoc, 'krs_file']) }}" target="_blank" class="text-emerald-600 hover:underline font-semibold">KRS</a>
                                                @else
                                                    <span class="text-slate-400">KRS(-)</span>
                                                @endif
                                                <span class="text-slate-300">&bull;</span>
                                                @if($mDoc && $mDoc->ukt_proof_file)
                                                    <a href="{{ route('documents.file.download', [$mDoc, 'ukt_proof_file']) }}" target="_blank" class="text-amber-600 hover:underline font-semibold">UKT</a>
                                                @else
                                                    <span class="text-slate-400">UKT(-)</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @elseif($doc->cv_file)
                                <a href="{{ route('documents.file.download', [$doc, 'cv_file']) }}" target="_blank" class="text-xs text-indigo-600 hover:underline font-semibold inline-block">
                                    Lihat CV &rarr;
                                </a>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <form action="{{ route('admin.documents.verify', $doc) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition-colors">
                                    Setujui
                                </button>
                            </form>
                            <form action="{{ route('admin.documents.reject', $doc) }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                                @csrf
                                <input type="text" name="rejection_note" placeholder="Alasan revisi..." required
                                       class="w-36 px-2.5 py-1.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-xs focus:border-rose-500 focus:ring-4 focus:ring-rose-500/15 focus:outline-none">
                                <button type="submit" class="px-3 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 ring-1 ring-inset ring-rose-600/20 text-xs font-semibold transition-colors">
                                    Tolak / Revisi
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-6 rounded-xl bg-slate-50/70 border border-slate-200/70 text-center text-xs text-slate-400">
                Tidak ada berkas mahasiswa yang menunggu verifikasi saat ini.
            </div>
        @endif
    </div>

    <!-- 3. PERMINTAAN PEMBATALAN, LoA & TERTUNDA > 14 HARI -->
    @if(isset($cancelRequests) && $cancelRequests->isNotEmpty())
        <div class="bg-amber-50/70 ring-1 ring-inset ring-amber-600/20 rounded-2xl p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-amber-900 text-xs font-bold tabular-nums">Permintaan Pembatalan Magang ({{ $cancelRequests->count() }})</span>
                <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-800 bg-amber-100 px-2.5 py-0.5 rounded-full">Menunggu Persetujuan</span>
            </div>
            <div class="divide-y divide-amber-200/60 bg-white rounded-xl p-2 border border-amber-200/70 text-xs">
                @foreach($cancelRequests as $creq)
                    <div class="py-2.5 px-3 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                        <div class="min-w-0 flex-1">
                            <span class="font-bold text-slate-900">{{ $creq->group?->name }}</span>
                            <span class="text-slate-300 mx-1">&bull;</span>
                            <span class="text-slate-600">{{ $creq->company?->name }}</span>
                            <p class="text-[11px] text-slate-500 mt-0.5">Alasan: {{ $creq->cancel_reason }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <form action="{{ route('admin.applications.approve-cancel', $creq) }}" method="POST" onsubmit="return confirm('Setujui pembatalan magang kelompok ini?')">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-2xs transition-colors whitespace-nowrap">
                                    Setujui Pembatalan
                                </button>
                            </form>
                            <details class="relative">
                                <summary class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 ring-1 ring-inset ring-rose-600/20 text-xs font-semibold cursor-pointer list-none select-none transition-colors whitespace-nowrap">
                                    Tolak
                                </summary>
                                <form action="{{ route('admin.applications.reject-cancel', $creq) }}" method="POST"
                                      class="mt-2 flex items-center gap-1.5">
                                    @csrf
                                    <input type="text" name="rejection_note" placeholder="Catatan penolakan..." class="w-40 px-2.5 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-xs focus:border-rose-500 focus:outline-none">
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold whitespace-nowrap">Kirim</button>
                                </form>
                            </details>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if(isset($pendingLoas) && $pendingLoas->isNotEmpty())
        <div class="bg-white rounded-2xl border border-indigo-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-semibold tracking-normal text-slate-900">Verifikasi LoA (Surat Diterima) &amp; Aktivasi Mentor Industri</h3>
                    <p class="text-xs text-slate-600 mt-0.5">Mahasiswa telah mengunggah LoA (Surat Diterima) dari instansi. Setujui untuk mengaktifkan penempatan dan akun Pembimbing Lapangan (Mentor Industri).</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 font-sans tabular-nums whitespace-nowrap shrink-0">
                    {{ $pendingLoas->count() }} Menunggu
                </span>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach($pendingLoas as $loaApp)
                    <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div class="space-y-1 min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap min-w-0">
                                <span class="font-semibold text-sm text-slate-900 break-words">{{ $loaApp->group?->name }}</span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="font-semibold text-indigo-700 break-words">{{ $loaApp->company?->name }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 whitespace-nowrap shrink-0">
                                    {{ ucfirst($loaApp->status) }}
                                </span>
                            </div>
                            <a href="{{ route('applications.loa.download', $loaApp) }}" target="_blank" class="text-indigo-600 hover:underline font-semibold inline-block">
                                Lihat Berkas LoA &rarr;
                            </a>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <form action="{{ route('admin.applications.approve-loa', $loaApp) }}" method="POST" onsubmit="return confirm('Setujui LoA (Surat Diterima) ini?')" class="shrink-0">
                                @csrf
                                <button type="submit" class="px-4 h-9 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition-colors whitespace-nowrap shrink-0">
                                    {{ str_contains($loaApp->notes ?? '', '[MENTOR_DATA]') ? 'Setujui LoA & Buat Akun Mentor' : 'Setujui LoA' }}
                                </button>
                            </form>
                            @if($loaApp->status === 'menunggu')
                                <details class="text-right">
                                    <summary class="inline-flex items-center px-3 h-9 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 ring-1 ring-inset ring-rose-600/20 text-xs font-semibold cursor-pointer list-none select-none transition-colors whitespace-nowrap">
                                        Tolak LoA
                                    </summary>
                                    <form action="{{ route('admin.applications.reject-loa', $loaApp) }}" method="POST"
                                          class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center gap-1.5">
                                        @csrf
                                        <input type="text" name="rejection_note" required minlength="3" placeholder="Alasan tolak LoA..."
                                               class="w-40 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs focus:border-rose-500 focus:outline-none">
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold whitespace-nowrap">Kirim</button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if($hangingApplications->isNotEmpty())
        <div class="bg-rose-50/70 ring-1 ring-inset ring-rose-600/20 rounded-2xl p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2 text-rose-800 text-xs font-bold tabular-nums">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    <span>Perhatian: {{ $hangingApplications->count() }} Pengajuan Tertunda > 14 Hari</span>
                </div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-rose-700 bg-rose-100 px-2.5 py-0.5 rounded-full whitespace-nowrap shrink-0">
                    Perlu Tindakan Segera
                </span>
            </div>
            <p class="text-xs text-rose-800/90">
                Kelompok berikut telah mengajukan magang lebih dari 14 hari tanpa kepastian respon dari instansi terkait.
            </p>

            <div class="divide-y divide-rose-200/60 bg-white rounded-xl p-2 border border-rose-200/70 text-xs">
                @foreach($hangingApplications as $app)
                    <div class="py-2.5 px-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-slate-900 break-words">{{ $app->group?->name ?? 'Kelompok' }}</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 font-sans tabular-nums whitespace-nowrap shrink-0">{{ (int) $app->applied_at?->diffInDays(now()) }} Hari Lalu</span>
                            </div>
                            <p class="text-[11px] text-slate-600 break-words">{{ $app->company?->name ?? '-' }}</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @if($app->group)
                                <a href="{{ route('groups.show', $app->group) }}" class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 whitespace-nowrap shrink-0">
                                    Detail Tim
                                </a>
                            @endif
                            @php
                                $cp = preg_replace('/[^0-9]/', '', (string) ($app->company?->contact_phone ?? ''));
                                if (str_starts_with($cp, '0')) { $cp = '62' . substr($cp, 1); }
                            @endphp
                            @if($cp !== '')
                                <a href="https://wa.me/{{ $cp }}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[11px] font-semibold hover:bg-emerald-700 whitespace-nowrap shrink-0">
                                    Hubungi PIC
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 4. PERSEBARAN MAHASISWA PER INSTANSI TABEL -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-1">
            <div class="min-w-0">
                <h3 class="font-semibold text-slate-900 text-base tracking-normal">Persebaran mahasiswa per mitra</h3>
                <p class="text-xs text-slate-600 mt-0.5">Monitoring kuota resmi, mahasiswa diterima, dan tingkat utilisasi mitra.</p>
            </div>
            <span class="text-xs text-slate-500 font-medium font-sans tabular-nums whitespace-nowrap shrink-0">
                {{ $companyDistribution->count() }} mitra aktif
            </span>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200/80">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-3 px-3 whitespace-nowrap">Mitra / Instansi</th>
                        <th class="py-3 px-2.5 whitespace-nowrap">Tipe</th>
                        <th class="py-3 px-2.5 text-center whitespace-nowrap">Status</th>
                        <th class="py-3 px-2 text-center whitespace-nowrap">Kuota</th>
                        <th class="py-3 px-2 text-center whitespace-nowrap">Terisi</th>
                        <th class="py-3 px-2 text-center whitespace-nowrap">Sisa</th>
                        <th class="py-3 px-2.5 w-32 whitespace-nowrap">Utilisasi</th>
                        <th class="py-3 px-3 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($companyDistribution as $comp)
                        @php
                            $quotaPercentage = $comp->quota_percentage;
                            $status = $comp->quota_status;
                            $level = $status['level'] ?? 'green';
                            $remaining = max(0, $comp->quota - $comp->accepted_members_count);
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 min-w-0 max-w-xs">
                                <a href="{{ route('companies.show', $comp) }}" class="font-semibold text-slate-900 hover:text-indigo-600 transition-colors break-words">
                                    {{ $comp->name }}
                                </a>
                                <p class="text-[11px] text-slate-500 mt-0.5 break-words">
                                    {{ $comp->city ?? 'Indonesia' }} &bull; {{ $comp->field ?? 'Sistem informasi' }}
                                </p>
                            </td>
                            <td class="py-3.5 px-3">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200 whitespace-nowrap shrink-0">
                                    {{ ucfirst($comp->type) }}
                                </span>
                            </td>
                            <td class="py-3.5 px-3 text-center">
                                @if($level === 'green')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Tersedia</span>
                                    </span>
                                @elseif($level === 'yellow')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Terbatas</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        <span>Penuh</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-3 text-center font-bold text-slate-800 tabular-nums">{{ $comp->quota }}</td>
                            <td class="py-3.5 px-3 text-center font-bold text-emerald-700 tabular-nums">{{ $comp->accepted_members_count }}</td>
                            <td class="py-3.5 px-3 text-center font-bold text-slate-600 tabular-nums">{{ $remaining }}</td>
                            <td class="py-3.5 px-3">
                                <div class="flex items-center justify-between text-[11px] text-slate-500 mb-1 tabular-nums">
                                    <span>{{ $quotaPercentage }}%</span>
                                    <span>{{ $comp->accepted_members_count }}/{{ $comp->quota }}</span>
                                </div>
                                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full {{ $level === 'green' ? 'bg-indigo-600' : ($level === 'yellow' ? 'bg-amber-500' : 'bg-rose-500') }}"
                                         style="width: {{ min(100, $quotaPercentage) }}%"></div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('admin.companies.edit', $comp) }}"
                                   class="inline-flex items-center px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-50 hover:border-indigo-300 shadow-2xs transition-colors whitespace-nowrap">
                                    Edit kuota
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-slate-400">Belum ada data mitra aktif.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 5. FOOTER -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-2 text-xs text-slate-400">
        <div>Panel Koordinator Magang &bull; SI-MAGANG</div>
        <div class="tabular-nums">{{ now()->translatedFormat('d M Y • H.i') }} WIB</div>
    </div>

</div>
@endsection
