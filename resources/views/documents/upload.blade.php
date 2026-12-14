@extends('layouts.app')
@section('title', 'Berkas Persyaratan Magang')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    {{-- Header --}}
    <div class="min-w-0">
        <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
            Pra-Magang
        </span>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
            Berkas Persyaratan Magang
        </h1>
        <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
            Unggah 3 dokumen dasar wajib (KRS, CV, Bukti UKT) dan Proposal Magang sebelum diajukan ke Koordinator, Admin TU, dan CDC.
        </p>
    </div>

    {{-- Status & Surat Kelompok untuk Anggota Aktif / Non-Ketua --}}
    @if(isset($leaderDocument) && $leaderDocument && $leaderDocument->status === \App\Models\InitialStudentDocument::STATUS_APPROVED_CDC)
        <div class="bg-emerald-50/80 rounded-2xl ring-1 ring-inset ring-emerald-600/20 p-5 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-start gap-3 min-w-0 flex-1">
                <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Surat Kelompok Tersedia</p>
                    <h2 class="text-sm font-bold text-slate-900 mt-0.5 leading-snug">
                        Surat Permohonan Magang CDC Ketua Kelompok ({{ $leaderDocument->student?->name ?? 'Ketua' }}) Sudah Terbit
                    </h2>
                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                        Sebagai anggota kelompok aktif, Anda dapat langsung mengunduh salinan resmi Surat Permohonan Magang CDC.
                    </p>
                </div>
            </div>
            <a href="{{ route('documents.letter.download', $leaderDocument) }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-xs transition-all text-center shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Unduh Surat CDC (PDF)</span>
            </a>
        </div>
    @elseif(isset($leaderDocument) && $leaderDocument && $leaderDocument->status === \App\Models\InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR)
        <div class="bg-indigo-50/80 rounded-2xl ring-1 ring-inset ring-indigo-600/20 p-5 shadow-2xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="min-w-0 flex-1 space-y-1">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-700">Progres Pengajuan Kelompok</p>
                <h2 class="text-sm font-bold text-slate-900 leading-snug">
                    @if($leaderDocument->tu_letter_issued_at)
                        Surat Pengantar TU ke CDC Terbit &bull; Sedang Menunggu CDC
                    @else
                        Berkas Kelompok Lolos Koordinator &bull; Menunggu Surat Pengantar TU ke CDC
                    @endif
                </h2>
                <p class="text-xs text-slate-600 leading-relaxed">
                    @if($leaderDocument->tu_letter_issued_at)
                        Admin Tata Usaha telah menerbitkan dan mengirim Surat Pengantar ke CDC. Menunggu CDC menerbitkan Surat Permohonan Magang resmi.
                    @else
                        Berkas ketua kelompok ({{ $leaderDocument->student?->name ?? 'Ketua' }}) telah diverifikasi Koordinator dan sedang menunggu Admin TU menerbitkan Surat Pengantar ke CDC.
                    @endif
                </p>
            </div>
            @if($leaderDocument->tu_letter_issued_at && $leaderDocument->tu_letter_path)
                <a href="{{ route('tu.documents.download-cdc-letter', $leaderDocument) }}"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-indigo-200 hover:bg-indigo-50 text-xs font-semibold text-indigo-700 shadow-2xs transition-all text-center shrink-0">
                    <span>Unduh Surat TU (PDF)</span>
                </a>
            @endif
        </div>
    @endif

    {{-- Banner Revisi --}}
    @if($document && $document->status === 'rejected')
        <div class="rounded-2xl p-5 bg-amber-50/80 ring-1 ring-inset ring-amber-600/20 text-amber-900 space-y-3">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div>
                    <p class="font-bold text-sm">Berkas Perlu Revisi</p>
                    <p class="text-xs text-amber-800 mt-1">{{ $document->rejection_note }}</p>
                    <p class="text-xs text-amber-700 mt-1">Anda dapat mengganti file proposal di bawah lalu mengajukan ulang, atau mengganti instansi tujuan.</p>
                </div>
            </div>
            @if(auth()->user()?->currentActiveGroup()?->leader_id === auth()->id() && auth()->user()?->currentActiveGroup()?->latestApplication?->status === 'menunggu')
                <form action="{{ route('documents.switch-company') }}" method="POST" data-confirm="Batalkan pengajuan instansi lama dan cari instansi baru?">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-2xs transition-colors">
                        Batalkan Pengajuan Lama &amp; Ganti Instansi
                    </button>
                </form>
            @endif
        </div>
    @endif

    {{-- 4-Stage Status Stepper (untuk Ketua / Individu, atau menampilkan progres Ketua bagi Anggota) --}}
    @php
        $stepperDoc = (!empty($isNonLeaderMember) && isset($leaderDocument) && $leaderDocument) ? $leaderDocument : $document;
    @endphp
    @if($stepperDoc)
        @php
            $docSteps = [
                'draft'                => 'Draft',
                'submitted'            => 'Diajukan',
                'verified_koordinator' => 'Terverifikasi Koordinator',
                'approved_cdc'         => 'Disetujui CDC',
            ];
            $docStepIndexMap = [
                'draft'                => 1,
                'rejected'             => 1,
                'submitted'            => 2,
                'verified_koordinator' => 3,
                'approved_cdc'         => 4,
            ];
            $docStepNum = $docStepIndexMap[$stepperDoc->status] ?? 1;
            $docProgressClass = match($docStepNum) {
                1       => 'w-0',
                2       => 'w-1/3',
                3       => 'w-2/3',
                default => 'w-full',
            };
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                    {{ !empty($isNonLeaderMember) && isset($leaderDocument) && $leaderDocument ? 'Status Dokumen Kelompok' : 'Status Dokumen' }}
                </p>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 tabular-nums">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                    <span>Tahap {{ $docStepNum }} dari 4</span>
                </span>
            </div>

            <div class="relative py-1">
                <div class="hidden sm:block absolute top-4 left-[12.5%] right-[12.5%] h-0.5 bg-slate-200 z-0 rounded-full overflow-hidden">
                    <div class="h-full bg-emerald-500 transition-all duration-500 {{ $docProgressClass }}"></div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 sm:gap-2 relative">
                    @php $idx = 0; @endphp
                    @foreach($docSteps as $key => $label)
                        @php
                            $idx++;
                            $isPast = $idx < $docStepNum || ($docStepNum === 4 && $idx === 4 && $stepperDoc->status === 'approved_cdc');
                            $isCurrent = $idx === $docStepNum && !($stepperDoc->status === 'approved_cdc' && $idx === 4);
                        @endphp
                        <div class="relative z-10 flex flex-col items-center text-center px-1.5 min-w-0">
                            @if($isPast)
                                <div class="w-8 h-8 rounded-full flex items-center justify-center bg-emerald-50 text-emerald-600 ring-4 ring-white shadow-2xs">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </div>
                                <p class="text-xs font-semibold text-slate-900 mt-2 leading-snug break-words">{{ $label }}</p>
                            @elseif($isCurrent)
                                <div class="w-8 h-8 rounded-full flex items-center justify-center font-semibold text-xs font-sans tabular-nums bg-indigo-600 text-white ring-4 ring-indigo-500/15 shadow-xs">
                                    {{ $idx }}
                                </div>
                                <p class="text-xs font-semibold text-indigo-700 mt-2 leading-snug break-words">{{ $label }}</p>
                            @else
                                <div class="w-8 h-8 rounded-full flex items-center justify-center font-semibold text-xs font-sans tabular-nums bg-white text-slate-400 border border-slate-200 ring-4 ring-white">
                                    {{ $idx }}
                                </div>
                                <p class="text-xs font-medium text-slate-400 mt-2 leading-snug break-words">{{ $label }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            @if(($stepperDoc->tu_letter_issued_at && $stepperDoc->tu_letter_path) || ($stepperDoc->status === 'approved_cdc' && $stepperDoc->introduction_letter_path))
                <div class="pt-3 border-t border-slate-100 flex flex-wrap gap-2.5">
                    @if($stepperDoc->tu_letter_issued_at && $stepperDoc->tu_letter_path)
                        <a href="{{ route('tu.documents.download-cdc-letter', $stepperDoc) }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-800 border border-slate-200 transition-all">
                            <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Unduh Surat Pengantar TU &rarr; CDC (PDF)</span>
                        </a>
                    @endif
                    @if($stepperDoc->status === 'approved_cdc' && $stepperDoc->introduction_letter_path)
                        <a href="{{ route('documents.letter.download', $stepperDoc) }}"
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-xs transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Unduh Surat Permohonan Magang CDC (PDF)</span>
                        </a>
                    @endif
                </div>
            @endif
        </div>
    @endif

    {{-- Upload Form --}}
    @if(!$document || in_array($document->status, ['draft', 'rejected']) || !empty($isNonLeaderMember) || !empty($canReapplyAfterReject))
        @if(!empty($canReapplyAfterReject))
            <div class="rounded-2xl p-5 bg-amber-50/80 ring-1 ring-inset ring-amber-600/20 text-amber-900 space-y-1.5">
                <p class="font-bold text-sm">Unggah Ulang Proposal untuk Pengajuan Baru</p>
                <p class="text-xs text-amber-800 leading-relaxed">
                    Pengajuan magang sebelumnya telah ditolak atau dibatalkan. Anda dapat memperbarui berkas (terutama Proposal Magang) di bawah ini lalu memilih instansi baru di Radar Kuota.
                </p>
            </div>
        @endif
        <form action="{{ route('documents.upload') }}" method="POST" enctype="multipart/form-data"
              class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-5">
            @csrf
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-semibold text-slate-900 tracking-normal">Unggah Dokumen Persyaratan</h2>
                <p class="text-xs text-slate-600 mt-0.5">KRS, CV, Bukti UKT, dan Proposal Magang bersifat wajib sebelum berkas diajukan ke Koordinator. Format: PDF, JPG, PNG, WEBP, DOC, atau DOCX (Maks. 5 MB per file).</p>
            </div>

            @php
                $isProposalRequired = empty($isNonLeaderMember);
                $fileFields = [
                    'krs_file'       => ['KRS Semester Berjalan', 'Kartu Rencana Studi semester aktif', 'PDF / JPG / PNG / WEBP / DOC / DOCX', true],
                    'cv_file'        => ['Curriculum Vitae (CV)', 'CV terbaru yang sudah disiapkan', 'PDF / JPG / PNG / WEBP / DOC / DOCX', true],
                    'ukt_proof_file' => ['Bukti Pembayaran UKT', 'Bukti lunas UKT semester aktif', 'PDF / JPG / PNG / WEBP / DOC / DOCX', true],
                    'proposal_file'  => [
                        'Proposal Magang',
                        $isProposalRequired
                            ? 'Wajib diunggah sebelum diajukan ke Koordinator (dapat juga diunggah saat memilih instansi di Radar Kuota)'
                            : 'Opsional untuk anggota kelompok (Proposal Magang resmi kelompok diajukan oleh Ketua Kelompok)',
                        'PDF / JPG / PNG / WEBP / DOC / DOCX',
                        $isProposalRequired,
                    ],
                ];
            @endphp

            <div class="space-y-3.5">
                @foreach($fileFields as $name => [$label, $desc, $format, $isRequired])
                    <div class="rounded-xl p-4 bg-slate-50/70 border border-slate-200/80 space-y-2.5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <label for="{{ $name }}" class="text-sm font-semibold text-slate-900">
                                    {{ $label }} @if($isRequired)<span class="text-rose-500">*</span>@endif
                                </label>
                                <p class="text-xs text-slate-600 mt-0.5">{{ $desc }}</p>
                            </div>
                            @if($document && $document->$name)
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="inline-flex items-center gap-1.5 text-[11px] px-2.5 py-0.5 rounded-full font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Sudah diunggah</span>
                                    </span>
                                    <a href="{{ route('documents.file.download', [$document, $name]) }}" target="_blank"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-indigo-600 hover:bg-indigo-50 hover:border-indigo-200 shadow-2xs transition-colors">
                                        <span>Lihat File</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
                                    </a>
                                </div>
                            @endif
                        </div>
                        <input type="file" id="{{ $name }}" name="{{ $name }}"
                               accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
                               class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer bg-white border border-slate-200 rounded-xl p-1">
                        <p class="text-[11px] text-slate-400">{{ $format }}</p>
                        @error($name)
                            <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>

            <div class="flex flex-col sm:flex-row gap-3 pt-2">
                <button type="submit"
                        class="flex-1 h-10 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white transition-all shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15">
                    Simpan Berkas
                </button>
            </div>
        </form>

        @if(!empty($isNonLeaderMember))
            <div class="rounded-2xl p-5 bg-indigo-50/70 ring-1 ring-inset ring-indigo-600/20 text-indigo-900 space-y-1.5">
                <p class="font-bold text-xs sm:text-sm">Informasi Anggota Kelompok (Non-Ketua)</p>
                <p class="text-xs text-indigo-900/80 leading-relaxed">
                    Anda tercatat sebagai anggota kelompok <strong class="font-semibold">{{ $activeGroup?->name ?? 'Kelompok Aktif' }}</strong> (Ketua: <strong class="font-semibold">{{ $activeGroup?->leader?->name ?? '-' }}</strong>).
                    Berkas individu Anda cukup disimpan dengan mengklik tombol <strong class="font-semibold">"Simpan Berkas"</strong> di atas. Pengajuan verifikasi resmi ke Koordinator dilakukan melalui akun <strong class="font-semibold">Ketua Kelompok</strong> agar berkas tidak menggantung di luar antrean kelompok.
                </p>
            </div>
        @elseif($document && $document->isComplete() && in_array($document->status, ['draft', 'rejected']))
            @if(!empty($pendingApp))
                <form action="{{ route('documents.submit') }}" method="POST" data-confirm="Pastikan semua berkas sudah benar. Ajukan sekarang?">
                    @csrf
                    <button type="submit"
                            class="w-full py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-sm font-semibold text-white shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all">
                        Ajukan ke Koordinator untuk Diperiksa &rarr;
                    </button>
                </form>
            @else
                <div class="rounded-2xl p-5 bg-amber-50/80 ring-1 ring-inset ring-amber-600/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-bold text-xs sm:text-sm text-amber-900">Pilih Instansi Tujuan Terlebih Dahulu</p>
                        <p class="text-xs text-amber-800 mt-0.5 leading-relaxed">Seluruh 4 berkas sudah lengkap. Pilih instansi magang di Radar Kuota agar berkas otomatis diajukan ke Koordinator beserta instansi tujuannya.</p>
                    </div>
                    <a href="{{ route('companies.index') }}"
                       class="inline-flex items-center justify-center px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition-all whitespace-nowrap shrink-0">
                        Buka Radar Kuota &rarr;
                    </a>
                </div>
            @endif
        @endif
    @endif

    @if(empty($isNonLeaderMember) && empty($canReapplyAfterReject) && $document && in_array($document->status, ['submitted', 'verified_koordinator', 'approved_cdc']))
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 space-y-4 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            <div class="text-center space-y-1">
                <p class="font-bold text-sm text-slate-900">
                    @if($document->status === 'submitted')
                        Menunggu Verifikasi Koordinator Magang Program Studi
                    @elseif($document->status === 'verified_koordinator' && !$document->tu_letter_issued_at)
                        Lolos Verifikasi Koordinator Magang Program Studi &bull; Menunggu Surat Pengantar TU ke CDC
                    @elseif($document->status === 'verified_koordinator')
                        Surat Pengantar TU ke CDC Terbit &bull; Proposal Sedang Diperiksa Career Development Center (CDC)
                    @else
                        Surat Permohonan Magang (CDC) Sudah Terbit
                    @endif
                </p>
                <p class="text-xs text-slate-500">
                    Berkas dikunci sementara selama proses verifikasi. Berikut daftar berkas Anda yang tersimpan:
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-slate-100 text-xs">
                @foreach(['proposal_file' => 'Proposal Magang', 'cv_file' => 'Curriculum Vitae (CV)', 'krs_file' => 'KRS', 'ukt_proof_file' => 'Bukti UKT'] as $field => $label)
                    <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-200/80 flex items-center justify-between gap-2">
                        <span class="font-semibold text-slate-800">{{ $label }}</span>
                        @if($document->$field)
                            <a href="{{ route('documents.file.download', [$document, $field]) }}" target="_blank"
                               class="inline-flex items-center gap-1 font-semibold text-indigo-600 hover:text-indigo-700">
                                <span>Lihat File</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/></svg>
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
