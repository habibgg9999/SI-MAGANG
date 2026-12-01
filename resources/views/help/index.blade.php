@extends('layouts.app')

@section('title', 'Pusat Bantuan & Panduan — SIMAGANG')

@section('content')
<div class="px-6 sm:px-8 pt-6 pb-12 space-y-6 max-w-5xl">

    <div>
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600">
            Dokumentasi & Panduan
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
            Pusat Bantuan SI-MAGANG
        </h1>
        <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">
            Alur resmi pelaksanaan magang, ketentuan akademik, dan panduan penggunaan portal untuk setiap peran.
        </p>
    </div>

    {{-- Alur Magang --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4">
        <h2 class="text-base font-bold text-slate-900">Alur Program Magang</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                <span class="inline-block px-2 py-0.5 rounded-md font-bold bg-indigo-50 text-indigo-700">1. Pra-Magang</span>
                <p class="font-bold text-slate-900">Berkas & Kelompok</p>
                <p class="text-slate-500 leading-relaxed">Unggah 4 berkas wajib (KRS, CV, Proposal, UKT), bentuk kelompok, dan dapatkan Surat Pengantar dari CDC.</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                <span class="inline-block px-2 py-0.5 rounded-md font-bold bg-indigo-50 text-indigo-700">2. Penempatan</span>
                <p class="font-bold text-slate-900">Lamaran & LOA</p>
                <p class="text-slate-500 leading-relaxed">Ajukan magang lewat Radar Kuota, unggah LOA beserta data Mentor Industri, dan tunggu plotting DPL oleh Koordinator.</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                <span class="inline-block px-2 py-0.5 rounded-md font-bold bg-indigo-50 text-indigo-700">3. Pelaksanaan</span>
                <p class="font-bold text-slate-900">E-Logbook Harian</p>
                <p class="text-slate-500 leading-relaxed">Catat aktivitas harian di menu E-Logbook agar dikonfirmasi oleh Mentor Industri secara berkala.</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5">
                <span class="inline-block px-2 py-0.5 rounded-md font-bold bg-indigo-50 text-indigo-700">4. Akhir & Nilai</span>
                <p class="font-bold text-slate-900">Laporan & Sidang</p>
                <p class="text-slate-500 leading-relaxed">Unggah Laporan Akhir, daftar sidang setelah disetujui, lalu unduh Transkrip Nilai (50% Mentor + 50% DPL).</p>
            </div>
        </div>
    </div>

    {{-- Panduan Peran --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-2">
            <h3 class="text-sm font-bold text-slate-900">Panduan Mahasiswa</h3>
            <ul class="text-xs text-slate-600 space-y-1.5 list-disc pl-4 leading-relaxed">
                <li>Pastikan memenuhi syarat minimal semester dan SKS pada periode aktif.</li>
                <li>Gunakan menu <strong>Usulan Instansi</strong> jika perusahaan tujuan belum ada di Radar Kuota.</li>
                <li>Gunakan menu <strong>Pengaduan Darurat</strong> secara rahasia jika terjadi kendala serius di lapangan.</li>
            </ul>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-2">
            <h3 class="text-sm font-bold text-slate-900">Panduan Mentor Industri & DPL</h3>
            <ul class="text-xs text-slate-600 space-y-1.5 list-disc pl-4 leading-relaxed">
                <li><strong>Mentor Industri</strong>: Konfirmasi logbook harian mahasiswa (bisa sekaligus via <em>Konfirmasi Semua</em>) dan berikan nilai kinerja lapangan.</li>
                <li><strong>DPL</strong>: Unduh Surat Tugas DPL, tinjau Laporan Akhir mahasiswa, dan input nilai bimbingan & sidang.</li>
                <li>Nilai yang sudah disimpan akan terkunci otomatis untuk menjaga integritas penilaian.</li>
            </ul>
        </div>
    </div>

</div>
@endsection
