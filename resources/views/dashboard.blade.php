@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
<div class="px-6 sm:px-8 pt-6 space-y-6 max-w-7xl">

    <!-- 1. HEADER WELCOME SECTION -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600">
                Dashboard Mahasiswa
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
                Selamat pagi, {{ Str::before($user?->name ?? 'Aditya', ' ') }} &#128075;
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">
                Satu langkah lebih dekat ke pengalaman profesional pertamamu.
            </p>
        </div>

        <div class="shrink-0">
            <a href="{{ route('companies.index') }}" 
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white text-xs font-bold shadow-sm transition-all duration-150 ease-out hover:-translate-y-0.5 active:translate-y-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10" stroke-width="2" />
                    <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76" fill="currentColor" />
                </svg>
                <span>Jelajahi tempat magang</span>
            </a>
        </div>
    </div>

    <!-- 2. PERJALANAN MAGANGMU (STEPPER TIMELINE PIPELINE) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-2">
            <div class="flex items-center gap-3">
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-blue-600 block">Tahapan Progres Magang</span>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">Perjalanan magangmu</h2>
                </div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700">
                    Tahap {{ $currentStep }} dari 4
                </span>
            </div>
            <span class="text-xs text-slate-400 font-medium">
                Periode Januari - Maret 2027
            </span>
        </div>

        <!-- Horizontal Stepper Bar -->
        <div class="relative py-2">
            <div class="grid grid-cols-4 gap-2 relative">
                
                <!-- Connector Pipeline Track Behind Steps -->
                <div class="absolute top-4 left-[12%] right-[12%] h-[2px] bg-slate-200 -z-0">
                    <div class="h-full bg-emerald-500 transition-all duration-500" 
                         style="width: {{ $currentStep === 1 ? '0%' : ($currentStep === 2 ? '33%' : ($currentStep === 3 ? '66%' : '100%')) }};"></div>
                </div>

                @php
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

                @foreach($stepDefs as $num => $meta)
                    @php
                        $isDone   = $num < $currentStep;
                        $isActive = $num === $currentStep;
                    @endphp
                    <div class="relative z-10 flex flex-col items-center text-center">
                        @if($isDone)
                            <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs bg-emerald-50 text-emerald-600 border border-emerald-300">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                            <p class="text-xs font-bold text-slate-900 mt-2">{{ $meta['title'] }}</p>
                            <p class="text-[11px] text-emerald-600 font-medium mt-0.5">{{ $meta['done'] }}</p>
                        @elseif($isActive)
                            <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs bg-indigo-600 text-white shadow-sm shadow-indigo-500/30">
                                {{ $num }}
                            </div>
                            <p class="text-xs font-bold text-slate-900 mt-2">{{ $meta['title'] }}</p>
                            <p class="text-[11px] text-indigo-600 font-semibold mt-0.5">{{ $meta['active'] }}</p>
                        @else
                            <div class="w-8 h-8 rounded-full flex items-center justify-center font-semibold text-xs bg-white text-slate-400 border border-slate-200">
                                {{ $num }}
                            </div>
                            <p class="text-xs font-medium text-slate-600 mt-2">{{ $meta['title'] }}</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">{{ $meta['wait'] }}</p>
                        @endif
                    </div>
                @endforeach

            </div>
        </div>
    </div>

    <!-- 3. MIDDLE DUAL CARDS (PENGAJUAN TERBARU + KELOMPOK SAYA) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Kiri: Pengajuan Terbaru (7 Cols) -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm flex flex-col justify-between">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">Pengajuan terbaru</h3>
                    <a href="{{ isset($myGroup) && $myGroup ? route('groups.show', $myGroup) : route('companies.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1 group">
                        <span>Lihat detail</span>
                        <span class="group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>
                </div>

                @if($latestApp)
                    <!-- Instansi Info -->
                    <div class="flex items-start gap-3.5 pt-1">
                        <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-sm text-slate-900 leading-snug">
                                {{ $latestApp->company->name ?? 'Instansi Mitra' }}
                            </h4>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ $latestApp->company->field ?? 'Bidang Magang' }} &bull; {{ $latestApp->company->city ?? 'Indonesia' }}
                            </p>
                        </div>
                    </div>

                    <!-- Status Metadata Row -->
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                        <span class="text-xs text-slate-500 font-medium">
                            Diajukan {{ $latestApp->applied_at ? $latestApp->applied_at->translatedFormat('d M Y') : '-' }} &bull; {{ $myGroup ? $myGroup->activeMembers->count() : 1 }} mahasiswa
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200/80">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            <span>
                                @if($latestApp->status === 'menunggu')
                                    {{ $latestApp->loa_file ? 'LOA Terkirim • Menunggu Koordinator' : 'Menunggu Balasan' }}
                                @else
                                    {{ ucfirst($latestApp->status) }}
                                @endif
                            </span>
                        </span>
                    </div>

                    <!-- Status Pengajuan & Berkas Real-Time -->
                    @php
                        $leaderDoc = ($myGroup?->leader_id === $user?->id)
                            ? $user?->initialDocument
                            : \App\Models\InitialStudentDocument::where('user_id', $myGroup?->leader_id)->latest()->first();
                    @endphp
                    <div class="mt-4 bg-slate-50/90 border border-slate-100 rounded-xl p-3.5 space-y-2.5 text-xs">
                        @if($latestApp->status === 'diterima')
                            <p class="font-bold text-emerald-700">Diterima oleh {{ $latestApp->company->name ?? 'Instansi' }}</p>
                            <p class="text-slate-600">{{ $latestApp->loa_file ? 'LOA sudah diunggah.' : 'Silakan unggah LOA resmi dari instansi beserta data mentor lapangan.' }}</p>
                            @if($myGroup?->leader_id === $user?->id)
                                <a href="{{ route('applications.loa.form', $latestApp) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#4338ca] text-white font-bold">
                                    {{ $latestApp->loa_file ? 'Lihat / Perbarui LOA' : 'Upload LOA & Mentor' }} &rarr;
                                </a>
                            @endif
                        @elseif($latestApp->status === 'ditolak')
                            <p class="font-bold text-rose-700">Pengajuan Ditolak Instansi</p>
                            <p class="text-slate-600">Bukti penolakan tercatat. Silakan pilih instansi magang baru di Radar Kuota.</p>
                            <a href="{{ route('companies.index') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-600 text-white font-bold">
                                Cari Instansi Baru &rarr;
                            </a>
                        @elseif($latestApp->status === 'dibatalkan')
                            <p class="font-bold text-slate-700">Pengajuan Dibatalkan</p>
                            <p class="text-slate-600">Pembatalan telah disetujui. Silakan cari dan ajukan ke instansi baru.</p>
                            <a href="{{ route('companies.index') }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#4338ca] text-white font-bold">
                                Cari Instansi Baru &rarr;
                            </a>
                        @elseif($leaderDoc && $leaderDoc->status === 'rejected')
                            <p class="font-bold text-amber-800">Berkas Perlu Revisi</p>
                            <p class="text-amber-700">{{ $leaderDoc->rejection_note ?: 'Silakan perbaiki proposal atau ganti instansi tujuan.' }}</p>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('documents.upload') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-amber-600 text-white font-bold">
                                    Revisi Proposal &rarr;
                                </a>
                                @if($myGroup?->leader_id === $user?->id)
                                    <form action="{{ route('documents.switch-company') }}" method="POST" onsubmit="return confirm('Batalkan pengajuan instansi lama dan cari instansi baru?')">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-white border border-amber-300 text-amber-800 font-bold hover:bg-amber-100">
                                            Ganti Instansi
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @elseif($latestApp->loa_file)
                            <p class="font-bold text-indigo-700">LOA Penerimaan Sudah Diunggah!</p>
                            <p class="text-slate-600">File LOA dari {{ $latestApp->company->name ?? 'Instansi' }} telah tersimpan dan sedang menunggu verifikasi Koordinator untuk mengaktifkan status Diterima.</p>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('applications.loa.download', $latestApp) }}" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 font-bold hover:bg-slate-50">
                                    Lihat File LOA &rarr;
                                </a>
                                @if($myGroup?->leader_id === $user?->id)
                                    <a href="{{ route('applications.loa.form', $latestApp) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#4338ca] text-white font-bold">
                                        Perbarui LOA / Data Mentor
                                    </a>
                                @endif
                            </div>
                        @elseif($leaderDoc && $leaderDoc->status === 'approved_cdc')
                            <p class="font-bold text-emerald-700">Surat Permohonan Magang CDC Terbit!</p>
                            <p class="text-slate-600">Unduh surat permohonan magang dan kirim ke instansi tujuan, lalu unggah balasan (LOA Diterima atau Bukti Penolakan).</p>
                            <div class="flex flex-wrap gap-2">
                                @if($leaderDoc->introduction_letter_path)
                                    <a href="{{ route('documents.letter.download', $leaderDoc) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold">
                                        Unduh Surat Permohonan (PDF)
                                    </a>
                                @endif
                                @if($myGroup?->leader_id === $user?->id)
                                    <a href="{{ route('applications.loa.form', $latestApp) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#4338ca] text-white font-bold">
                                        Upload Hasil Instansi (LOA / Penolakan) &rarr;
                                    </a>
                                @endif
                            </div>
                        @elseif($leaderDoc && $leaderDoc->status === 'verified_koordinator')
                            @if($leaderDoc->tu_letter_issued_at)
                                <p class="font-bold text-indigo-800">Surat Pengantar TU &rarr; CDC Terbit</p>
                                <p class="text-slate-600">Proposal dan Surat Pengantar TU sedang diperiksa ulang oleh CDC sebelum menerbitkan Surat Permohonan Magang.</p>
                            @else
                                <p class="font-bold text-blue-800">Lolos Verifikasi Koordinator</p>
                                <p class="text-slate-600">Menunggu Admin Tata Usaha (TU) menerbitkan Surat Pengantar ke CDC.</p>
                            @endif
                        @else
                            <p class="font-bold text-slate-800">Sedang ditinjau Koordinator</p>
                            <p class="text-slate-500">Berkas &amp; proposal sedang diperiksa oleh Koordinator Magang.</p>
                        @endif
                    </div>
                @else
                    <div class="py-8 text-center space-y-2.5">
                        <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center mx-auto">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-sm text-slate-900">Belum Ada Pengajuan</h4>
                        <p class="text-xs text-slate-500 max-w-sm mx-auto">Kelompok Anda belum mengajukan permohonan magang ke instansi manapun.</p>
                        <div class="pt-1">
                            <a href="{{ route('companies.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-all shadow-sm">
                                <span>Eksplor Radar Instansi</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Kanan: Kelompok Saya (5 Cols) -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm flex flex-col justify-between">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-slate-900 text-sm sm:text-base">Kelompok saya</h3>
                    <a href="{{ route('groups.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1 group">
                        <span>Kelola</span>
                        <span class="group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                    </a>
                </div>

                @if($myGroup)
                    <!-- Group Name & Tag -->
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="font-extrabold text-base sm:text-lg text-slate-900">
                                {{ $myGroup->name }}
                            </h4>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                {{ $myGroup->activeMembers->count() }} Anggota
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ $myGroup->description ?? 'Kelompok Magang' }}
                        </p>
                    </div>

                    <!-- Member Avatars Row -->
                    <div class="flex items-center gap-2 pt-1">
                        <div class="flex -space-x-1.5 overflow-hidden">
                            @foreach($myGroup->activeMembers->take(4) as $m)
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-blue-50 border-2 border-white text-[10px] font-bold text-blue-700">
                                    {{ strtoupper(substr($m->user->name ?? 'U', 0, 2)) }}
                                </span>
                            @endforeach
                        </div>
                        <span class="text-xs font-medium text-slate-600 ml-1">
                            {{ $myGroup->activeMembers->count() }} anggota terdaftar
                        </span>
                    </div>

                    <!-- Buka Forum Tim Button -->
                    <a href="{{ route('forum.index') }}" 
                       class="mt-4 w-full py-2.5 rounded-xl border border-slate-200/90 hover:bg-slate-50 text-slate-700 text-xs font-bold text-center transition-colors block">
                        Buka Forum Tim
                    </a>
                @else
                    <div class="py-8 text-center space-y-2.5">
                        <div class="w-12 h-12 rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 flex items-center justify-center mx-auto">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-sm text-slate-900">Halo {{ $user->name ?? 'Mahasiswa' }}, Anda belum tergabung dalam kelompok magang.</h4>
                        <p class="text-xs text-slate-500 max-w-xs mx-auto">Anda belum bergabung dengan kelompok magang manapun. Bentuk kelompok baru atau temukan rekan satu tim melalui forum.</p>
                        <div class="flex items-center justify-center gap-2 pt-2">
                            <a href="{{ route('groups.create') }}" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-all shadow-sm">
                                + Buat Kelompok Baru
                            </a>
                            <a href="{{ route('forum.index') }}" class="px-3.5 py-2 rounded-xl border border-slate-200/90 hover:bg-slate-50 text-slate-700 text-xs font-bold transition-all">
                                Cari Kelompok &bull; Cari di Forum Tim
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>

    </div>

    <!-- 4. PILIHAN MITRA UNTUKMU (3 COMPANY CARDS GRID) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-bold text-slate-900 text-sm sm:text-base">Pilihan mitra untukmu</h3>
                <p class="text-xs text-slate-500 mt-0.5">Sesuai bidang Informatika dan periode magang kelompokmu.</p>
            </div>
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-1.5">
                    <button type="button" onclick="slideMitra(-1)" class="w-8 h-8 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-600 flex items-center justify-center text-xs font-bold transition-colors" title="Sebelumnya">&larr;</button>
                    <button type="button" onclick="slideMitra(1)" class="w-8 h-8 rounded-lg border border-slate-200 hover:bg-slate-50 text-slate-600 flex items-center justify-center text-xs font-bold transition-colors" title="Berikutnya">&rarr;</button>
                </div>
                <a href="{{ route('companies.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 inline-flex items-center gap-1 group">
                    <span>Lihat Radar Kuota</span>
                    <span class="group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                </a>
            </div>
        </div>

        <!-- Mitra Carousel (Bergerak 1 per 1) -->
        <div id="mitra-carousel" class="flex gap-4 overflow-x-auto scroll-smooth snap-x snap-mandatory pb-1" style="scrollbar-width: none; -ms-overflow-style: none;">
            @forelse($recommendedCompanies as $comp)
                @php
                    $remainingQuota = max(0, ($comp->quota ?? 0) - ($comp->occupied_slots ?? 0));
                    $initial = strtoupper(substr(trim(preg_replace('/^(PT|CV|UD)\s+/i', '', $comp->name)), 0, 1)) ?: 'M';
                @endphp
                <a href="{{ route('companies.show', $comp) }}" class="snap-start shrink-0 w-full sm:w-[calc(50%-0.5rem)] lg:w-[calc(33.333%-0.67rem)] p-4 rounded-xl border border-slate-200/80 hover:border-indigo-300 hover:shadow-sm transition-all group flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 font-extrabold text-sm flex items-center justify-center shrink-0">
                                {{ $initial }}
                            </div>
                            <span class="text-slate-400 group-hover:text-indigo-600 transition-colors text-sm font-semibold">&nearr;</span>
                        </div>
                        <h4 class="font-bold text-xs sm:text-sm text-slate-900 mt-3 group-hover:text-indigo-600 transition-colors line-clamp-1">
                            {{ $comp->name }}
                        </h4>
                        <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $comp->field ?? 'Teknologi' }} &bull; {{ $comp->city ?? 'Indonesia' }}</p>
                    </div>
                    <div class="pt-3 mt-3 border-t border-slate-100 flex items-center gap-1.5 text-xs font-semibold {{ $remainingQuota > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $remainingQuota > 0 ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                        <span>{{ $remainingQuota }} kuota tersedia</span>
                    </div>
                </a>
            @empty
                <div class="w-full p-6 rounded-xl bg-slate-50 border border-slate-100 text-center text-xs text-slate-400">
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

    @if(isset($latestApp) && $latestApp && in_array($latestApp->status, ['menunggu', 'diterima']) && isset($activeGroup) && $activeGroup && $activeGroup->leader_id === $user?->id)
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            @if($latestApp->cancel_requested_at)
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold text-amber-700">Permintaan Pembatalan Magang Terkirim</span>
                        <p class="text-xs text-slate-500 mt-0.5">Alasan: {{ $latestApp->cancel_reason }}</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Menunggu Koordinator</span>
                </div>
            @else
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h4 class="text-xs font-bold text-slate-900">
                            {{ $latestApp->status === 'menunggu' ? 'Instansi Tidak Merespon Lama? Pembatalan Sepihak' : 'Pengunduran Diri / Pembatalan Penempatan' }}
                        </h4>
                        <p class="text-[11px] text-slate-500">
                            {{ $latestApp->status === 'menunggu' ? 'Ajukan pembatalan sepihak dengan seizin Koordinator agar kelompok bisa mencari instansi baru.' : 'Hanya digunakan jika kelompok membatalkan penempatan magang dengan persetujuan Koordinator.' }}
                        </p>
                    </div>
                    <button type="button" onclick="document.getElementById('cancel-app-form').classList.toggle('hidden')"
                            class="px-3.5 py-2 rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-bold shrink-0">
                        Ajukan Pembatalan
                    </button>
                </div>
                <form id="cancel-app-form" action="{{ route('applications.request-cancel', $latestApp) }}" method="POST" class="hidden mt-4 pt-4 border-t border-slate-100 space-y-3">
                    @csrf
                    <textarea name="cancel_reason" rows="2" required minlength="10" placeholder="Jelaskan alasan pengunduran diri secara resmi (minimal 10 karakter)..."
                              class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-xs"></textarea>
                    <button type="submit" onclick="return confirm('Kirim permohonan pembatalan magang ke Koordinator?')"
                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">
                        Kirim Permohonan Pembatalan
                    </button>
                </form>
            @endif
        </div>
    @endif

    <!-- 5. FOOTER KETERANGAN & WAKTU PEMBARUAN -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-2 text-xs text-slate-400 font-normal">
        <div>
            SI-MAGANG &bull; Sistem Informasi Manajemen Magang Mahasiswa.
        </div>
        <div>
            Terakhir diperbarui: {{ now()->translatedFormat('d M Y, H.i') }} WIB
        </div>
    </div>

</div>
@endsection
