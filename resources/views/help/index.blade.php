@extends('layouts.app')

@section('title', 'Pusat Bantuan & Panduan')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                Dokumentasi &amp; Panduan
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                Pusat Bantuan SI-MAGANG
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Alur resmi pelaksanaan magang, ketentuan akademik, dan panduan penggunaan portal untuk setiap peran.
            </p>
        </div>
        <a href="{{ auth()->check() ? route('dashboard') : route('home') }}"
           class="inline-flex items-center gap-1.5 px-3.5 h-10 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-2xs transition-colors whitespace-nowrap shrink-0">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>{{ auth()->check() ? 'Kembali ke Ringkasan' : 'Kembali ke Radar Kuota' }}</span>
        </a>
    </div>

    {{-- Alur Magang --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
        <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-600/20 flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <h2 class="text-base font-semibold tracking-normal text-slate-900">Alur Program Magang</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/80 space-y-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 tabular-nums whitespace-nowrap">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                    <span>1. Pra-Magang</span>
                </span>
                <p class="font-bold text-slate-900 text-sm">Berkas &amp; Kelompok</p>
                <p class="text-slate-600 leading-relaxed">Unggah berkas wajib (KRS, CV, Bukti UKT, Proposal), bentuk kelompok, lalu terima Surat Permohonan Magang (CDC).</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/80 space-y-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 tabular-nums whitespace-nowrap">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                    <span>2. Penempatan</span>
                </span>
                <p class="font-bold text-slate-900 text-sm">Lamaran &amp; LoA (Surat Diterima)</p>
                <p class="text-slate-600 leading-relaxed">Ajukan magang lewat Radar Kuota, unggah LoA (Surat Diterima) beserta data Pembimbing Lapangan (Mentor Industri), dan tunggu plotting DPL oleh Koordinator Magang Program Studi.</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/80 space-y-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 tabular-nums whitespace-nowrap">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                    <span>3. Pelaksanaan</span>
                </span>
                <p class="font-bold text-slate-900 text-sm">E-Logbook Harian</p>
                <p class="text-slate-600 leading-relaxed">Catat aktivitas harian di menu E-Logbook agar dikonfirmasi oleh Pembimbing Lapangan (Mentor Industri) secara berkala.</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/80 space-y-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 tabular-nums whitespace-nowrap">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>4. Akhir &amp; Nilai</span>
                </span>
                <p class="font-bold text-slate-900 text-sm">Laporan &amp; Sidang</p>
                <p class="text-slate-600 leading-relaxed">Unggah Laporan Akhir, daftar sidang setelah disetujui, lalu unduh Transkrip Nilai (<span class="font-sans font-semibold tabular-nums text-slate-800">50% Mentor + 50% DPL</span>).</p>
            </div>
        </div>
    </div>

    {{-- Panduan Peran --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-3">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-600/20 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
                <h3 class="text-base font-semibold tracking-normal text-slate-900">Panduan Mahasiswa</h3>
            </div>
            <ul class="text-xs text-slate-600 space-y-2 list-disc pl-4 leading-relaxed">
                <li>Pastikan memenuhi syarat minimal Semester 5 pada profil akademik (tanpa syarat SKS).</li>
                <li>Gunakan menu <strong class="text-slate-800">Usulan Instansi</strong> jika perusahaan tujuan belum ada di Radar Kuota.</li>
                <li>Gunakan menu <strong class="text-slate-800">Pengaduan Darurat</strong> secara rahasia jika terjadi kendala serius di lapangan.</li>
            </ul>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-3">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-600/20 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h3 class="text-base font-semibold tracking-normal text-slate-900">Panduan Mentor Industri &amp; DPL</h3>
            </div>
            <ul class="text-xs text-slate-600 space-y-2 list-disc pl-4 leading-relaxed">
                <li><strong class="text-slate-800">Pembimbing Lapangan (Mentor Industri)</strong>: Konfirmasi logbook harian mahasiswa (atau gunakan <em>Konfirmasi Semua</em>), tinjau laporan akhir, dan berikan nilai kinerja lapangan.</li>
                <li><strong class="text-slate-800">Dosen Pembimbing Lapangan (DPL)</strong>: Pantau kehadiran harian bulanan &amp; kelola sesi Bimbingan DPL mahasiswa, tinjau Laporan Akhir individu, serta input nilai bimbingan &amp; sidang secara independen.</li>
                <li>Nilai yang sudah disimpan terkunci otomatis untuk menjaga integritas penilaian akademik.</li>
            </ul>
        </div>
    </div>

</div>
@endsection
