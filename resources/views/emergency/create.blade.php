@extends('layouts.app')

@section('title', 'Pengaduan Darurat Magang')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    <div class="max-w-3xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="min-w-0">
        <span class="text-[11px] font-semibold uppercase tracking-wider text-rose-600">
            Kanal Rahasia
        </span>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
            Pengaduan Darurat Magang
        </h1>
        <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
            Saluran pelaporan resmi dan terlindungi apabila terjadi kendala serius atau pelanggaran etika di tempat magang.
        </p>
    </div>

    {{-- Confidentiality Assurance --}}
    <div class="rounded-2xl p-5 bg-white border border-rose-200/80 ring-1 ring-rose-500/10 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] flex items-start gap-3.5">
        <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-600/20 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>
        <div class="space-y-1">
            <p class="font-bold text-slate-900 text-sm">Laporan Bersifat Rahasia</p>
            <p class="text-xs text-slate-600 leading-relaxed">
                Laporan ini hanya dapat diakses oleh <strong class="font-semibold text-slate-900">Koordinator Magang Program Studi</strong>.
                Pembimbing Lapangan (Mentor Industri) dan Dosen Pembimbing Lapangan (DPL) <strong class="font-semibold text-slate-900">tidak memiliki akses</strong> ke isi laporan maupun lampiran ini.
            </p>
        </div>
    </div>

    @if(!$application)
        <div class="bg-white rounded-2xl border border-amber-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    <span>Menunggu Penempatan Aktif</span>
                </span>
                <h2 class="font-bold text-sm text-slate-900 pt-0.5">Belum Ada Pengajuan Magang Aktif</h2>
                <p class="text-xs text-slate-500">Formulir pengaduan darurat hanya aktif saat Anda sedang menjalani magang (pengajuan berstatus <strong class="text-slate-700">Diterima</strong>).</p>
            </div>
            <a href="{{ route('companies.index') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs shrink-0 transition-all">
                Jelajahi Tempat Magang
            </a>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 sm:p-7">
            <form action="{{ route('emergency.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                <input type="hidden" name="application_id" value="{{ $application->id }}">

                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                        Judul Masalah <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="title" required placeholder="Contoh: Perlakuan tidak wajar atau pelanggaran jam kerja"
                           value="{{ old('title') }}"
                           class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-900 focus:border-rose-500 focus:ring-4 focus:ring-rose-500/15 focus:outline-none transition-all">
                    @error('title') <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                        Deskripsi Kendala <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="description" rows="6" required
                              placeholder="Ceritakan kronologi secara objektif: apa yang terjadi, waktu kejadian, dan pihak terkait (minimal 20 karakter)..."
                              class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-900 focus:border-rose-500 focus:ring-4 focus:ring-rose-500/15 focus:outline-none transition-all">{{ old('description') }}</textarea>
                    @error('description') <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                        Bukti Lampiran <span class="text-slate-400 font-normal normal-case">(opsional &mdash; foto / dokumen / rekaman video)</span>
                    </label>
                    <input type="file" name="attachment_file" accept=".pdf,.jpg,.jpeg,.png,.mp4"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-rose-50 file:text-rose-700 hover:file:bg-rose-100 cursor-pointer bg-slate-50/70 border border-slate-200 rounded-xl p-1">
                    <p class="text-[11px] text-slate-400">Format: PDF, JPG, PNG, MP4 (maks. 10 MB)</p>
                    @error('attachment_file') <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-4">
                    <span class="text-[11px] text-slate-400">Ditangani langsung oleh Koordinator Program Magang.</span>
                    <button type="submit" onclick="return confirm('Kirim laporan ini ke Koordinator Magang?')"
                            class="px-5 py-2.5 rounded-xl font-semibold text-white text-xs sm:text-sm shadow-xs bg-rose-600 hover:bg-rose-700 focus:outline-none focus:ring-4 focus:ring-rose-500/15 transition-all shrink-0">
                        Kirim Laporan Darurat
                    </button>
                </div>
            </form>
        </div>
    @endif
    </div>
</div>
@endsection
