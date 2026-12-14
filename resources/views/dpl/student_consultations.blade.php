@extends('layouts.app')

@section('title', 'Kartu Kendali Bimbingan — ' . $student->name)

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 space-y-1">
            <a href="{{ route('dpl.consultations.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Semua Bimbingan Mahasiswa
            </a>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">
                Riwayat &amp; Kartu Kendali Bimbingan — {{ $student->name }}
            </h1>
            <p class="text-sm text-slate-600 flex flex-wrap items-center gap-2">
                <span class="font-mono tabular-nums text-xs px-2 py-0.5 rounded-md bg-slate-100 text-slate-700">NIM: {{ $student->nim ?? '-' }}</span>
                <span>&bull;</span>
                <span class="font-medium text-slate-800">{{ $application->group?->name ?? 'Kelompok' }}</span>
                <span>&bull;</span>
                <span>{{ $application->company?->name ?? 'Mitra Industri' }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('consultations.export-pdf', [$application, $student]) }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-2 h-10 px-4 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Cetak Kartu Kendali PDF
            </a>
            <a href="{{ route('dpl.attendance', [$application, $student]) }}"
               class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition whitespace-nowrap">
                Kehadiran Harian
            </a>
        </div>
    </div>

    {{-- Statistik --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Pertemuan</p>
            <p class="mt-1.5 text-2xl font-bold font-sans tabular-nums text-slate-900">{{ $stats['total'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Sudah ACC DPL</p>
            <p class="mt-1.5 text-2xl font-bold font-sans tabular-nums text-emerald-600">{{ $stats['approved'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Menunggu Respon</p>
            <p class="mt-1.5 text-2xl font-bold font-sans tabular-nums text-amber-600">{{ $stats['pending'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Perlu Tindak Lanjut</p>
            <p class="mt-1.5 text-2xl font-bold font-sans tabular-nums text-rose-600">{{ $stats['revision'] }}</p>
        </div>
    </div>

    {{-- Timeline Kronologis --}}
    @if($consultations->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center space-y-2 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            <p class="text-sm font-semibold text-slate-900">Mahasiswa ini belum mengajukan catatan bimbingan</p>
            <p class="text-xs text-slate-500">Riwayat pertemuan konsultasi akan muncul secara berurutan di halaman ini.</p>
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
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="space-y-1 min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="px-2.5 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-semibold font-sans tabular-nums">
                                    Pertemuan #{{ $idx + 1 }}
                                </span>
                                <span class="font-semibold text-slate-700 font-sans tabular-nums">{{ $item->consultation_date->translatedFormat('d F Y') }}</span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="text-slate-500">{{ $item->methodLabel() }}</span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="text-slate-500">{{ $item->categoryLabel() }}</span>
                            </div>
                            <h3 class="text-base font-semibold text-slate-900 break-words">{{ $item->topic }}</h3>
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold ring-1 ring-inset shrink-0 {{ $badge['cls'] }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $badge['dot'] }}"></span>
                            <span>{{ $badge['lbl'] }}</span>
                        </span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 text-xs text-slate-700 leading-relaxed whitespace-pre-line">{{ $item->student_notes }}</div>

                    @if($item->attachment_file)
                        <div>
                            <a href="{{ route('consultations.attachment', $item) }}" target="_blank" rel="noopener noreferrer"
                               @if($isImageAtt)
                                   data-lightbox-src="{{ route('consultations.attachment', $item) }}"
                                   data-lightbox-title="Lampiran Pertemuan #{{ $idx + 1 }} — {{ $student->name }}"
                               @endif
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-indigo-700 transition">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13" />
                                </svg>
                                <span>Lihat Lampiran ({{ strtoupper($attExt ?: 'PDF') }})</span>
                            </a>
                        </div>
                    @endif

                    <form action="{{ route('dpl.consultations.respond', $item) }}" method="POST"
                          class="bg-slate-50/70 rounded-xl border border-slate-200/70 p-3.5 flex flex-col lg:flex-row gap-2.5 items-stretch lg:items-center">
                        @csrf
                        <input type="text" name="dpl_feedback" value="{{ $item->dpl_feedback }}"
                               placeholder="Tuliskan arahan / catatan bimbingan DPL..."
                               class="flex-1 min-w-0 h-10 bg-white border border-slate-200 rounded-xl px-3.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="submit" name="status" value="approved"
                                    class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition whitespace-nowrap">
                                ACC Bimbingan
                            </button>
                            <button type="submit" name="status" value="revision"
                                    class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition whitespace-nowrap">
                                Minta Tindak Lanjut
                            </button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
