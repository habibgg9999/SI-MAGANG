@extends('layouts.app')

@section('title', 'Dashboard TU')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 space-y-1.5">
            <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z" />
                </svg>
                <span>Admin Tata Usaha (TU)</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Portal Tata Usaha</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Manajemen administrasi berkas magang mahasiswa dan penerbitan Surat Pengantar TU ke CDC.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('tu.documents') }}"
               class="inline-flex items-center gap-1.5 px-3.5 h-10 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold border border-slate-200/80 shadow-2xs transition-all whitespace-nowrap shrink-0">
                <span>Arsip Dokumen</span>
            </a>
            <a href="{{ route('tu.students.export-csv') }}"
               class="inline-flex items-center gap-1.5 px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition-all whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                <span>Ekspor CSV</span>
            </a>
        </div>
    </div>

    {{-- 6 KPI Stat Cards (Palet seragam Indigo/Slate/Emerald/Amber) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Mahasiswa</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $stats['totalMahasiswa'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Dokumen Masuk</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-indigo-600">{{ $stats['totalDokumenMasuk'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Antrean Surat TU</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-amber-600">{{ $stats['dokumenPending'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Instansi</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $stats['totalInstansiAktif'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Surat Pengantar TU Terbit</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-emerald-600">{{ $stats['mahasiswaSuratPengantar'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nilai Lengkap</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $stats['nilaiLengkap'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                </svg>
            </div>
        </div>
    </div>

    {{-- Quick Navigation Strip --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-3">Aksi Cepat Tata Usaha</p>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('tu.students') }}"
               class="inline-flex items-center gap-2 h-10 px-4 rounded-xl text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200/80 transition whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                Daftar Mahasiswa
            </a>
            <a href="{{ route('tu.documents', ['status' => 'verified_koordinator']) }}"
               class="inline-flex items-center gap-2 h-10 px-4 rounded-xl text-xs font-semibold {{ $stats['dokumenPending'] > 0 ? 'text-white bg-amber-600 hover:bg-amber-700 shadow-xs' : 'text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200/80' }} transition whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                </svg>
                <span>Surat Pengantar TU &rarr; CDC</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] font-bold font-sans tabular-nums {{ $stats['dokumenPending'] > 0 ? 'bg-white/20 text-white' : 'bg-amber-200/70 text-amber-900' }}">
                    {{ $stats['dokumenPending'] }}
                </span>
            </a>
            <a href="{{ route('tu.documents') }}"
               class="inline-flex items-center gap-2 h-10 px-4 rounded-xl text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200/80 transition whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                </svg>
                Dokumen Mahasiswa
            </a>
            <a href="{{ route('tu.applications') }}"
               class="inline-flex items-center gap-2 h-10 px-4 rounded-xl text-xs font-semibold text-slate-700 bg-slate-50 hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200/80 transition whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12zm0 3h.008v.008H6.75V15zm0 3h.008v.008H6.75V18z" />
                </svg>
                Pengajuan Magang
            </a>
        </div>
    </div>

    {{-- Antrean Surat Pengantar TU ke CDC --}}
    <div class="bg-white rounded-2xl border {{ $pendingTuDocuments->isNotEmpty() ? 'border-amber-200/90' : 'border-slate-200/80' }} shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-semibold tracking-normal text-slate-900">Antrean Surat Pengantar TU ke CDC</h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold font-sans tabular-nums {{ $pendingTuDocuments->isNotEmpty() ? 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20' : 'bg-slate-100 text-slate-600' }} whitespace-nowrap shrink-0">
                        {{ $stats['dokumenPending'] }} Siap Terbit
                    </span>
                </div>
                <p class="text-xs text-slate-600 mt-0.5">Berkas yang sudah disetujui Koordinator dan menunggu Surat Pengantar TU untuk diteruskan ke CDC.</p>
            </div>
            <a href="{{ route('tu.documents', ['status' => 'verified_koordinator']) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 whitespace-nowrap shrink-0">
                Buka Arsip &amp; Filter &rarr;
            </a>
        </div>

        @if($pendingTuDocuments->isEmpty())
            <div class="px-6 py-5 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div class="space-y-0.5">
                    <p class="font-semibold text-slate-700">Belum ada berkas yang menunggu penerbitan Surat Pengantar TU saat ini.</p>
                    <p class="text-slate-500">Alur sistem: <strong>Mahasiswa Ajukan Berkas</strong> &rarr; <strong>Koordinator Setujui</strong> &rarr; tombol <strong>Terbitkan Surat Pengantar TU &rarr; CDC</strong> aktif di sini, lalu sistem otomatis mengirim notifikasi ke mahasiswa &amp; CDC.</p>
                </div>
                <a href="{{ route('tu.documents') }}"
                   class="inline-flex items-center justify-center px-3.5 h-9 rounded-xl bg-white border border-slate-200 text-slate-700 font-semibold hover:bg-slate-50 transition whitespace-nowrap shrink-0">
                    Lihat Semua Berkas
                </a>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($pendingTuDocuments as $pDoc)
                    @php
                        $pUser = $pDoc->user;
                        $pCompany = $pUser?->currentActiveGroup()?->latestApplication?->company?->name ?? '-';
                    @endphp
                    <div class="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-slate-50/60 transition">
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-sm text-slate-900 break-words">{{ $pUser?->name ?? '-' }}</span>
                                <span class="text-xs font-mono tabular-nums text-slate-500 shrink-0">({{ $pUser?->nim ?? '-' }})</span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 whitespace-nowrap shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                                    <span>Siap Surat TU &rarr; CDC</span>
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 break-words leading-relaxed">
                                Instansi tujuan: <strong class="font-semibold text-slate-800">{{ $pCompany }}</strong>
                                &bull; <span class="font-sans tabular-nums">Diverifikasi Koordinator {{ $pDoc->updated_at->diffForHumans() }}</span>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if($pUser)
                                <a href="{{ route('tu.students.show', $pUser) }}"
                                   class="inline-flex items-center h-9 px-3 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition whitespace-nowrap shrink-0">
                                    Detail
                                </a>
                            @endif
                            <form action="{{ route('tu.documents.issue-cdc-letter', $pDoc) }}" method="POST" class="inline-block">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 h-9 px-4 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition whitespace-nowrap shrink-0">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                                    </svg>
                                    <span>Terbitkan Surat &amp; Kirim ke CDC</span>
                                </button>
                            </form>
                            <details class="relative">
                                <summary class="inline-flex items-center h-9 px-3 rounded-xl text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 ring-1 ring-inset ring-rose-600/20 cursor-pointer list-none select-none transition whitespace-nowrap">
                                    Tolak / Revisi
                                </summary>
                                <form action="{{ route('tu.documents.reject', $pDoc) }}" method="POST"
                                      class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center gap-1.5">
                                    @csrf
                                    <input type="text" name="rejection_note" required minlength="3" placeholder="Alasan revisi TU..."
                                           class="w-40 px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs focus:border-rose-500 focus:outline-none">
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold whitespace-nowrap">Kirim</button>
                                </form>
                            </details>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Two Columns Stacked Full Width: Dokumen Terbaru + Pengajuan Terbaru --}}
    <div class="grid grid-cols-1 gap-6">
        {{-- Dokumen Terbaru --}}
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-semibold tracking-normal text-slate-900">Dokumen Terbaru</h2>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold font-sans tabular-nums bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 whitespace-nowrap shrink-0">
                            {{ $stats['mahasiswaSuratPengantar'] }} Surat Terbit
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 mt-0.5">Daftar berkas mahasiswa terkini beserta tautan pratinjau langsung PDF Surat TU &amp; Surat CDC.</p>
                </div>
                <a href="{{ route('tu.documents') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 whitespace-nowrap shrink-0">Lihat Semua</a>
            </div>

            @if($recentDocuments->isEmpty())
                <div class="py-12 px-6 text-center text-slate-400 space-y-2">
                    <div class="w-10 h-10 mx-auto rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                        </svg>
                    </div>
                    <p class="text-sm font-medium text-slate-600">Belum ada dokumen masuk.</p>
                </div>
            @else
                <div class="overflow-x-auto flex-1">
                    <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                        <thead class="bg-slate-50/80 border-b border-slate-200/80">
                            <tr>
                                <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mahasiswa</th>
                                <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Status</th>
                                <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Waktu</th>
                                <th class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Surat &amp; Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($recentDocuments as $doc)
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-5 py-3.5 min-w-0 max-w-xs">
                                        <p class="font-semibold text-slate-900 text-xs break-words">{{ $doc->user?->name ?? '-' }}</p>
                                        <p class="text-xs font-mono tabular-nums text-slate-500">{{ $doc->user?->nim ?? '-' }}</p>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap shrink-0 {{ $doc->status_badge_class }}">
                                            <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $doc->status_dot_class }}"></span>
                                            <span>{{ $doc->status_label }}</span>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs font-sans tabular-nums text-slate-500 whitespace-nowrap">
                                        {{ $doc->updated_at->diffForHumans() }}
                                    </td>
                                    <td class="px-4 py-3.5 text-right">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            @if($doc->status === 'verified_koordinator' && !$doc->tu_letter_issued_at)
                                                <form action="{{ route('tu.documents.issue-cdc-letter', $doc) }}" method="POST" class="inline-block">
                                                    @csrf
                                                    <button type="submit"
                                                            class="inline-flex items-center gap-1.5 h-8 px-3 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition whitespace-nowrap shrink-0">
                                                        Terbitkan Surat ke CDC
                                                    </button>
                                                </form>
                                            @elseif($doc->status === 'submitted')
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-100 text-slate-500 whitespace-nowrap">
                                                    Menunggu Acc Koordinator
                                                </span>
                                            @endif

                                            @if($doc->tu_letter_issued_at && $doc->tu_letter_path)
                                                <a href="{{ route('tu.documents.download-cdc-letter', $doc) }}"
                                                   target="_blank" rel="noopener noreferrer"
                                                   class="inline-flex items-center gap-1.5 h-8 px-3 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 transition whitespace-nowrap shrink-0">
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                                    </svg>
                                                    Lihat PDF Surat TU
                                                </a>
                                            @endif

                                            @if($doc->status === 'approved_cdc' && $doc->introduction_letter_path)
                                                <a href="{{ route('documents.letter.download', $doc) }}"
                                                   target="_blank" rel="noopener noreferrer"
                                                   class="inline-flex items-center gap-1.5 h-8 px-3 rounded-xl text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/80 transition whitespace-nowrap shrink-0">
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                                    </svg>
                                                    PDF Surat CDC
                                                </a>
                                            @elseif(!$doc->tu_letter_issued_at && $doc->status !== 'verified_koordinator' && $doc->status !== 'submitted' && $doc->user)
                                                <a href="{{ route('tu.students.show', $doc->user) }}"
                                                   class="inline-flex items-center h-8 px-3 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition whitespace-nowrap shrink-0">
                                                    Detail
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Pengajuan Terbaru --}}
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-base font-semibold tracking-normal text-slate-900">Pengajuan Terbaru</h2>
                    <p class="text-xs text-slate-600">10 pengajuan magang kelompok terkini</p>
                </div>
                <a href="{{ route('tu.applications') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 whitespace-nowrap shrink-0">Lihat Semua</a>
            </div>

            @if($recentApplications->isEmpty())
                <div class="py-12 px-6 text-center text-slate-400 space-y-2">
                    <div class="w-10 h-10 mx-auto rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z" />
                        </svg>
                    </div>
                    <p class="text-sm font-medium text-slate-600">Belum ada pengajuan masuk.</p>
                </div>
            @else
                <div class="overflow-x-auto flex-1">
                    <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                        <thead class="bg-slate-50/80 border-b border-slate-200/80">
                            <tr>
                                <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Ketua / Kelompok</th>
                                <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Instansi</th>
                                <th class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($recentApplications as $app)
                                @php
                                    $appBadge = match($app->status) {
                                        'menunggu'   => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
                                        'diterima'   => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                                        'ditolak'    => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
                                        'selesai'    => 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20',
                                        default      => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-300/60',
                                    };
                                    $appDot = match($app->status) {
                                        'menunggu'   => 'bg-amber-500',
                                        'diterima'   => 'bg-emerald-500',
                                        'ditolak'    => 'bg-rose-500',
                                        'selesai'    => 'bg-indigo-500',
                                        default      => 'bg-slate-400',
                                    };
                                    $appLabel = match($app->status) {
                                        'menunggu'   => 'Menunggu',
                                        'diterima'   => 'Diterima',
                                        'ditolak'    => 'Ditolak',
                                        'dibatalkan' => 'Dibatalkan',
                                        'selesai'    => 'Selesai',
                                        default      => ucfirst($app->status),
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-5 py-3.5 min-w-0 max-w-xs">
                                        <p class="font-semibold text-slate-900 text-xs break-words">{{ $app->group?->leader?->name ?? '-' }}</p>
                                        <p class="text-xs text-slate-500 break-words">{{ $app->group?->name ?? '-' }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-slate-700 min-w-0 max-w-xs break-words">{{ $app->company?->name ?? '-' }}</td>
                                    <td class="px-5 py-3.5 text-right">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap shrink-0 {{ $appBadge }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $appDot }}"></span>
                                            {{ $appLabel }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
