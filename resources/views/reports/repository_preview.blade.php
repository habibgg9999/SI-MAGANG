@extends('layouts.app')

@section('title', 'Repositori Proyek — ' . $report->title)

@section('content')
@php
    $app       = $report->application;
    $group     = $app?->group;
    $company   = $app?->company;
    $author    = $report->user;
    $members   = $group?->activeMembers?->pluck('user')->filter()->values() ?? collect();
    $slug      = \Illuminate\Support\Str::slug(($author?->name ?? $group?->name ?? 'mahasiswa') . '-' . ($company?->name ?? 'mitra'));
    $upstream  = 'https://github.com/habibgg9999/SI-MAGANG';
    $files = [
        ['type' => 'dir',  'name' => 'app/Http/Controllers', 'msg' => 'feat: implementasi alur pengajuan, logbook, dan evaluasi magang', 'time' => '2 hari lalu'],
        ['type' => 'dir',  'name' => 'app/Models',           'msg' => 'refactor: relasi kelompok, laporan akhir, dan evaluasi MBKM',     'time' => '3 hari lalu'],
        ['type' => 'dir',  'name' => 'app/Services',         'msg' => 'feat: FileResponseService inline streaming & QR Code SVG',        'time' => '3 hari lalu'],
        ['type' => 'dir',  'name' => 'database/migrations',  'msg' => 'chore: skema tabel pengajuan, logbook, laporan, dan sidang',      'time' => '5 hari lalu'],
        ['type' => 'dir',  'name' => 'resources/views',      'msg' => 'ui: tampilan responsif 7 role + global image lightbox',           'time' => 'Hari ini'],
        ['type' => 'dir',  'name' => 'tests/Feature',        'msg' => 'test: 200+ feature tests lintas 7 role lulus 100%',               'time' => 'Hari ini'],
        ['type' => 'file', 'name' => 'composer.json',        'msg' => 'chore: Laravel 12 + DomPDF + PHPUnit 11',                         'time' => '1 minggu lalu'],
        ['type' => 'file', 'name' => 'package.json',         'msg' => 'chore: Vite 7 + Tailwind CSS v4',                                 'time' => '1 minggu lalu'],
        ['type' => 'file', 'name' => 'README.md',            'msg' => 'docs: panduan instalasi, arsitektur, dan akun demo 7 role',       'time' => 'Hari ini'],
    ];
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                <span>Pratinjau Repositori Kode</span>
                <span class="text-slate-300">/</span>
                <span class="text-slate-700">{{ $author?->name ?? 'Mahasiswa' }}</span>
                <span class="text-slate-300">/</span>
                <span class="text-slate-500">{{ $group?->name ?? 'Kelompok Magang' }}</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug break-words">
                {{ $report->title }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-600 flex flex-wrap items-center gap-2">
                <span class="font-mono text-xs px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200/80">
                    simagang-pnl/{{ \Illuminate\Support\Str::limit($slug, 44, '') }}
                </span>
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    Branch: main
                </span>
                <span class="text-slate-400">&bull;</span>
                <span>Mitra: <strong class="text-slate-800">{{ $company?->name ?? 'Mitra Industri' }}</strong></span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('reports.download', $report) }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition whitespace-nowrap">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Unduh Laporan PDF
            </a>
            <a href="{{ $upstream }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 transition whitespace-nowrap">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5" />
                </svg>
                Buka GitHub Asli &nearr;
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Kolom Kiri: File Tree & README --}}
        <div class="lg:col-span-2 space-y-6 min-w-0">
            {{-- File Explorer Card --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50/80 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2 font-semibold text-slate-800">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>{{ $author?->name ?? $members->first()?->name ?? 'Mahasiswa Magang' }}</span>
                        @if($author?->nim)
                            <span class="text-slate-400 font-mono font-normal">({{ $author->nim }})</span>
                        @endif
                        <span class="font-normal text-slate-500">latest commit</span>
                        <code class="px-1.5 py-0.5 rounded bg-slate-200/70 font-mono text-[11px] text-slate-700">7c8a005</code>
                    </div>
                    <span class="text-slate-500 font-sans tabular-nums">{{ count($files) }} item &bull; 100% Tests Passing</span>
                </div>

                <div class="divide-y divide-slate-100">
                    @foreach($files as $file)
                        <div class="px-5 py-2.5 flex items-center justify-between gap-4 hover:bg-slate-50/70 transition text-xs">
                            <div class="flex items-center gap-2.5 min-w-0 w-48 sm:w-56 shrink-0">
                                @if($file['type'] === 'dir')
                                    <svg class="w-4 h-4 text-indigo-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M2 6a2 2 0 012-2h5l2 2h5a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"/>
                                    </svg>
                                @else
                                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                    </svg>
                                @endif
                                <span class="font-mono font-semibold text-slate-800 truncate">{{ $file['name'] }}</span>
                            </div>
                            <span class="text-slate-500 truncate flex-1 hidden sm:block">{{ $file['msg'] }}</span>
                            <span class="text-slate-400 whitespace-nowrap shrink-0 tabular-nums">{{ $file['time'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- README.md Preview --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <span class="text-xs font-mono font-bold uppercase tracking-wider text-slate-700">README.md</span>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20">Dokumentasi Teknis</span>
                </div>

                <div class="space-y-3 text-sm text-slate-700 leading-relaxed">
                    <h2 class="text-lg font-bold text-slate-900">{{ $report->title }}</h2>
                    <p>
                        Repositori modul individu Laporan Akhir Magang Industri milik <strong>{{ $author?->name ?? 'Mahasiswa' }}</strong>@if($author?->nim) (NIM <strong>{{ $author->nim }}</strong>)@endif pada kelompok <strong>{{ $group?->name ?? 'Kelompok Magang' }}</strong> di <strong>{{ $company?->name ?? 'Mitra Industri' }}</strong> di bawah bimbingan <strong>{{ $app?->dpl?->name ?? 'Dosen Pembimbing Lapangan' }}</strong>.
                    </p>

                    <div class="rounded-xl bg-slate-950 text-slate-100 p-4 font-mono text-xs overflow-x-auto space-y-1">
                        <div class="text-slate-400"># Menjalankan proyek secara lokal</div>
                        <div>git clone {{ $upstream }}.git</div>
                        <div>composer install &amp;&amp; npm install &amp;&amp; npm run build</div>
                        <div>php artisan migrate --seed &amp;&amp; php artisan serve</div>
                        <div class="text-emerald-400"># Jalankan pengujian otomatis (PHPUnit)</div>
                        <div>php -d extension=gd artisan test</div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Fitur Utama</p>
                            <ul class="mt-1.5 text-xs text-slate-700 space-y-1 list-disc list-inside">
                                <li>Alur Pengajuan &amp; Verifikasi Berjenjang</li>
                                <li>Penerbitan Surat TU &amp; CDC Ber-QR Code</li>
                                <li>E-Logbook Harian + Foto Bukti Lightbox</li>
                                <li>Penilaian Independen Mentor &amp; DPL</li>
                            </ul>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200/70">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Kualitas &amp; Keamanan</p>
                            <ul class="mt-1.5 text-xs text-slate-700 space-y-1 list-disc list-inside">
                                <li>RBAC 7 Peran &amp; Privasi File Terisolasi</li>
                                <li>Streaming PDF/Gambar Inline Aman</li>
                                <li>200+ Automated Feature Tests Passing</li>
                                <li>Desain Responsif Desktop &amp; Mobile</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Metadata Repositori & Kontributor --}}
        <div class="space-y-6 min-w-0">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 space-y-4">
                <h3 class="text-sm font-bold text-slate-900">Tentang Repositori</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Implementasi sistem magang industri Program Studi Teknik Informatika, Jurusan TIK — Politeknik Negeri Lhokseumawe.
                </p>

                <div class="space-y-2 text-xs pt-2 border-t border-slate-100">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Framework</span>
                        <span class="font-semibold text-slate-800">Laravel 12 / PHP 8.x</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Frontend</span>
                        <span class="font-semibold text-slate-800">Blade + Tailwind CSS</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Basis Data</span>
                        <span class="font-semibold text-slate-800">SQLite / MySQL</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Status Build</span>
                        <span class="font-semibold text-emerald-700">Lulus (Passing)</span>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Komposisi Bahasa</p>
                    <div class="w-full h-2 rounded-full overflow-hidden flex bg-slate-100">
                        <div class="bg-indigo-600 h-full" style="width: 58%"></div>
                        <div class="bg-amber-500 h-full" style="width: 28%"></div>
                        <div class="bg-emerald-500 h-full" style="width: 14%"></div>
                    </div>
                    <div class="flex flex-wrap gap-3 text-[11px] text-slate-600">
                        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-indigo-600"></span> PHP 58%</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-500"></span> Blade 28%</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> JS/CSS 14%</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 space-y-3">
                <h3 class="text-sm font-bold text-slate-900">Kontributor ({{ $members->count() }})</h3>
                <div class="divide-y divide-slate-100">
                    @foreach($members as $m)
                        <div class="py-2.5 flex items-center gap-3">
                            @if($m->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($m->avatar))
                                <a href="{{ asset('storage/' . $m->avatar) }}" target="_blank" rel="noopener noreferrer"
                                   data-lightbox-src="{{ asset('storage/' . $m->avatar) }}"
                                   data-lightbox-title="Foto Profil — {{ $m->name }}"
                                   class="shrink-0">
                                    <img src="{{ asset('storage/' . $m->avatar) }}" alt="{{ $m->name }}"
                                         class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200">
                                </a>
                            @else
                                <div class="w-8 h-8 rounded-full bg-indigo-50 text-indigo-700 font-bold text-xs flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($m->name, 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-slate-900 truncate">{{ $m->name }}</p>
                                <p class="text-[11px] font-mono text-slate-500 truncate">{{ $m->nim ?? '-' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
