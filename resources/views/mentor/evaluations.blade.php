@extends('layouts.app')

@section('title', 'Penilaian Kinerja — Portal Mentor')

@section('content')
<div class="px-6 sm:px-8 pt-6 pb-12 space-y-6 max-w-7xl">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600">Portal Mentor Industri</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Rekap Penilaian Mahasiswa</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Daftar nilai soft skills dan hard skills mahasiswa bimbingan Anda.</p>
        </div>
        <a href="{{ route('mentor.evaluations.export-pdf') }}" target="_blank"
           class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white text-xs font-bold shadow-sm shrink-0">
            Unduh Rekap PDF
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Mahasiswa</th>
                        <th class="px-5 py-3">Soft Skills</th>
                        <th class="px-5 py-3">Hard Skills</th>
                        <th class="px-5 py-3">Nilai Akhir Mentor</th>
                        <th class="px-5 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($records as $rec)
                        @php $eval = $rec['evaluation']; @endphp
                        <tr>
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-slate-900">{{ $rec['student']->name }}</div>
                                <div class="text-xs text-slate-500">{{ $rec['student']->nim ?? '-' }} &bull; {{ $rec['student']->prodi ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-700">{{ $eval?->mentor_softskills_score ?? '-' }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-700">{{ $eval?->mentor_hardskills_score ?? '-' }}</td>
                            <td class="px-5 py-3.5 font-bold text-indigo-700">{{ $eval?->mentor_final_score ?? '-' }}</td>
                            <td class="px-5 py-3.5">
                                <a href="{{ route('mentor.evaluate', [$rec['application'], $rec['student']]) }}"
                                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold {{ $eval?->mentor_evaluated_at ? 'bg-slate-800 text-white' : 'bg-[#4338ca] text-white' }}">
                                    {{ $eval?->mentor_evaluated_at ? 'Lihat Nilai' : 'Beri Nilai' }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada mahasiswa bimbingan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
