@extends('layouts.app')

@section('title', 'Laporan Akademik — Kaprodi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <a href="{{ route('kaprodi.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition-colors print:hidden">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Kembali ke Dashboard
            </a>
            <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">Ketua Program Studi (Kaprodi)</p>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Laporan Akademik</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Rekapitulasi nilai lengkap seluruh mahasiswa program magang beserta ekuivalensi SKS.</p>
        </div>
        <a href="{{ route('kaprodi.export_pdf', ['angkatan' => $angkatan, 'prodi' => $prodi]) }}" target="_blank"
           class="inline-flex items-center gap-2 h-10 px-4 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs transition self-start sm:self-auto whitespace-nowrap shrink-0 print:hidden">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            Ekspor PDF
        </a>
    </div>

    {{-- Filter --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4 print:hidden">
        <form method="GET" action="{{ route('kaprodi.academic_report') }}" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
            <div class="sm:w-48">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Angkatan</label>
                <select name="angkatan"
                        class="w-full h-10 font-sans tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                    <option value="">Semua Angkatan</option>
                    @foreach($angkatanOptions as $opt)
                        <option value="{{ $opt }}" @selected($opt == $angkatan)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1 sm:max-w-xs min-w-0">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Program Studi</label>
                <input type="text" name="prodi" value="{{ $prodi }}" placeholder="Cari nama prodi..."
                       class="w-full h-10 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="submit"
                        class="h-10 px-5 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs transition whitespace-nowrap shrink-0">
                    Terapkan Filter
                </button>
                @if($angkatan || $prodi)
                    <a href="{{ route('kaprodi.academic_report') }}"
                       class="inline-flex items-center h-10 px-4 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200/70 rounded-xl transition whitespace-nowrap shrink-0">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden print:shadow-none print:border-slate-300">
        @if($students->isEmpty())
            <div class="py-16 px-6 text-center space-y-2 text-slate-500">
                <p class="font-semibold text-slate-800">Tidak ada data mahasiswa</p>
                <p class="text-xs">Coba ubah filter angkatan atau program studi.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                    <thead class="bg-slate-50/80 border-b border-slate-200/80">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">NIM</th>
                            <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nama Mahasiswa</th>
                            <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Instansi</th>
                            <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mentor Industri</th>
                            <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">DPL</th>
                            <th class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nilai Mentor</th>
                            <th class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nilai DPL</th>
                            <th class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nilai Akhir</th>
                            <th class="px-5 py-3.5 text-center text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mutu</th>
                            <th class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">SKS Konversi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($students as $student)
                            @php
                                $app = $student->groupMembers
                                    ->flatMap(fn($gm) => $gm->group?->applications ?? collect())
                                    ->whereIn('status', ['diterima','selesai'])
                                    ->sortByDesc('responded_at')
                                    ->first();
                                $eval = $app?->evaluations->where('student_id', $student->id)->first();

                                $grade = $eval?->grade_letter;
                                $gradeClass = match($grade) {
                                    'A', 'AB' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                                    'B', 'BC' => 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20',
                                    'C'       => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
                                    'D', 'E'  => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
                                    default   => 'bg-slate-100 text-slate-500',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5 font-mono text-xs tabular-nums text-slate-500 whitespace-nowrap">{{ $student->nim ?? '-' }}</td>
                                <td class="px-5 py-3.5 min-w-0 max-w-xs">
                                    <p class="font-semibold text-slate-900 break-words">{{ $student->name }}</p>
                                    <p class="text-xs text-slate-500"><span class="font-sans tabular-nums">{{ $student->angkatan }}</span> &bull; {{ $student->prodi ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-slate-700 min-w-0 max-w-xs"><span class="line-clamp-2 break-words">{{ $app?->company?->name ?? '-' }}</span></td>
                                <td class="px-5 py-3.5 text-slate-700 whitespace-nowrap">{{ $app?->mentor?->name ?? '-' }}</td>
                                <td class="px-5 py-3.5 text-slate-700 whitespace-nowrap">{{ $app?->dpl?->name ?? '-' }}</td>
                                <td class="px-5 py-3.5 text-right font-semibold font-sans tabular-nums text-slate-700">
                                    {{ $eval && $eval->mentor_final_score !== null ? number_format((float) $eval->mentor_final_score, 2) : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-semibold font-sans tabular-nums text-slate-700">
                                    {{ $eval && $eval->dpl_final_score !== null ? number_format((float) $eval->dpl_final_score, 2) : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-bold font-sans tabular-nums text-indigo-600">
                                    {{ $eval && $eval->final_combined_score !== null ? number_format((float) $eval->final_combined_score, 2) : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold font-sans whitespace-nowrap shrink-0 {{ $gradeClass }}">
                                        {{ $grade ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-sans tabular-nums text-slate-700 whitespace-nowrap">
                                    {{ $eval?->mbkm_credits_converted ? $eval->mbkm_credits_converted . ' SKS' : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($students->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40 print:hidden">
                    {{ $students->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
