@extends('layouts.app')

@section('title', 'Pengaduan Darurat Magang')

@section('content')
<div class="px-6 sm:px-8 pt-6 pb-12 space-y-6 max-w-3xl">

    {{-- Header --}}
    <div>
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-rose-600">
            Kanal Rahasia
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
            Pengaduan Darurat Magang
        </h1>
        <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">
            Gunakan formulir ini jika Anda mengalami kendala serius atau perlakuan tidak wajar di tempat magang.
        </p>
    </div>

    {{-- Disclaimer Kerahasiaan --}}
    <div class="rounded-2xl p-5 border border-rose-200 bg-rose-50/70">
        <p class="font-bold text-rose-800 text-sm">Laporan Bersifat Rahasia</p>
        <p class="text-xs text-rose-700 mt-1 leading-relaxed">
            Laporan ini hanya akan dilihat oleh <strong>Koordinator Magang</strong>.
            Mentor industri dan Dosen Pembimbing Lapangan (DPL) <strong>tidak memiliki akses</strong> ke laporan ini.
        </p>
    </div>

    @if(!$application)
        <div class="bg-white rounded-2xl border border-amber-200 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                    Menunggu Penempatan Aktif
                </span>
                <h2 class="font-bold text-sm text-slate-900 pt-1">Belum Ada Pengajuan Magang Aktif</h2>
                <p class="text-xs text-slate-500">Formulir pengaduan darurat hanya aktif saat Anda sedang menjalani magang (pengajuan berstatus <strong>Diterima</strong>).</p>
            </div>
            <a href="{{ route('companies.index') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white text-xs font-bold shrink-0 transition-all">
                Jelajahi Tempat Magang
            </a>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
            <form action="{{ route('emergency.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                <input type="hidden" name="application_id" value="{{ $application->id }}">

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider mb-1.5 text-slate-700">
                        Judul Masalah <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="title" required placeholder="Contoh: Perlakuan tidak wajar dari atasan"
                           value="{{ old('title') }}"
                           class="w-full border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-rose-500">
                    @error('title') <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider mb-1.5 text-slate-700">
                        Deskripsi Kendala <span class="text-rose-500">*</span>
                    </label>
                    <textarea name="description" rows="6" required
                              placeholder="Ceritakan secara detail apa yang terjadi, kapan, dan siapa yang terlibat (minimal 20 karakter)..."
                              class="w-full border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500 focus:border-rose-500">{{ old('description') }}</textarea>
                    @error('description') <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider mb-1.5 text-slate-700">
                        Bukti Lampiran <span class="text-slate-400 font-normal normal-case">(opsional — foto/dokumen/video)</span>
                    </label>
                    <input type="file" name="attachment_file" accept=".pdf,.jpg,.jpeg,.png,.mp4"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-rose-50 file:text-rose-700 hover:file:bg-rose-100 cursor-pointer">
                    <p class="text-[11px] text-slate-400 mt-1">Format: PDF, JPG, PNG, MP4 (maks. 10 MB)</p>
                    @error('attachment_file') <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <button type="submit" onclick="return confirm('Kirim laporan ini ke Koordinator Magang?')"
                        class="w-full py-2.5 rounded-xl font-bold text-white text-sm shadow-sm bg-rose-600 hover:bg-rose-700 transition-all">
                    Kirim Laporan Darurat
                </button>
            </form>
        </div>
    @endif

</div>
@endsection
