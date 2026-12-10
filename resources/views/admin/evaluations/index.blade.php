@extends('layouts.app')

@section('title', 'Rekap Nilai Magang Internal Prodi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="min-w-0 space-y-1">
            <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                </svg>
                <span>Koordinator Magang Program Studi</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Rekap Nilai Magang Internal Prodi</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Arsip nilai Pembimbing Lapangan (Mentor Industri), nilai Dosen Pembimbing Lapangan (DPL), huruf mutu, dan ekuivalensi SKS MBKM.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('admin.evaluations.export-csv', request()->query()) }}"
               class="inline-flex items-center gap-1.5 px-3.5 h-10 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-xs whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Ekspor CSV
            </a>
            <a href="{{ route('admin.evaluations.export-excel', request()->query()) }}"
               class="inline-flex items-center gap-1.5 px-3.5 h-10 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl hover:bg-emerald-100/70 transition whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m.75 12l3 3m0 0l3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
                Ekspor Excel
            </a>
            <a href="{{ route('admin.evaluations.export-pdf', request()->query()) }}" target="_blank"
               class="inline-flex items-center gap-1.5 px-3.5 h-10 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs transition whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                </svg>
                Cetak PDF
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Rekaman Nilai</p>
            <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $stats['total'] }}</p>
        </div>
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nilai Final Lengkap</p>
            <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-emerald-600">{{ $stats['complete'] }}</p>
        </div>
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Menunggu Pelengkapan</p>
            <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-amber-600">{{ $stats['pending'] }}</p>
        </div>
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Rata-Rata Nilai Akhir</p>
            <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-indigo-600">{{ number_format((float) $stats['avg'], 2) }}</p>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4">
        <form action="{{ route('admin.evaluations.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Program Studi</label>
                <select name="prodi"
                        class="w-full h-10 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                    <option value="">Semua Prodi</option>
                    @foreach ($prodis as $prodi)
                        <option value="{{ $prodi }}" @selected(request('prodi') === $prodi)>{{ $prodi }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Angkatan</label>
                <select name="angkatan"
                        class="w-full h-10 font-sans tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                    <option value="">Semua Angkatan</option>
                    @foreach ($angkatans as $angkatan)
                        <option value="{{ $angkatan }}" @selected((string) request('angkatan') === (string) $angkatan)>{{ $angkatan }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Kelengkapan Nilai</label>
                <select name="status"
                        class="w-full h-10 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                    <option value="">Semua Status</option>
                    <option value="complete" @selected(request('status') === 'complete')>Nilai Final Lengkap</option>
                    <option value="pending" @selected(request('status') === 'pending')>Belum Lengkap</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit"
                        class="flex-1 h-10 inline-flex justify-center items-center gap-1.5 px-4 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs transition whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z" />
                    </svg>
                    Filter
                </button>
                @if (request()->hasAny(['prodi', 'angkatan', 'status']))
                    <a href="{{ route('admin.evaluations.index') }}"
                       class="h-10 inline-flex items-center px-3.5 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200/70 rounded-xl transition whitespace-nowrap shrink-0">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Evaluations Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                <thead class="bg-slate-50/80 border-b border-slate-200/80">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">No</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mahasiswa</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Prodi</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Instansi Mitra</th>
                        <th class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mentor</th>
                        <th class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">DPL</th>
                        <th class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nilai Akhir</th>
                        <th class="px-5 py-3.5 text-center text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mutu</th>
                        <th class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">SKS MBKM</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($evaluations as $i => $eval)
                        @php
                            $gradePill = match ($eval->grade_letter) {
                                'A', 'AB' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                                'B', 'BC' => 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20',
                                'C' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
                                'D', 'E' => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
                                default => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-300/60',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 text-slate-500 font-sans tabular-nums">{{ ($evaluations->firstItem() ?? 1) + $i }}</td>
                            <td class="px-5 py-3.5 min-w-0 max-w-xs">
                                <p class="font-semibold text-slate-900 break-words">{{ $eval->student?->name ?? '-' }}</p>
                                <p class="text-xs text-slate-500 tabular-nums font-mono">{{ $eval->student?->nim ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 text-xs">{{ $eval->student?->prodi ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-slate-700 max-w-xs min-w-0"><span class="line-clamp-2 break-words">{{ $eval->application?->company?->name ?? '-' }}</span></td>
                            <td class="px-5 py-3.5 text-right font-sans tabular-nums text-slate-700">
                                {{ $eval->mentor_final_score !== null ? number_format((float) $eval->mentor_final_score, 1) : '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-sans tabular-nums text-slate-700">
                                {{ $eval->dpl_final_score !== null ? number_format((float) $eval->dpl_final_score, 1) : '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-sans tabular-nums font-semibold text-slate-900">
                                {{ $eval->final_combined_score !== null ? number_format((float) $eval->final_combined_score, 2) : '-' }}
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if ($eval->grade_letter)
                                    <span class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-xs font-semibold font-sans tabular-nums whitespace-nowrap {{ $gradePill }}">
                                        {{ $eval->grade_letter }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right font-sans tabular-nums font-medium text-slate-700 whitespace-nowrap">
                                {{ $eval->mbkm_credits_converted ?? 20 }} SKS
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-14 px-6 text-center text-sm text-slate-500">
                                Belum ada data rekap penilaian yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($evaluations->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40">
                {{ $evaluations->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
