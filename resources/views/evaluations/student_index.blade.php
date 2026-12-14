@extends('layouts.app')

@section('title', 'Nilai & Transkrip Magang')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    <div class="min-w-0">
        <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">Evaluasi Akademik</span>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">Nilai &amp; Transkrip Magang</h1>
        <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">Rekap penilaian gabungan Pembimbing Lapangan (Mentor Industri) (<span class="font-sans font-semibold tabular-nums">50%</span>) dan Dosen Pembimbing Lapangan (DPL) (<span class="font-sans font-semibold tabular-nums">50%</span>) beserta konversi SKS MBKM.</p>
    </div>

    @forelse($evaluations as $eval)
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div class="min-w-0">
                    <h2 class="text-base font-semibold tracking-normal text-slate-900 break-words">{{ $eval->application?->company?->name ?? 'Instansi Mitra' }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5 truncate">
                        DPL: <strong class="font-semibold text-slate-700">{{ $eval->application?->dpl?->name ?? '-' }}</strong>
                        &bull;
                        Mentor: <strong class="font-semibold text-slate-700">{{ $eval->application?->mentor?->name ?? '-' }}</strong>
                    </p>
                </div>
                @if($eval->isFullyEvaluated())
                    <a href="{{ route('student.evaluations.transcript', $eval) }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center gap-2 px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Unduh Transkrip PDF (QR Code)</span>
                    </a>
                @else
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 whitespace-nowrap shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        <span>Penilaian Belum Lengkap</span>
                    </span>
                @endif
            </div>

            {{-- Rincian Komponen & Hasil Akhir --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="min-w-0 p-4 rounded-xl bg-slate-50/70 border border-slate-200/80 space-y-1">
                    <div class="text-[11px] text-slate-500 font-semibold uppercase tracking-wider">Nilai Mentor (50%)</div>
                    <div class="text-2xl font-bold text-slate-900 font-sans tabular-nums tracking-tight">
                        {{ $eval->mentor_final_score !== null ? number_format($eval->mentor_final_score, 2) : '-' }}
                    </div>
                    <p class="text-[11px] text-slate-500 font-sans tabular-nums">
                        Soft: {{ $eval->mentor_softskills_score ?? '-' }} &bull; Hard: {{ $eval->mentor_hardskills_score ?? '-' }}
                    </p>
                </div>

                <div class="min-w-0 p-4 rounded-xl bg-slate-50/70 border border-slate-200/80 space-y-1">
                    <div class="text-[11px] text-slate-500 font-semibold uppercase tracking-wider">Nilai DPL (50%)</div>
                    <div class="text-2xl font-bold text-slate-900 font-sans tabular-nums tracking-tight">
                        {{ $eval->dpl_final_score !== null ? number_format($eval->dpl_final_score, 2) : '-' }}
                    </div>
                    <p class="text-[11px] text-slate-500 font-sans tabular-nums">
                        Log: {{ $eval->dpl_logbook_score ?? '-' }} &bull; Lap: {{ $eval->dpl_report_score ?? '-' }} &bull; Sid: {{ $eval->dpl_defense_score ?? '-' }}
                    </p>
                </div>

                <div class="min-w-0 p-4 rounded-xl bg-indigo-50/70 ring-1 ring-inset ring-indigo-600/20 space-y-1">
                    <div class="text-[11px] text-indigo-700 font-semibold uppercase tracking-wider">Nilai Akhir Gabungan</div>
                    <div class="text-2xl font-bold text-indigo-900 font-sans tabular-nums tracking-tight">
                        {{ $eval->final_combined_score !== null ? number_format($eval->final_combined_score, 2) : '-' }}
                    </div>
                    <p class="text-[11px] text-indigo-700/80">Akumulasi bobot seimbang</p>
                </div>

                <div class="min-w-0 p-4 rounded-xl bg-emerald-50/70 ring-1 ring-inset ring-emerald-600/20 space-y-1">
                    <div class="text-[11px] text-emerald-700 font-semibold uppercase tracking-wider">Grade &amp; Konversi MBKM</div>
                    <div class="flex flex-wrap items-baseline gap-2">
                        <span class="text-2xl font-bold text-emerald-900 font-sans tracking-tight">{{ $eval->grade_letter ?? '-' }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-white text-emerald-700 ring-1 ring-inset ring-emerald-600/20 font-sans tabular-nums whitespace-nowrap">
                            {{ $eval->mbkm_credits_converted ?? 20 }} SKS
                        </span>
                    </div>
                    <p class="text-[11px] text-emerald-700/80">Konversi {{ $eval->mbkm_credits_converted ?? 20 }} SKS MBKM</p>
                </div>
            </div>

            @if($eval->mentor_notes)
                <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-200/70 text-xs text-slate-600">
                    <span class="font-semibold text-slate-800 block mb-0.5">Catatan Mentor Industri:</span>
                    {{ $eval->mentor_notes }}
                </div>
            @endif
        </div>
    @empty
        <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center space-y-2 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <p class="text-sm font-semibold text-slate-700">Belum ada data penilaian magang untuk akun Anda.</p>
            <p class="text-xs text-slate-400">Nilai akan muncul setelah Mentor Industri dan DPL menginput evaluasi akhir.</p>
        </div>
    @endforelse
</div>
@endsection
