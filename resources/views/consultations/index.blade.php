@extends('layouts.app')

@section('title', 'Bimbingan DPL & Kartu Kendali')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 space-y-1">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                Pembimbingan Akademik Kampus
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">
                Bimbingan DPL &amp; Kartu Kendali
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">
                Catat setiap sesi konsultasi ke Dosen Pembimbing Lapangan (DPL), lampirkan draf bab laporan atau kendala lapangan, pantau balasan arahan DPL, dan cetak Kartu Kendali Bimbingan resmi.
            </p>
        </div>

        @if($application)
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('consultations.export-pdf', [$application, $user]) }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-2 h-10 px-4 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    Cetak Kartu Kendali PDF
                </a>
                <a href="{{ route('reports.index') }}"
                   class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition whitespace-nowrap">
                    Laporan &amp; Sidang
                </a>
            </div>
        @endif
    </div>

    @if(!$application)
        <div class="bg-white rounded-2xl border border-amber-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    <span>Menunggu Penempatan Magang Aktif</span>
                </span>
                <h2 class="font-bold text-sm text-slate-900 pt-0.5">Belum Ada Pengajuan Magang Berstatus Diterima</h2>
                <p class="text-xs text-slate-500">Konsultasi dan Kartu Kendali Bimbingan DPL akan terbuka otomatis setelah pengajuan kelompok Anda berstatus <strong class="text-slate-700">Diterima</strong> oleh instansi mitra.</p>
            </div>
            <a href="{{ route('companies.index') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs shrink-0 transition-all">
                Jelajahi Tempat Magang
            </a>
        </div>
    @else
        {{-- Profil DPL Pembimbing & Statistik Kartu Kendali --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center gap-4">
                @php $dplUser = $application->dpl; @endphp
                @if($dplUser?->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($dplUser->avatar))
                    <a href="{{ asset('storage/' . $dplUser->avatar) }}" target="_blank" rel="noopener noreferrer"
                       data-lightbox-src="{{ asset('storage/' . $dplUser->avatar) }}"
                       data-lightbox-title="Foto Profil DPL — {{ $dplUser->name }}"
                       class="shrink-0 block rounded-xl">
                        <img src="{{ asset('storage/' . $dplUser->avatar) }}" alt="{{ $dplUser->name }}"
                             class="w-12 h-12 rounded-xl object-cover ring-1 ring-slate-200 hover:ring-indigo-400 transition">
                    </a>
                @else
                    <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-700 font-bold text-sm flex items-center justify-center shrink-0 border border-indigo-100">
                        {{ strtoupper(substr($dplUser?->name ?? 'DP', 0, 2)) }}
                    </div>
                @endif
                <div class="min-w-0 flex-1 space-y-0.5">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Dosen Pembimbing Lapangan</span>
                    @if($dplUser)
                        <h2 class="text-sm font-bold text-slate-900 truncate">{{ $dplUser->name }}</h2>
                        <p class="text-xs text-slate-600 truncate">
                            @if($dplUser->nip)
                                <span class="font-mono tabular-nums">NIP {{ $dplUser->nip }}</span> &bull;
                            @endif
                            <span>{{ $application->company?->name ?? 'Mitra Industri' }}</span>
                        </p>
                    @else
                        <h2 class="text-sm font-bold text-amber-700">Menunggu Plotting DPL oleh Koordinator</h2>
                        <p class="text-xs text-slate-500">Catatan bimbingan Anda akan otomatis diteruskan begitu DPL ditetapkan.</p>
                    @endif
                </div>
            </div>

            <div class="lg:col-span-7 grid grid-cols-3 gap-3 sm:gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4 sm:p-5">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Sesi</p>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $stats['total'] }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4 sm:p-5">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Sudah ACC DPL</p>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-emerald-600">{{ $stats['approved'] }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4 sm:p-5">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Menunggu / Revisi</p>
                    <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-amber-600">{{ $stats['pending'] + $stats['revision'] }}</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Kolom Kiri: Form Pengajuan Bimbingan Baru --}}
            <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 sm:p-6 space-y-5">
                <div class="pb-3.5 border-b border-slate-100">
                    <h2 class="text-base font-semibold text-slate-900">Ajukan Catatan Bimbingan Baru</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Kirim progres laporan atau diskusi kendala magang untuk diperiksa DPL.</p>
                </div>

                <form action="{{ route('consultations.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-700">Tanggal Bimbingan <span class="text-rose-500">*</span></label>
                            <input type="date" name="consultation_date" required
                                   max="{{ now()->toDateString() }}"
                                   value="{{ old('consultation_date', now()->toDateString()) }}"
                                   class="w-full h-10 text-xs rounded-xl px-3 bg-slate-50/70 focus:bg-white border border-slate-200 text-slate-900 tabular-nums focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                            @error('consultation_date')
                                <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-700">Metode Bimbingan <span class="text-rose-500">*</span></label>
                            <select name="method" required
                                    class="w-full h-10 text-xs rounded-xl px-3 bg-slate-50/70 focus:bg-white border border-slate-200 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                                @foreach($methods as $mKey => $mLabel)
                                    <option value="{{ $mKey }}" @selected(old('method') === $mKey)>{{ $mLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700">Kategori Pembahasan <span class="text-rose-500">*</span></label>
                        <select name="category" required
                                class="w-full h-10 text-xs rounded-xl px-3 bg-slate-50/70 focus:bg-white border border-slate-200 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                            @foreach($categories as $cKey => $cLabel)
                                <option value="{{ $cKey }}" @selected(old('category', 'progres_magang') === $cKey)>{{ $cLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700">Topik / Judul Bimbingan <span class="text-rose-500">*</span></label>
                        <input type="text" name="topic" required value="{{ old('topic') }}"
                               placeholder="Contoh: Konsultasi Penyusunan BAB III Perancangan Arsitektur API"
                               class="w-full h-10 text-xs rounded-xl px-3.5 bg-slate-50/70 focus:bg-white border border-slate-200 text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                        @error('topic')
                            <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700">Uraian Progres / Pertanyaan Konsultasi <span class="text-rose-500">*</span></label>
                        <textarea name="student_notes" rows="4" required
                                  placeholder="Jelaskan progres yang sudah dikerjakan, poin laporan yang dikonsultasikan, atau kendala yang membutuhkan arahan DPL..."
                                  class="w-full text-xs rounded-xl p-3.5 bg-slate-50/70 focus:bg-white border border-slate-200 text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none leading-relaxed">{{ old('student_notes') }}</textarea>
                        @error('student_notes')
                            <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-slate-700">
                            Lampiran Draf Bab / Bukti <span class="text-slate-400 font-normal">(opsional, PDF/DOCX/Gambar maks. 10 MB)</span>
                        </label>
                        <input type="file" name="attachment_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp"
                               class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer bg-slate-50/70 border border-slate-200 rounded-xl p-1">
                        @error('attachment_file')
                            <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                            class="w-full h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition">
                        Kirim Catatan Bimbingan ke DPL
                    </button>
                </form>
            </div>

            {{-- Kolom Kanan: Riwayat Sesi Bimbingan & Balasan Arahan DPL --}}
            <div class="lg:col-span-7 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-slate-900">Riwayat Konsultasi &amp; Arahan DPL</h2>
                    <span class="text-xs font-medium text-slate-500 font-sans tabular-nums">{{ $consultations->count() }} pertemuan tercatat</span>
                </div>

                @if($consultations->isEmpty())
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-10 text-center space-y-2 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
                        <p class="text-sm font-semibold text-slate-900">Belum ada riwayat bimbingan tercatat</p>
                        <p class="text-xs text-slate-500 max-w-md mx-auto">Isi formulir di sebelah kiri setiap kali Anda melakukan konsultasi progres magang atau penyusunan laporan akhir kepada DPL.</p>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach($consultations as $idx => $item)
                            @php
                                $badge = match($item->status) {
                                    'approved' => ['cls' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'dot' => 'bg-emerald-500', 'lbl' => 'ACC DPL'],
                                    'revision' => ['cls' => 'bg-rose-50 text-rose-700 ring-rose-600/20', 'dot' => 'bg-rose-500', 'lbl' => 'Perlu Tindak Lanjut'],
                                    default    => ['cls' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'dot' => 'bg-amber-500', 'lbl' => 'Menunggu Respon DPL'],
                                };
                                $attExt = strtolower((string) pathinfo((string) $item->attachment_file, PATHINFO_EXTENSION));
                                $isImageAtt = in_array($attExt, ['jpg', 'jpeg', 'png', 'webp'], true);
                            @endphp
                            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 space-y-3.5">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="space-y-1 min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2 text-xs">
                                            <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-semibold font-sans tabular-nums">
                                                Pertemuan #{{ $idx + 1 }}
                                            </span>
                                            <span class="font-semibold text-slate-700 font-sans tabular-nums">
                                                {{ $item->consultation_date->translatedFormat('d M Y') }}
                                            </span>
                                            <span class="text-slate-300">&bull;</span>
                                            <span class="text-slate-500">{{ $item->methodLabel() }}</span>
                                            <span class="text-slate-300">&bull;</span>
                                            <span class="text-slate-500">{{ $item->categoryLabel() }}</span>
                                        </div>
                                        <h3 class="text-sm font-bold text-slate-900 break-words">{{ $item->topic }}</h3>
                                    </div>

                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold ring-1 ring-inset shrink-0 {{ $badge['cls'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $badge['dot'] }}"></span>
                                        <span>{{ $badge['lbl'] }}</span>
                                    </span>
                                </div>

                                <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 text-xs text-slate-700 leading-relaxed whitespace-pre-line">{{ $item->student_notes }}</div>

                                @if($item->attachment_file)
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <a href="{{ route('consultations.attachment', $item) }}" target="_blank" rel="noopener noreferrer"
                                           @if($isImageAtt)
                                               data-lightbox-src="{{ route('consultations.attachment', $item) }}"
                                               data-lightbox-title="Lampiran Bimbingan #{{ $idx + 1 }} — {{ $item->topic }}"
                                           @endif
                                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-indigo-700 transition">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13" />
                                            </svg>
                                            <span>Lihat Lampiran Berkas ({{ strtoupper($attExt ?: 'PDF') }})</span>
                                        </a>
                                    </div>
                                @endif

                                @if($item->dpl_feedback)
                                    <div class="p-3.5 rounded-xl border text-xs space-y-1 {{ $item->status === 'approved' ? 'bg-emerald-50/60 border-emerald-200/80 text-emerald-950' : 'bg-rose-50/60 border-rose-200/80 text-rose-950' }}">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-[11px] font-bold uppercase tracking-wider {{ $item->status === 'approved' ? 'text-emerald-800' : 'text-rose-800' }}">
                                                Arahan / Masukan DPL ({{ $item->dpl?->name ?? $application->dpl?->name ?? 'DPL' }})
                                            </span>
                                            @if($item->reviewed_at)
                                                <span class="text-[11px] text-slate-500 font-sans tabular-nums">
                                                    {{ $item->reviewed_at->translatedFormat('d M Y, H:i') }} WIB
                                                </span>
                                            @endif
                                        </div>
                                        <p class="leading-relaxed whitespace-pre-line">{{ $item->dpl_feedback }}</p>
                                    </div>
                                @endif

                                @if($item->status !== 'approved')
                                    <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                                        <details class="w-full group">
                                            <summary class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 hover:text-indigo-800 cursor-pointer select-none list-none">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                                </svg>
                                                <span>{{ $item->status === 'revision' ? 'Kirim Perbaikan / Tindak Lanjut Bimbingan' : 'Edit Catatan Bimbingan' }}</span>
                                            </summary>

                                            <form action="{{ route('consultations.update', $item) }}" method="POST" enctype="multipart/form-data"
                                                  class="mt-3 p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                                                @csrf
                                                @method('PUT')
                                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                                    <input type="date" name="consultation_date" required max="{{ now()->toDateString() }}"
                                                           value="{{ $item->consultation_date->toDateString() }}"
                                                           class="h-9 rounded-xl px-3 text-xs bg-white border border-slate-200 tabular-nums">
                                                    <select name="method" required class="h-9 rounded-xl px-3 text-xs bg-white border border-slate-200">
                                                        @foreach($methods as $mKey => $mLabel)
                                                            <option value="{{ $mKey }}" @selected($item->method === $mKey)>{{ $mLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                    <select name="category" required class="h-9 rounded-xl px-3 text-xs bg-white border border-slate-200">
                                                        @foreach($categories as $cKey => $cLabel)
                                                            <option value="{{ $cKey }}" @selected($item->category === $cKey)>{{ $cLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <input type="text" name="topic" required value="{{ $item->topic }}"
                                                       class="w-full h-9 rounded-xl px-3 text-xs bg-white border border-slate-200">
                                                <textarea name="student_notes" rows="3" required
                                                          class="w-full rounded-xl p-3 text-xs bg-white border border-slate-200">{{ $item->student_notes }}</textarea>
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <input type="file" name="attachment_file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp"
                                                           class="text-xs text-slate-600">
                                                    <button type="submit"
                                                            class="h-8 px-3.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold transition">
                                                        Simpan &amp; Kirim ke DPL
                                                    </button>
                                                </div>
                                            </form>
                                        </details>

                                        @if($item->status === 'pending')
                                            <form action="{{ route('consultations.destroy', $item) }}" method="POST"
                                                  data-confirm="Hapus catatan pengajuan bimbingan ini?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-700">
                                                    Hapus Ajuan
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
