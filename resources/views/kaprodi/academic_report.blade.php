@extends('layouts.app')

@section('title', 'Laporan Akademik — Kaprodi')

@section('content')
<div class="min-h-screen" style="background-color: #F8FAFC;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        {{-- Header --}}
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <a href="{{ route('kaprodi.dashboard') }}" class="text-sm font-medium hover:underline" style="color: #4338ca;">
                        ← Dashboard
                    </a>
                </div>
                <h1 class="text-2xl font-bold" style="color: #4338ca;">Laporan Akademik</h1>
                <p class="text-sm text-gray-500 mt-0.5">Rekap nilai seluruh mahasiswa program magang</p>
            </div>
            <a href="{{ route('kaprodi.export_pdf', ['angkatan' => $angkatan]) }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white rounded-full"
               style="background-color: #4338ca;" target="_blank">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/>
                </svg>
                Export PDF
            </a>
        </div>

        {{-- Filter --}}
        <div class="bg-white rounded-3xl p-5 shadow-sm mb-6">
            <form method="GET" action="{{ route('kaprodi.academic_report') }}" class="flex flex-wrap gap-4 items-end">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Angkatan</label>
                    <select name="angkatan"
                            class="border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2"
                            style="--tw-ring-color: #4338ca;">
                        <option value="">Semua Angkatan</option>
                        @foreach($angkatanOptions as $opt)
                        <option value="{{ $opt }}" @selected($opt == $angkatan)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Program Studi</label>
                    <input type="text" name="prodi" value="{{ $prodi }}" placeholder="cari prodi..."
                           class="border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2"
                           style="--tw-ring-color: #4338ca;">
                </div>
                <button type="submit"
                        class="px-4 py-2 text-sm font-semibold text-white rounded-full"
                        style="background-color: #4338ca;">
                    Terapkan Filter
                </button>
                @if($angkatan || $prodi)
                <a href="{{ route('kaprodi.academic_report') }}"
                   class="px-4 py-2 text-sm font-medium text-gray-500 rounded-full border border-gray-200">
                    Reset
                </a>
                @endif
            </form>
        </div>

        {{-- Table --}}
        <div class="bg-white rounded-3xl shadow-sm overflow-hidden mb-6">
            @if($students->isEmpty())
                <div class="py-16 text-center text-gray-400">
                    <svg class="w-14 h-14 mx-auto mb-4 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/>
                    </svg>
                    <p class="text-base font-medium">Tidak ada data</p>
                    <p class="text-sm mt-1">Coba ubah filter angkatan atau program studi.</p>
                </div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead style="background-color: #e2e8f0;">
                        <tr>
                            @foreach(['NIM','Nama','Instansi','Mentor','DPL','Nilai Mentor','Nilai DPL','Nilai Akhir','Huruf Mutu','SKS Konversi'] as $col)
                            <th class="px-4 py-3 text-left text-xs font-semibold whitespace-nowrap"
                                style="color: #4338ca;">{{ $col }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($students as $student)
                        @php
                            // Ambil accepted/selesai application pertama
                            $app  = $student->groupMembers
                                ->flatMap(fn($gm) => $gm->group?->applications ?? collect())
                                ->whereIn('status', ['diterima','selesai'])
                                ->sortByDesc('responded_at')
                                ->first();
                            $eval = $app?->evaluations->first();

                            $grade = $eval?->grade_letter;
                            $gradeClass = match($grade) {
                                'A', 'AB' => 'bg-emerald-100 text-emerald-800',
                                'B', 'BC' => 'bg-blue-100 text-blue-800',
                                'C'       => 'bg-amber-100 text-amber-800',
                                'D', 'E'  => 'bg-red-100 text-red-800',
                                default   => 'bg-gray-100 text-gray-500',
                            };
                        @endphp
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-3 font-mono text-xs text-gray-500">{{ $student->nim ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ $student->name }}</p>
                                <p class="text-xs text-gray-400">{{ $student->angkatan }} · {{ $student->prodi ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-700">{{ $app?->company?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $app?->mentor?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $app?->dpl?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-center font-medium text-gray-700">
                                {{ $eval?->mentor_final_score ? number_format($eval->mentor_final_score, 2) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-center font-medium text-gray-700">
                                {{ $eval?->dpl_final_score ? number_format($eval->dpl_final_score, 2) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-center font-bold" style="color: #4338ca;">
                                {{ $eval?->final_combined_score ? number_format($eval->final_combined_score, 2) : '—' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="text-xs font-bold px-2.5 py-1 rounded-full {{ $gradeClass }}">
                                    {{ $grade ?? '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center text-gray-700">
                                {{ $eval?->mbkm_credits_converted ? $eval->mbkm_credits_converted . ' SKS' : '—' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{-- Pagination --}}
            <div class="px-6 py-4 border-t border-gray-50">
                {{ $students->links() }}
            </div>
            @endif
        </div>

    </div>
</div>
@endsection
