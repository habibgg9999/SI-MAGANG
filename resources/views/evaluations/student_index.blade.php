@extends('layouts.app')

@section('title', 'Nilai & Transkrip Magang — SIMAGANG')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-black text-slate-900">Nilai & Transkrip Magang</h1>
        <p class="text-sm text-slate-500">Rekap penilaian gabungan dari Mentor Industri (50%) dan Dosen Pembimbing Lapangan (50%).</p>
    </div>

    @if(session('error'))
        <div class="rounded-2xl p-4 bg-rose-50 border border-rose-200 text-sm font-semibold text-rose-800">{{ session('error') }}</div>
    @endif

    @forelse($evaluations as $eval)
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="font-bold text-lg text-slate-900">{{ $eval->application?->company?->name ?? 'Instansi Mitra' }}</h2>
                    <p class="text-xs text-slate-500">DPL: {{ $eval->application?->dpl?->name ?? '-' }} | Mentor: {{ $eval->application?->mentor?->name ?? '-' }}</p>
                </div>
                @if($eval->isFullyEvaluated())
                    <a href="{{ route('student.evaluations.transcript', $eval) }}"
                       class="inline-flex items-center px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                        Unduh Transkrip PDF
                    </a>
                @else
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Penilaian Belum Lengkap</span>
                @endif
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-center">
                <div class="p-3 rounded-xl bg-slate-50">
                    <div class="text-[11px] text-slate-500 font-semibold">Nilai Mentor (50%)</div>
                    <div class="text-xl font-black text-slate-900 mt-1">{{ $eval->mentor_final_score ?? '-' }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50">
                    <div class="text-[11px] text-slate-500 font-semibold">Nilai DPL (50%)</div>
                    <div class="text-xl font-black text-slate-900 mt-1">{{ $eval->dpl_final_score ?? '-' }}</div>
                </div>
                <div class="p-3 rounded-xl bg-blue-50">
                    <div class="text-[11px] text-blue-600 font-semibold">Nilai Akhir</div>
                    <div class="text-xl font-black text-blue-900 mt-1">{{ $eval->final_combined_score ?? '-' }}</div>
                </div>
                <div class="p-3 rounded-xl bg-emerald-50">
                    <div class="text-[11px] text-emerald-700 font-semibold">Huruf Mutu</div>
                    <div class="text-xl font-black text-emerald-900 mt-1">{{ $eval->grade_letter ?? '-' }}</div>
                </div>
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-400">
            Belum ada data penilaian magang untuk akun Anda.
        </div>
    @endforelse
</div>
@endsection
