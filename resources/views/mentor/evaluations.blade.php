@extends('layouts.app')

@section('title', 'Penilaian Kinerja — Portal Mentor')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                </svg>
                <span>Pembimbing Lapangan (Mentor Industri)</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Rekap Penilaian Mahasiswa</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Daftar nilai soft skills dan hard skills mahasiswa bimbingan Anda.</p>
        </div>

        <a href="{{ route('mentor.evaluations.export-pdf') }}" target="_blank"
           class="inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition whitespace-nowrap shrink-0 self-start sm:self-auto">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            Unduh Rekap PDF
        </a>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-sm text-left">
                <thead class="bg-slate-50/80 border-b border-slate-200/80">
                    <tr>
                        <th class="px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mahasiswa</th>
                        <th class="px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 text-right">Soft Skills</th>
                        <th class="px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 text-right">Hard Skills</th>
                        <th class="px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 text-right">Nilai Akhir Mentor</th>
                        <th class="px-5 py-3.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($records as $rec)
                        @php $eval = $rec['evaluation']; @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 min-w-0 max-w-xs">
                                <p class="font-semibold text-slate-900 break-words">{{ $rec['student']->name }}</p>
                                <p class="text-xs text-slate-500"><span class="font-mono tabular-nums">{{ $rec['student']->nim ?? '-' }}</span> &bull; {{ $rec['student']->prodi ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold font-sans tabular-nums text-slate-700">{{ $eval?->mentor_softskills_score ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold font-sans tabular-nums text-slate-700">{{ $eval?->mentor_hardskills_score ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-right font-bold font-sans tabular-nums text-indigo-600">{{ $eval?->mentor_final_score ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('mentor.evaluate', [$rec['application'], $rec['student']]) }}"
                                   class="inline-flex items-center h-8 px-3.5 rounded-xl text-xs font-semibold transition whitespace-nowrap shrink-0 {{ $eval?->mentor_evaluated_at ? 'bg-slate-100 text-slate-700 hover:bg-slate-200/70' : 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs' }}">
                                    {{ $eval?->mentor_evaluated_at ? 'Lihat Nilai' : 'Beri Nilai' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-500">Belum ada mahasiswa bimbingan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
