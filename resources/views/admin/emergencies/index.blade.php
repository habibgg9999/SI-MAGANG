@extends('layouts.app')

@section('title', 'Laporan Darurat Mahasiswa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 space-y-1.5">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold uppercase tracking-wider bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 whitespace-nowrap">
                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                Kanal Rahasia &mdash; Khusus Koordinator Magang Program Studi
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Laporan Darurat Mahasiswa</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Pantau dan tindak lanjuti laporan kendala berat atau insiden di lokasi mitra secara konfidensial.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}"
           class="inline-flex items-center gap-2 px-4 h-10 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-xs self-start sm:self-auto whitespace-nowrap shrink-0">
            <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Dashboard
        </a>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Laporan Terbuka</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-rose-600">{{ $stats['open'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Sedang Ditindaklanjuti</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-amber-600">{{ $stats['in_review'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Selesai Ditangani</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-emerald-600">{{ $stats['resolved'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
    </div>

    {{-- Complaints Feed --}}
    <div class="space-y-4">
        @forelse ($complaints as $complaint)
            @php
                $badge = match ($complaint->status) {
                    'resolved' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                    'in_review' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
                    default => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
                };
                $dot = match ($complaint->status) {
                    'resolved' => 'bg-emerald-500',
                    'in_review' => 'bg-amber-500',
                    default => 'bg-rose-500',
                };
                $label = match ($complaint->status) {
                    'resolved' => 'Selesai',
                    'in_review' => 'Ditinjau',
                    default => 'Terbuka',
                };
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div class="min-w-0 flex-1 space-y-1">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h3 class="text-base font-semibold tracking-normal text-slate-900 break-words">{{ $complaint->title }}</h3>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap shrink-0 {{ $badge }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $dot }}"></span>
                                {{ $label }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                            <span>Pelapor: <span class="font-medium text-slate-700">{{ $complaint->student?->name ?? '-' }}</span></span>
                            <span>Mitra: <span class="font-medium text-slate-700">{{ $complaint->company?->name ?? '-' }}</span></span>
                            <span class="font-sans tabular-nums">{{ $complaint->created_at->diffForHumans() }}</span>
                        </div>
                    </div>

                    @if ($complaint->attachment_file)
                        @php
                            $attExt = strtolower((string) pathinfo($complaint->attachment_file, PATHINFO_EXTENSION));
                            $isImageAttachment = in_array($attExt, ['jpg', 'jpeg', 'png', 'webp'], true);
                            $attUrl = route('admin.emergencies.attachment', $complaint);
                        @endphp
                        <div class="flex items-center gap-2.5 shrink-0">
                            @if ($isImageAttachment)
                                <a href="{{ $attUrl }}" target="_blank" rel="noopener noreferrer"
                                   data-lightbox-src="{{ $attUrl }}"
                                   data-lightbox-title="Lampiran Pengaduan — {{ $complaint->title }}"
                                   title="Klik untuk memperbesar lampiran"
                                   class="shrink-0 group block">
                                    <img src="{{ $attUrl }}" alt="Lampiran {{ $complaint->title }}"
                                         class="h-12 w-16 object-cover rounded-xl ring-1 ring-slate-200 group-hover:ring-indigo-400 transition shadow-2xs">
                                </a>
                            @endif
                            <a href="{{ $attUrl }}" target="_blank" rel="noopener noreferrer"
                               @if($isImageAttachment)
                                   data-lightbox-src="{{ $attUrl }}"
                                   data-lightbox-title="Lampiran Pengaduan — {{ $complaint->title }}"
                               @endif
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-slate-50 border border-slate-200 rounded-xl hover:bg-slate-100 transition shrink-0">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13" />
                                </svg>
                                Lihat Lampiran
                            </a>
                        </div>
                    @endif
                </div>

                <div class="bg-slate-50/70 rounded-xl border border-slate-200/70 p-4 text-sm text-slate-700 whitespace-pre-line">
                    {{ $complaint->description }}
                </div>

                @if ($complaint->coordinator_response)
                    <div class="bg-indigo-50/60 border border-indigo-200/70 rounded-xl p-4 space-y-1">
                        <p class="text-xs font-semibold text-indigo-800">Tanggapan Koordinator</p>
                        <p class="text-sm text-indigo-950 whitespace-pre-line">{{ $complaint->coordinator_response }}</p>
                    </div>
                @endif

                @if ($complaint->status !== 'resolved')
                    <details class="mt-4 pt-4 border-t border-slate-100 group">
                        <summary class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 cursor-pointer list-none select-none shadow-xs transition">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                            </svg>
                            Tindak Lanjuti Laporan
                        </summary>
                        <form action="{{ route('admin.emergencies.respond', $complaint) }}" method="POST"
                              class="mt-3 p-4 bg-slate-50/70 rounded-xl border border-slate-200/80 space-y-3">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Perbarui Status</label>
                                    <select name="status" required
                                            class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                                        <option value="in_review" @selected($complaint->status === 'in_review')>Sedang Ditinjau</option>
                                        <option value="resolved">Selesai Ditangani</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Catatan / Solusi Koordinator</label>
                                    <textarea name="coordinator_response" rows="2" required
                                              placeholder="Tuliskan langkah penyelesaian atau arahan untuk mahasiswa..."
                                              class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">{{ $complaint->coordinator_response }}</textarea>
                                </div>
                            </div>
                            <div class="flex justify-end">
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs transition">
                                    Simpan Tindak Lanjut
                                </button>
                            </div>
                        </form>
                    </details>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] py-16 px-6 text-center space-y-3">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <p class="text-sm font-semibold text-slate-900">Tidak ada laporan darurat masuk</p>
                <p class="text-xs text-slate-500">Seluruh aktivitas magang mahasiswa berlangsung aman dan terkendali.</p>
            </div>
        @endforelse
    </div>

    @if ($complaints->hasPages())
        <div class="pt-2">
            {{ $complaints->links() }}
        </div>
    @endif
</div>
@endsection
