@extends('layouts.app')
@section('title', 'Dashboard TU – SIMAGANG')

@section('content')
<div style="background:#F8FAF6; min-height:100vh;" class="px-4 py-8">
<div class="max-w-7xl mx-auto space-y-7">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight" style="color:#0E3D32;">Portal Tata Usaha</h1>
            <p class="text-sm text-slate-500 mt-0.5">Manajemen Administrasi Magang – SIMAGANG v3.0</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('tu.students.export-csv') }}"
               class="flex items-center gap-2 px-4 py-2 rounded-full text-sm font-bold text-white transition hover:opacity-90"
               style="background:#0E3D32;">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Export CSV
            </a>
            <div class="flex items-center gap-2 px-4 py-2 rounded-full text-sm font-bold text-white"
                 style="background:#0E3D32;">
                🏛️ {{ Auth::user()?->name ?? 'Tata Usaha' }}
            </div>
        </div>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-3xl px-5 py-3 text-sm font-semibold text-emerald-800"
             style="background:#D1FAE5; border:1px solid #6EE7B7;">✅ {{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-3xl px-5 py-3 text-sm font-semibold text-rose-700"
             style="background:#FEE2E2; border:1px solid #FCA5A5;">⚠️ {{ session('error') }}</div>
    @endif

    {{-- 6 Stat Cards Bento --}}
    <div class="grid grid-cols-2 md:grid-cols-3 gap-4">

        {{-- Card 1 --}}
        <div class="rounded-3xl p-6 shadow-sm" style="background:white; border:1px solid #EAF2EC;">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-2xl flex items-center justify-center" style="background:#EAF2EC;">
                    <svg class="w-5 h-5" style="color:#0E3D32;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-widest">Total Mahasiswa</p>
            </div>
            <p class="text-4xl font-black" style="color:#0E3D32;">{{ $stats['totalMahasiswa'] }}</p>
        </div>

        {{-- Card 2 --}}
        <div class="rounded-3xl p-6 shadow-sm" style="background:white; border:1px solid #EAF2EC;">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-2xl flex items-center justify-center bg-blue-50">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-widest">Dokumen Masuk</p>
            </div>
            <p class="text-4xl font-black text-blue-600">{{ $stats['totalDokumenMasuk'] }}</p>
        </div>

        {{-- Card 3 --}}
        <div class="rounded-3xl p-6 shadow-sm" style="background:white; border:1px solid #EAF2EC;">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-2xl flex items-center justify-center bg-amber-50">
                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-widest">Dokumen Pending</p>
            </div>
            <p class="text-4xl font-black text-amber-600">{{ $stats['dokumenPending'] }}</p>
        </div>

        {{-- Card 4 --}}
        <div class="rounded-3xl p-6 shadow-sm" style="background:white; border:1px solid #EAF2EC;">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-2xl flex items-center justify-center bg-purple-50">
                    <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-widest">Total Instansi</p>
            </div>
            <p class="text-4xl font-black text-purple-600">{{ $stats['totalInstansiAktif'] }}</p>
        </div>

        {{-- Card 5 --}}
        <div class="rounded-3xl p-6 shadow-sm" style="background:white; border:1px solid #EAF2EC;">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-2xl flex items-center justify-center bg-emerald-50">
                    <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-widest">Dapat Surat Pengantar</p>
            </div>
            <p class="text-4xl font-black text-emerald-600">{{ $stats['mahasiswaSuratPengantar'] }}</p>
        </div>

        {{-- Card 6 --}}
        <div class="rounded-3xl p-6 shadow-sm" style="background:white; border:1px solid #EAF2EC;">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-2xl flex items-center justify-center bg-sky-50">
                    <svg class="w-5 h-5 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                </div>
                <p class="text-xs font-bold text-slate-500 uppercase tracking-widest">Nilai Lengkap</p>
            </div>
            <p class="text-4xl font-black text-sky-600">{{ $stats['nilaiLengkap'] }}</p>
        </div>

    </div>

    {{-- Quick Action Buttons --}}
    <div class="rounded-3xl p-5 shadow-sm" style="background:white; border:1px solid #EAF2EC;">
        <p class="text-xs font-extrabold uppercase tracking-widest text-slate-400 mb-3">Aksi Cepat</p>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('tu.students') }}"
               class="flex items-center gap-2 px-4 py-2 rounded-full text-sm font-bold border transition hover:opacity-80"
               style="border-color:#0E3D32; color:#0E3D32;">
                👥 Daftar Mahasiswa
            </a>
            <a href="{{ route('tu.documents') }}"
               class="flex items-center gap-2 px-4 py-2 rounded-full text-sm font-bold border transition hover:opacity-80"
               style="border-color:#0E3D32; color:#0E3D32;">
                📂 Dokumen Mahasiswa
            </a>
            <a href="{{ route('tu.applications') }}"
               class="flex items-center gap-2 px-4 py-2 rounded-full text-sm font-bold border transition hover:opacity-80"
               style="border-color:#0E3D32; color:#0E3D32;">
                📋 Pengajuan Magang
            </a>
            <a href="{{ route('tu.students.export-csv') }}"
               class="flex items-center gap-2 px-4 py-2 rounded-full text-sm font-bold text-white transition hover:opacity-90"
               style="background:#0E3D32;">
                ⬇️ Export CSV
            </a>
        </div>
    </div>

    {{-- Dua kolom bawah: Dokumen Terbaru + Pengajuan Terbaru --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Dokumen Terbaru --}}
        <div class="rounded-3xl shadow-sm overflow-hidden" style="background:white; border:1px solid #EAF2EC;">
            <div class="px-6 py-4 border-b" style="border-color:#EAF2EC; background:#EAF2EC;">
                <h2 class="font-black text-sm" style="color:#0E3D32;">📄 Dokumen Terbaru</h2>
                <p class="text-xs text-slate-500 mt-0.5">10 dokumen paling baru</p>
            </div>
            @if($recentDocuments->isEmpty())
                <div class="py-10 text-center text-slate-400">
                    <p class="text-3xl mb-2">📭</p>
                    <p class="font-semibold text-sm">Belum ada dokumen masuk.</p>
                </div>
            @else
            <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead style="background:#F8FAF6;">
                    <tr>
                        @foreach(['Mahasiswa', 'Status', 'Waktu'] as $h)
                        <th class="px-4 py-3 text-left text-xs font-extrabold uppercase tracking-widest text-slate-500">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($recentDocuments as $doc)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-4 py-3">
                            <p class="font-bold text-slate-900 text-xs">{{ $doc->user?->name ?? '-' }}</p>
                            <p class="text-xs text-slate-400">{{ $doc->user?->nim ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $doc->status_badge_class }}">
                                {{ $doc->status_label }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $doc->updated_at->diffForHumans() }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
            <div class="px-5 py-3 border-t" style="border-color:#EAF2EC;">
                <a href="{{ route('tu.documents') }}" class="text-xs font-bold" style="color:#0E3D32;">Lihat Semua Dokumen →</a>
            </div>
            @endif
        </div>

        {{-- Pengajuan Terbaru --}}
        <div class="rounded-3xl shadow-sm overflow-hidden" style="background:white; border:1px solid #EAF2EC;">
            <div class="px-6 py-4 border-b" style="border-color:#EAF2EC; background:#EAF2EC;">
                <h2 class="font-black text-sm" style="color:#0E3D32;">📋 Pengajuan Terbaru</h2>
                <p class="text-xs text-slate-500 mt-0.5">10 pengajuan paling baru</p>
            </div>
            @if($recentApplications->isEmpty())
                <div class="py-10 text-center text-slate-400">
                    <p class="text-3xl mb-2">📭</p>
                    <p class="font-semibold text-sm">Belum ada pengajuan masuk.</p>
                </div>
            @else
            <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead style="background:#F8FAF6;">
                    <tr>
                        @foreach(['Ketua Kelompok', 'Instansi', 'Status'] as $h)
                        <th class="px-4 py-3 text-left text-xs font-extrabold uppercase tracking-widest text-slate-500">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($recentApplications as $app)
                    @php
                        $appBadge = match($app->status) {
                            'menunggu'   => 'bg-amber-100 text-amber-700',
                            'diterima'   => 'bg-emerald-100 text-emerald-700',
                            'ditolak'    => 'bg-rose-100 text-rose-700',
                            'dibatalkan' => 'bg-slate-100 text-slate-500',
                            default      => 'bg-slate-100 text-slate-500',
                        };
                        $appLabel = match($app->status) {
                            'menunggu'   => 'Menunggu',
                            'diterima'   => 'Diterima',
                            'ditolak'    => 'Ditolak',
                            'dibatalkan' => 'Dibatalkan',
                            default      => ucfirst($app->status),
                        };
                    @endphp
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-4 py-3">
                            <p class="font-bold text-slate-900 text-xs">{{ $app->group?->leader?->name ?? '-' }}</p>
                            <p class="text-xs text-slate-400">{{ $app->group?->name ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-700">{{ $app->company?->name ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $appBadge }}">
                                {{ $appLabel }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
            <div class="px-5 py-3 border-t" style="border-color:#EAF2EC;">
                <a href="{{ route('tu.applications') }}" class="text-xs font-bold" style="color:#0E3D32;">Lihat Semua Pengajuan →</a>
            </div>
            @endif
        </div>

    </div>

</div>
</div>
@endsection
