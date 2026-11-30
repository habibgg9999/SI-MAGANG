@extends('layouts.app')
@section('title', 'Unggah Berkas Persyaratan — SIMAGANG')

@section('content')
{{-- Elevora: bg #F8FAF6, Deep Forest Pine #0E3D32, Soft Sage #EAF2EC --}}
<div style="background:#F8FAF6; min-height:100vh;" class="px-4 py-10">
<div class="max-w-2xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="text-center space-y-1 mb-2">
        <div class="w-14 h-14 rounded-full mx-auto flex items-center justify-center shadow-lg mb-3"
             style="background:linear-gradient(135deg,#0E3D32,#1a6b58);">
            <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0121 9.414V19a2 2 0 01-2 2z"/>
            </svg>
        </div>
        <h1 class="text-2xl font-black tracking-tight" style="color:#0E3D32;">Berkas Persyaratan Magang</h1>
        <p class="text-sm text-slate-500">Unggah 4 dokumen wajib untuk memulai proses pengajuan magang resmi</p>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="rounded-3xl px-5 py-3 text-sm font-semibold text-emerald-800 flex items-center gap-2"
             style="background:#D1FAE5; border:1px solid #6EE7B7;">
            ✅ {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-3xl px-5 py-3 text-sm font-semibold text-rose-700 flex items-center gap-2"
             style="background:#FEE2E2; border:1px solid #FCA5A5;">
            ⚠️ {{ session('error') }}
        </div>
    @endif
    @if($document && $document->status === 'rejected')
        <div class="rounded-3xl px-5 py-4 text-sm" style="background:#FEF3C7; border:1px solid #FCD34D;">
            <p class="font-bold text-amber-800">❌ Dokumen Ditolak</p>
            <p class="text-amber-700 mt-1">{{ $document->rejection_note }}</p>
            <p class="text-xs text-amber-600 mt-1">Perbaiki berkas yang bermasalah lalu ajukan ulang.</p>
        </div>
    @endif

    {{-- Status Tracker --}}
    @if($document)
    <div class="rounded-3xl p-5 shadow-sm" style="background:white; border:1px solid #EAF2EC;">
        <p class="text-xs font-bold uppercase tracking-widest mb-3" style="color:#0E3D32;">Status Dokumen</p>
        <div class="flex items-center gap-2 flex-wrap">
            @php
                $steps = [
                    'draft'                => ['Draft', '📝'],
                    'submitted'            => ['Diajukan', '📤'],
                    'verified_koordinator' => ['✓ Koordinator', '✅'],
                    'approved_cdc'         => ['✓ CDC', '🏆'],
                ];
                $current = $document->status;
                $reached = false;
            @endphp
            @foreach($steps as $key => [$label, $icon])
                @php $active = $key === $current; $past = !$reached && !$active; if($active) $reached = true; @endphp
                <div class="flex items-center gap-1.5">
                    <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold
                        {{ $active ? 'text-white shadow' : ($past ? 'text-slate-400 bg-slate-100' : 'text-slate-400 bg-slate-50') }}"
                        style="{{ $active ? 'background:#0E3D32;' : '' }}">
                        {{ $icon }} {{ $label }}
                    </span>
                    @if(!$loop->last)
                        <svg class="w-3 h-3 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    @endif
                </div>
            @endforeach
        </div>
        @if($document->status === 'approved_cdc' && $document->introduction_letter_path)
            <div class="mt-4">
                <a href="{{ route('documents.letter.download', $document) }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-sm font-bold text-white shadow"
                   style="background:#0E3D32;">
                    ⬇️ Unduh Surat Pengantar Magang (PDF)
                </a>
            </div>
        @endif
    </div>
    @endif

    {{-- Upload Form --}}
    @if(!$document || in_array($document->status, ['draft', 'rejected']))
    <form action="{{ route('documents.upload') }}" method="POST" enctype="multipart/form-data"
          class="rounded-3xl p-7 shadow-sm space-y-5" style="background:white; border:1px solid #EAF2EC;">
        @csrf
        <div class="border-b pb-4 mb-1" style="border-color:#EAF2EC;">
            <h2 class="text-base font-black" style="color:#0E3D32;">Unggah Dokumen Wajib</h2>
            <p class="text-xs text-slate-500 mt-0.5">Semua berkas bersifat wajib. Format: PDF / JPG / PNG / DOC maks 4 MB.</p>
        </div>

        @php
            $fileFields = [
                'krs_file'       => ['KRS Semester Berjalan', 'Kartu Rencana Studi semester aktif', 'PDF / JPG / PNG'],
                'cv_file'        => ['Curriculum Vitae (CV)', 'CV terbaru yang sudah disiapkan', 'PDF / DOC / DOCX'],
                'proposal_file'  => ['Proposal Magang', 'Draft proposal rencana kerja magang', 'PDF / DOC / DOCX'],
                'ukt_proof_file' => ['Bukti Pembayaran UKT', 'Bukti lunas UKT semester aktif', 'PDF / JPG / PNG'],
            ];
        @endphp

        @foreach($fileFields as $name => [$label, $desc, $format])
        <div class="rounded-2xl p-4 space-y-2" style="background:#F8FAF6; border:1px solid #EAF2EC;">
            <div class="flex items-start justify-between">
                <div>
                    <label for="{{ $name }}" class="text-sm font-bold" style="color:#0E3D32;">
                        {{ $label }} <span class="text-rose-500">*</span>
                    </label>
                    <p class="text-xs text-slate-500">{{ $desc }}</p>
                </div>
                @if($document && $document->$name)
                    <span class="text-xs px-2 py-1 rounded-full font-semibold text-emerald-700"
                          style="background:#D1FAE5;">✓ Sudah diunggah</span>
                @endif
            </div>
            <input type="file" id="{{ $name }}" name="{{ $name }}"
                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                   class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0
                          file:text-xs file:font-bold file:text-white cursor-pointer"
                   style="file:background:#0E3D32;">
            <p class="text-xs text-slate-400">{{ $format }}</p>
            @error($name)
                <p class="text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
        @endforeach

        <button type="submit" class="w-full py-3 rounded-full text-sm font-extrabold text-white shadow-lg"
                style="background:#0E3D32;">
            💾 Simpan Berkas
        </button>
    </form>

    {{-- Tombol Ajukan (jika semua file sudah ada) --}}
    @if($document && $document->isComplete() && $document->status === 'draft')
    <form action="{{ route('documents.submit') }}" method="POST">
        @csrf
        <button type="submit" class="w-full py-3.5 rounded-full text-sm font-extrabold text-white shadow-xl"
                style="background:linear-gradient(135deg,#0E3D32,#1a6b58);"
                onclick="return confirm('Pastikan semua berkas sudah benar. Ajukan sekarang?')">
            📤 Ajukan ke Koordinator untuk Diperiksa
        </button>
    </form>
    @endif
    @endif

    {{-- Status Sudah Submitted --}}
    @if($document && in_array($document->status, ['submitted', 'verified_koordinator']))
    <div class="rounded-3xl p-6 text-center shadow-sm" style="background:#EAF2EC; border:1px solid #c3dfc9;">
        <p class="text-2xl mb-2">⏳</p>
        <p class="font-bold" style="color:#0E3D32;">
            {{ $document->status === 'submitted' ? 'Menunggu verifikasi Koordinator...' : 'Diteruskan ke CDC untuk persetujuan akhir' }}
        </p>
        <p class="text-xs text-slate-500 mt-1">Anda akan mendapat notifikasi setelah proses selesai.</p>
    </div>
    @endif

</div>
</div>
@endsection
