@extends('layouts.app')

@section('title', 'Validasi Logbook — Portal Mentor')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Pembimbing Lapangan (Mentor Industri)</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Validasi &amp; Riwayat Logbook</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Seluruh catatan aktivitas harian mahasiswa bimbingan Anda.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto shrink-0">
            @if(($pendingTotal ?? 0) > 0)
                <form action="{{ route('mentor.logbooks.acknowledge-bulk') }}" method="POST"
                      data-confirm="Konfirmasi seluruh {{ $pendingTotal }} logbook yang masih menunggu{{ $studentId ? ' untuk mahasiswa terpilih' : ' dari semua mahasiswa bimbingan' }}?">
                    @csrf
                    @if($studentId)
                        <input type="hidden" name="student_id" value="{{ $studentId }}">
                    @endif
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 h-10 px-4 text-xs sm:text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-xs transition whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        Konfirmasi Seluruhnya ({{ $pendingTotal }})
                    </button>
                </form>
            @endif
            <a href="{{ route('mentor.dashboard') }}"
               class="inline-flex items-center gap-1.5 h-10 px-4 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-xs whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Kembali ke Dashboard
            </a>
        </div>
    </div>

    {{-- Filter --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4">
        <form method="GET" class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3">
            <div class="flex-1 min-w-0">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Mahasiswa Bimbingan</label>
                <select name="student_id"
                        class="w-full h-10 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                    <option value="">Semua Mahasiswa Bimbingan</option>
                    @foreach($studentsList as $st)
                        <option value="{{ $st->id }}" @selected((string)$studentId === (string)$st->id)>{{ $st->name }} ({{ $st->nim ?? '-' }})</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:w-56">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Status Konfirmasi</label>
                <select name="status"
                        class="w-full h-10 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                    <option value="">Semua Status</option>
                    <option value="pending" @selected($status === 'pending')>Menunggu Konfirmasi</option>
                    <option value="acknowledged" @selected($status === 'acknowledged')>Sudah Diakui</option>
                </select>
            </div>
            <button type="submit"
                    class="h-10 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-xs transition whitespace-nowrap shrink-0">
                Filter
            </button>
        </form>
    </div>

    {{-- Logbook Feed --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="divide-y divide-slate-100">
            @forelse($logbooks as $log)
                <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-start justify-between gap-4 hover:bg-slate-50/50 transition">
                    <div class="space-y-2 flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="font-semibold text-slate-900 break-words">{{ $log->student?->name ?? '-' }}</span>
                            <span class="text-slate-300">&bull;</span>
                            <span class="font-medium font-sans tabular-nums text-slate-700">{{ \Carbon\Carbon::parse($log->date)->translatedFormat('d F Y') }}</span>
                            @if($log->time_in)
                                <span class="font-sans tabular-nums text-slate-500">{{ $log->time_in }} &ndash; {{ $log->time_out ?? '...' }}</span>
                            @endif
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-slate-100 text-slate-700 whitespace-nowrap shrink-0">
                                {{ $log->attendance_status }}
                            </span>
                            @if($log->is_acknowledged)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 whitespace-nowrap shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Diakui
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 whitespace-nowrap shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    Menunggu
                                </span>
                            @endif
                        </div>
                        <p class="text-sm text-slate-600 leading-relaxed break-words">{{ $log->activity_description }}</p>
                        @if($log->photo_proof && \Illuminate\Support\Facades\Storage::disk('public')->exists($log->photo_proof))
                            <div class="pt-1">
                                <a href="{{ asset('storage/' . $log->photo_proof) }}" target="_blank" rel="noopener noreferrer"
                                   data-lightbox-src="{{ asset('storage/' . $log->photo_proof) }}"
                                   data-lightbox-title="Bukti Logbook — {{ $log->student?->name ?? 'Mahasiswa' }} ({{ \Carbon\Carbon::parse($log->date)->translatedFormat('d M Y') }})"
                                   title="Klik untuk memperbesar foto bukti"
                                   class="inline-block group">
                                    <img src="{{ asset('storage/' . $log->photo_proof) }}" alt="Bukti Logbook {{ $log->student?->name ?? 'Mahasiswa' }}"
                                         class="h-20 w-32 object-cover rounded-xl border border-slate-200 group-hover:border-indigo-400 hover:opacity-95 transition">
                                </a>
                            </div>
                        @elseif($log->photo_proof)
                            <div class="pt-1">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-500 text-[11px] font-medium border border-slate-200/80">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                    </svg>
                                    Foto bukti tidak tersedia di penyimpanan
                                </span>
                            </div>
                        @endif
                    </div>

                    @if(!$log->is_acknowledged)
                        <form action="{{ route('mentor.logbook.acknowledge', $log) }}" method="POST" class="shrink-0">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition whitespace-nowrap shrink-0">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                                Konfirmasi
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="px-6 py-14 text-center text-sm text-slate-500">Belum ada entri logbook yang sesuai filter.</div>
            @endforelse
        </div>

        @if($logbooks->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40">
                {{ $logbooks->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
