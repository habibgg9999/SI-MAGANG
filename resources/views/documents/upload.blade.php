@extends('layouts.app')
@section('title', 'Berkas Persyaratan Magang — SIMAGANG')

@section('content')
<div class="px-6 sm:px-8 pt-6 pb-12 space-y-6 max-w-4xl">

    {{-- Header --}}
    <div>
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600">
            Pra-Magang
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
            Berkas Persyaratan Magang
        </h1>
        <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">
            Unggah 3 dokumen dasar wajib (KRS, CV, Bukti UKT) untuk penerbitan Surat Pengantar CDC. Proposal dapat diunggah di sini atau saat memilih instansi tujuan.
        </p>
    </div>

    @if($document && $document->status === 'rejected')
        <div class="rounded-2xl p-5 bg-amber-50 border border-amber-200 text-amber-900 space-y-2.5">
            <div>
                <p class="font-bold text-sm">Berkas Perlu Revisi</p>
                <p class="text-xs text-amber-800 mt-1">{{ $document->rejection_note }}</p>
                <p class="text-xs text-amber-700 mt-1">Anda dapat mengganti file proposal di bawah lalu mengajukan ulang, atau mengganti instansi tujuan.</p>
            </div>
            @if(auth()->user()?->currentActiveGroup()?->leader_id === auth()->id() && auth()->user()?->currentActiveGroup()?->latestApplication?->status === 'menunggu')
                <form action="{{ route('documents.switch-company') }}" method="POST" onsubmit="return confirm('Batalkan pengajuan instansi lama dan cari instansi baru?')">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold transition-colors">
                        Batalkan Pengajuan Lama &amp; Ganti Instansi &rarr;
                    </button>
                </form>
            @endif
        </div>
    @endif

    {{-- Status Tracker --}}
    @if($document)
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4">
            <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Status Dokumen</p>
            <div class="flex items-center gap-2 flex-wrap">
                @php
                    $steps = [
                        'draft'                => 'Draft',
                        'submitted'            => 'Diajukan',
                        'verified_koordinator' => 'Terverifikasi Koordinator',
                        'approved_cdc'         => 'Disetujui CDC',
                    ];
                    $current = $document->status;
                    $reached = false;
                @endphp
                @foreach($steps as $key => $label)
                    @php
                        $active = $key === $current;
                        $past = !$reached && !$active;
                        if ($active) $reached = true;
                    @endphp
                    <div class="flex items-center gap-1.5">
                        <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-bold
                            {{ $active ? 'bg-[#4338ca] text-white shadow-sm' : ($past ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500') }}">
                            {{ $label }}
                        </span>
                        @if(!$loop->last)
                            <svg class="w-3.5 h-3.5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        @endif
                    </div>
                @endforeach
            </div>

            @if($document->tu_letter_issued_at && $document->tu_letter_path)
                <div class="pt-2 flex flex-wrap gap-2.5">
                    <a href="{{ route('tu.documents.download-cdc-letter', $document) }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-800 transition-all">
                        Unduh Surat Pengantar TU &rarr; CDC (PDF)
                    </a>
                    @if($document->status === 'approved_cdc' && $document->introduction_letter_path)
                        <a href="{{ route('documents.letter.download', $document) }}"
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-xs font-bold text-white shadow-sm transition-all">
                            Unduh Surat Permohonan Magang CDC (PDF)
                        </a>
                    @endif
                </div>
            @elseif($document->status === 'approved_cdc' && $document->introduction_letter_path)
                <div class="pt-2">
                    <a href="{{ route('documents.letter.download', $document) }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-xs font-bold text-white shadow-sm transition-all">
                        Unduh Surat Permohonan Magang CDC (PDF)
                    </a>
                </div>
            @endif
        </div>
    @endif

    {{-- Upload Form --}}
    @if(!$document || in_array($document->status, ['draft', 'rejected']))
        <form action="{{ route('documents.upload') }}" method="POST" enctype="multipart/form-data"
              class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-5">
            @csrf
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-slate-900">Unggah Dokumen Persyaratan</h2>
                <p class="text-xs text-slate-500 mt-0.5">KRS, CV, dan Bukti UKT bersifat wajib. Proposal Magang opsional di tahap ini. Maks 4 MB per file.</p>
            </div>

            @php
                $fileFields = [
                    'krs_file'       => ['KRS Semester Berjalan', 'Kartu Rencana Studi semester aktif', 'PDF / JPG / PNG', true],
                    'cv_file'        => ['Curriculum Vitae (CV)', 'CV terbaru yang sudah disiapkan', 'PDF / DOC / DOCX', true],
                    'ukt_proof_file' => ['Bukti Pembayaran UKT', 'Bukti lunas UKT semester aktif', 'PDF / JPG / PNG', true],
                    'proposal_file'  => ['Proposal Magang (Opsional)', 'Dapat diunggah nanti saat memilih instansi di Radar Kuota', 'PDF / DOC / DOCX', false],
                ];
            @endphp

            @foreach($fileFields as $name => [$label, $desc, $format, $isRequired])
                <div class="rounded-xl p-4 bg-slate-50 border border-slate-200/80 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <label for="{{ $name }}" class="text-sm font-bold text-slate-900">
                                {{ $label }} @if($isRequired)<span class="text-rose-500">*</span>@endif
                            </label>
                            <p class="text-xs text-slate-500">{{ $desc }}</p>
                        </div>
                        @if($document && $document->$name)
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="text-[11px] px-2.5 py-1 rounded-full font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    Sudah diunggah
                                </span>
                                <a href="{{ route('documents.file.download', [$document, $name]) }}" target="_blank"
                                   class="text-xs font-bold text-indigo-600 hover:underline">Lihat</a>
                            </div>
                        @endif
                    </div>
                    <input type="file" id="{{ $name }}" name="{{ $name }}"
                           accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                    <p class="text-[11px] text-slate-400">{{ $format }}</p>
                    @error($name)
                        <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach

            <div class="flex flex-col sm:flex-row gap-3 pt-2">
                <button type="submit"
                        class="flex-1 py-2.5 px-5 rounded-xl bg-slate-900 hover:bg-slate-800 text-xs font-bold text-white transition-all shadow-sm">
                    Simpan Berkas
                </button>
            </div>
        </form>

        @if($document && $document->isComplete() && in_array($document->status, ['draft', 'rejected']))
            <form action="{{ route('documents.submit') }}" method="POST">
                @csrf
                <button type="submit"
                        class="w-full py-3 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-sm font-bold text-white shadow-sm transition-all"
                        onclick="return confirm('Pastikan semua berkas sudah benar. Ajukan sekarang?')">
                    Ajukan ke Koordinator untuk Diperiksa &rarr;
                </button>
            </form>
        @endif
    @endif

    @if($document && in_array($document->status, ['submitted', 'verified_koordinator', 'approved_cdc']))
        <div class="bg-white rounded-2xl border border-indigo-200 p-6 space-y-4 shadow-sm">
            <div class="text-center">
                <p class="font-bold text-sm text-slate-900">
                    @if($document->status === 'submitted')
                        Menunggu Verifikasi Koordinator
                    @elseif($document->status === 'verified_koordinator' && !$document->tu_letter_issued_at)
                        Lolos Verifikasi Koordinator &bull; Menunggu Surat Pengantar Admin TU ke CDC
                    @elseif($document->status === 'verified_koordinator')
                        Surat Pengantar TU Terbit &bull; Proposal Sedang Diperiksa CDC
                    @else
                        Surat Permohonan Magang CDC Sudah Terbit
                    @endif
                </p>
                <p class="text-xs text-slate-500 mt-1">
                    Berkas dikunci sementara selama proses verifikasi. Berikut daftar berkas Anda yang tersimpan:
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100 text-xs">
                @foreach(['proposal_file' => 'Proposal Magang', 'cv_file' => 'Curriculum Vitae (CV)', 'krs_file' => 'KRS', 'ukt_proof_file' => 'Bukti UKT'] as $field => $label)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-2">
                        <span class="font-semibold text-slate-700">{{ $label }}</span>
                        @if($document->$field)
                            <a href="{{ route('documents.file.download', [$document, $field]) }}" target="_blank" class="font-bold text-indigo-600 hover:underline">
                                Lihat File &rarr;
                            </a>
                        @else
                            <span class="text-slate-400">Belum diunggah</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection
