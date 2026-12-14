@extends('layouts.app')

@section('title', 'Detail Mahasiswa — TU')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 space-y-1.5">
            <a href="{{ route('tu.students') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Kembali ke Daftar Mahasiswa
            </a>
            <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">Admin Tata Usaha (TU)</p>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Detail Mahasiswa</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Ringkasan biodata, kelengkapan dokumen, penempatan instansi, dan rekap nilai <span class="font-medium text-slate-800">{{ $user->name }}</span>.</p>
        </div>
    </div>

    {{-- Profil & Status Dokumen --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-start">
        {{-- Profil Card --}}
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6">
            <div class="flex flex-col items-center text-center min-w-0">
                @if($user->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar))
                    <a href="{{ asset('storage/' . $user->avatar) }}" target="_blank" rel="noopener noreferrer"
                       data-lightbox-src="{{ asset('storage/' . $user->avatar) }}"
                       data-lightbox-title="Foto Profil — {{ $user->name }}"
                       title="Klik untuk memperbesar foto profil"
                       class="block mb-3 rounded-2xl focus:outline-none focus:ring-4 focus:ring-indigo-500/20">
                        <img src="{{ asset('storage/' . $user->avatar) }}" alt="{{ $user->name }}"
                             class="w-16 h-16 rounded-2xl object-cover ring-1 ring-slate-200 hover:ring-indigo-400 shadow-xs transition">
                    </a>
                @else
                    <div class="w-16 h-16 rounded-2xl bg-indigo-600 text-white flex items-center justify-center text-2xl font-bold mb-3 shadow-xs shrink-0">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
                <h2 class="text-base font-semibold tracking-normal text-slate-900 break-words max-w-full">{{ $user->name }}</h2>
                <p class="text-xs text-slate-500 mt-0.5 break-all max-w-full">{{ $user->email }}</p>

                <div class="mt-5 pt-4 border-t border-slate-100 w-full space-y-2.5 text-left text-xs">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">NIM</span>
                        <span class="font-semibold font-mono tabular-nums text-slate-800">{{ $user->nim ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Program Studi</span>
                        <span class="font-medium text-slate-800 text-right break-words">{{ $user->prodi ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Angkatan</span>
                        <span class="font-semibold font-sans tabular-nums text-slate-800">{{ $user->angkatan ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Semester</span>
                        <span class="font-semibold font-sans tabular-nums text-slate-800">{{ $user->semester ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Total Logbook</span>
                        <span class="font-semibold font-sans tabular-nums text-indigo-600">{{ $logbookCount }} entri</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Timeline Status Dokumen --}}
        <div class="min-w-0 md:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 space-y-4">
            <h3 class="text-base font-semibold tracking-normal text-slate-900">Status Dokumen Persyaratan</h3>

            @php $doc = $user->initialDocument; @endphp
            @if($doc)
                @php
                    $steps = [
                        ['status' => 'draft', 'label' => 'Draf Awal', 'desc' => 'Dokumen sedang disiapkan'],
                        ['status' => 'submitted', 'label' => 'Diajukan', 'desc' => 'Menunggu verifikasi Koordinator Magang Program Studi'],
                        ['status' => 'verified_koordinator', 'label' => 'Terverifikasi Koordinator', 'desc' => 'Siap diterbitkan Surat Pengantar TU ke CDC'],
                        ['status' => 'approved_cdc', 'label' => 'Disetujui CDC', 'desc' => 'Surat Permohonan Magang (CDC) diterbitkan'],
                    ];
                    $currentIdx = match($doc->status) {
                        'draft' => 0, 'submitted' => 1, 'verified_koordinator' => 2, 'approved_cdc' => 3, 'rejected' => -1, default => -1
                    };
                @endphp

                @if($doc->status === 'rejected')
                    <div class="flex items-start gap-3 p-4 rounded-xl bg-rose-50 border border-rose-200/80">
                        <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div>
                            <p class="font-semibold text-rose-800 text-sm">Dokumen Ditolak</p>
                            <p class="text-xs text-rose-600 mt-0.5">Mahasiswa perlu mengunggah ulang berkas perbaikan.</p>
                        </div>
                    </div>
                @else
                    <div class="space-y-2.5">
                        @foreach($steps as $si => $step)
                            @php $done = $si <= $currentIdx; @endphp
                            <div class="flex items-center gap-3 p-3 rounded-xl border {{ $done ? 'bg-emerald-50/70 border-emerald-200/80' : 'bg-slate-50/70 border-slate-200/60' }}">
                                <div class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {{ $done ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-500' }}">
                                    @if($done)
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                    @else
                                        <span class="text-xs font-semibold tabular-nums">{{ $si + 1 }}</span>
                                    @endif
                                </div>
                                <div class="flex-1">
                                    <p class="font-semibold text-sm {{ $done ? 'text-emerald-900' : 'text-slate-500' }}">{{ $step['label'] }}</p>
                                    <p class="text-xs {{ $done ? 'text-emerald-700' : 'text-slate-400' }}">{{ $step['desc'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2">
                    @foreach([
                        ['field' => 'krs_file', 'label' => 'KRS', 'value' => $doc->krs_file],
                        ['field' => 'cv_file', 'label' => 'CV', 'value' => $doc->cv_file],
                        ['field' => 'proposal_file', 'label' => 'Proposal', 'value' => $doc->proposal_file],
                        ['field' => 'ukt_proof_file', 'label' => 'Bukti UKT', 'value' => $doc->ukt_proof_file],
                    ] as $berkas)
                        @if($berkas['value'])
                            <a href="{{ route('documents.file.download', [$doc, $berkas['field']]) }}" target="_blank" rel="noopener noreferrer"
                               class="flex items-center justify-between gap-2 p-2.5 rounded-xl border text-xs font-semibold bg-emerald-50/70 border-emerald-200/70 text-emerald-800 hover:bg-emerald-100/80 hover:border-emerald-300 transition-colors">
                                <span class="inline-flex items-center gap-1.5 min-w-0">
                                    <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span class="truncate">{{ $berkas['label'] }}</span>
                                </span>
                                <span class="text-[11px] text-indigo-700 shrink-0">Lihat &nearr;</span>
                            </a>
                        @else
                            <div class="flex items-center gap-2 p-2.5 rounded-xl border text-xs font-medium bg-rose-50/70 border-rose-200/70 text-rose-700">
                                <svg class="w-4 h-4 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>{{ $berkas['label'] }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>

                @if(($doc->tu_letter_issued_at && $doc->tu_letter_path) || ($doc->status === 'approved_cdc' && $doc->introduction_letter_path) || ($latestApplication && $latestApplication->loa_file))
                    <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                        @if($doc->tu_letter_issued_at && $doc->tu_letter_path)
                            <a href="{{ route('tu.documents.download-cdc-letter', $doc) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 transition">
                                Lihat Surat Pengantar TU (PDF) &nearr;
                            </a>
                        @endif
                        @if($doc->status === 'approved_cdc' && $doc->introduction_letter_path)
                            <a href="{{ route('documents.letter.download', $doc) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/80 transition">
                                Lihat Surat Permohonan CDC (PDF) &nearr;
                            </a>
                        @endif
                        @if($latestApplication && $latestApplication->loa_file)
                            <a href="{{ route('applications.loa.download', $latestApplication) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-sky-700 bg-sky-50 hover:bg-sky-100 border border-sky-200/80 transition">
                                Lihat LoA Mitra &nearr;
                            </a>
                        @endif
                    </div>
                @endif
            @else
                <div class="py-8 text-center text-slate-400 space-y-1.5">
                    <p class="font-medium text-sm text-slate-600">Belum ada dokumen yang diunggah.</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Kelompok & Pengajuan --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 space-y-4">
        <h3 class="text-base font-semibold tracking-normal text-slate-900">Kelompok &amp; Pengajuan Magang</h3>
        @if($latestApplication)
            @php $app = $latestApplication; @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/70 min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Instansi Mitra</p>
                    <p class="font-semibold text-slate-900 text-sm line-clamp-1">{{ $app->company?->name ?? '-' }}</p>
                    <p class="text-xs text-slate-500 line-clamp-1">{{ $app->company?->city ?? '' }}</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/70">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Status Pengajuan</p>
                    @php
                        $appBadge = match($app->status ?? '') {
                            'menunggu'   => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
                            'diterima'   => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                            'ditolak'    => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
                            'selesai'    => 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20',
                            default      => 'bg-slate-100 text-slate-600',
                        };
                    @endphp
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap shrink-0 {{ $appBadge }}">
                        {{ ucfirst($app->status) }}
                    </span>
                </div>
                <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/70 min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Dosen Pembimbing Lapangan (DPL)</p>
                    <p class="font-semibold text-slate-800 text-xs line-clamp-1">{{ $app->dpl?->name ?? 'Belum Ditugaskan' }}</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/70 min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Mentor Industri</p>
                    <p class="font-semibold text-slate-800 text-xs line-clamp-1">{{ $app->mentor?->name ?? 'Belum Ditugaskan' }}</p>
                </div>
            </div>
        @else
            <div class="py-6 text-center text-sm text-slate-500">Belum ada pengajuan magang.</div>
        @endif
    </div>

    {{-- Nilai Akhir --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-base font-semibold tracking-normal text-slate-900">Nilai Akhir Magang</h3>
            @if($evaluation)
                <span class="text-xs font-medium text-slate-500 whitespace-nowrap shrink-0">
                    Konversi SKS: <span class="font-semibold font-sans tabular-nums text-slate-800">{{ $evaluation->mbkm_credits_converted ?? '-' }} SKS</span>
                </span>
            @endif
        </div>

        @if($evaluation)
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="min-w-0 p-4 rounded-xl bg-slate-50/70 border border-slate-200/70 text-center">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Softskills Mentor</p>
                    <p class="text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $evaluation->mentor_softskills_score ?? '-' }}</p>
                </div>
                <div class="min-w-0 p-4 rounded-xl bg-slate-50/70 border border-slate-200/70 text-center">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Hardskills Mentor</p>
                    <p class="text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $evaluation->mentor_hardskills_score ?? '-' }}</p>
                </div>
                <div class="min-w-0 p-4 rounded-xl bg-slate-50/70 border border-slate-200/70 text-center">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Nilai DPL</p>
                    <p class="text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $evaluation->dpl_final_score ?? '-' }}</p>
                </div>
                <div class="min-w-0 p-4 rounded-xl bg-indigo-50/70 border border-indigo-200 text-center">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-700 mb-1">Nilai Akhir</p>
                    <p class="text-2xl font-bold tracking-tight font-sans tabular-nums text-indigo-700">{{ $evaluation->final_combined_score ?? '-' }}</p>
                    <p class="text-xs font-semibold font-sans text-emerald-700 mt-0.5">Mutu: {{ $evaluation->grade_letter ?? '-' }}</p>
                </div>
            </div>
        @else
            <div class="py-6 text-center text-sm text-slate-500">Nilai akhir belum tersedia.</div>
        @endif
    </div>
</div>
@endsection
