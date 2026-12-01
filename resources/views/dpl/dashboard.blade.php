@extends('layouts.app')

@section('title', 'Dashboard DPL')

@section('content')
<div class="min-h-screen" style="background:#F8FAFC;">
<div class="max-w-6xl mx-auto px-4 py-8">

    {{-- Header --}}
    <div class="rounded-3xl p-6 mb-6 shadow-sm" style="background:#4338ca; color:white;">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-full bg-white bg-opacity-20 flex items-center justify-center text-2xl">🎓</div>
            <div>
                <h1 class="text-xl font-bold">Dashboard Dosen Pembimbing Lapangan</h1>
                <p class="text-sm opacity-80 mt-0.5">{{ Auth::user()?->name ?? 'Dosen Pembimbing' }} · Portal DPL SIMAGANG</p>
            </div>
        </div>
    </div>

    {{-- Stats Bento --}}
    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="rounded-3xl p-5 text-center shadow-sm" style="background:#e2e8f0;">
            <div class="text-3xl font-bold" style="color:#4338ca;">{{ $students->count() }}</div>
            <div class="text-xs text-gray-500 mt-1">Mahasiswa Bimbingan</div>
        </div>
        <div class="rounded-3xl p-5 text-center shadow-sm bg-amber-50">
            <div class="text-3xl font-bold text-amber-600">{{ $students->filter(fn($s) => !$s['is_scored'])->count() }}</div>
            <div class="text-xs text-gray-500 mt-1">Belum Dinilai</div>
        </div>
        <div class="rounded-3xl p-5 text-center shadow-sm bg-white">
            <div class="text-3xl font-bold text-green-700">{{ $students->filter(fn($s) => $s['is_scored'])->count() }}</div>
            <div class="text-xs text-gray-500 mt-1">Sudah Dinilai</div>
        </div>
    </div>

    @if(session('success'))
    <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium" style="background:#e2e8f0; color:#4338ca;">
        ✅ {{ session('success') }}
    </div>
    @endif

    {{-- Daftar Mahasiswa --}}
    <div class="rounded-3xl bg-white shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b" style="border-color:#e2e8f0;">
            <h2 class="font-bold" style="color:#4338ca;">📋 Daftar Mahasiswa Bimbingan</h2>
        </div>
        <div class="divide-y" style="divide-color:#e2e8f0;">
            @forelse($students as $item)
            @php
                $app        = $item['application'];
                $student    = $item['student'];
                $eval       = $item['evaluation'];
                $mentorDone = $item['mentor_done'];
                $dplDone    = $item['is_scored'];
                $logbooks   = \App\Models\DailyLogbook::where('application_id', $app->id)
                    ->where('user_id', $student->id)->get();
            @endphp
            <div class="px-6 py-5">
                <div class="flex items-start justify-between gap-4 mb-3">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-white text-sm"
                             style="background:#4338ca;">
                            {{ strtoupper(substr($student->name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="font-semibold text-gray-800">{{ $student->name }}</div>
                            <div class="text-xs text-gray-500">{{ $student->nim ?? '-' }} · {{ $student->prodi ?? '-' }}</div>
                            <div class="text-xs text-gray-400 mt-0.5">{{ $app->company?->name ?? '-' }}</div>
                        </div>
                    </div>
                    <div class="flex flex-col items-end gap-2">
                        @if(str_contains($app->notes ?? '', '[DPL_LETTER]:'))
                            <a href="{{ route('dpl.download-letter', $app) }}"
                               class="px-3 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100">
                                📄 Unduh Surat Tugas
                            </a>
                        @endif
                        @if($mentorDone)
                        <span class="px-2 py-0.5 rounded-full text-xs bg-green-100 text-green-700">
                            ✅ Nilai Mentor: {{ number_format($eval?->mentor_final_score ?? 0, 1) }}
                        </span>
                        @else
                        <span class="px-2 py-0.5 rounded-full text-xs bg-gray-100 text-gray-500">
                            ⏳ Nilai Mentor Belum Ada
                        </span>
                        @endif

                        @if($dplDone)
                        <span class="px-2 py-0.5 rounded-full text-xs bg-green-100 text-green-700">🔒 Nilai DPL Terkunci</span>
                        @elseif($mentorDone)
                        <a href="{{ route('dpl.evaluate', [$app, $student]) }}"
                           class="px-4 py-1.5 rounded-full text-xs font-semibold text-white" style="background:#4338ca;">
                            ✏️ Input Nilai DPL
                        </a>
                        @else
                        <span class="px-3 py-1 rounded-full text-xs bg-amber-100 text-amber-700">
                            Tunggu nilai mentor dulu
                        </span>
                        @endif
                    </div>
                </div>

                {{-- Ringkasan Logbook --}}
                <div class="grid grid-cols-3 gap-2">
                    <div class="rounded-2xl p-3 text-center" style="background:#F8FAFC;">
                        <div class="text-lg font-bold" style="color:#4338ca;">{{ $logbooks->count() }}</div>
                        <div class="text-xs text-gray-400">Total Logbook</div>
                    </div>
                    <div class="rounded-2xl p-3 text-center bg-green-50">
                        <div class="text-lg font-bold text-green-700">{{ $logbooks->where('attendance_status','hadir')->count() }}</div>
                        <div class="text-xs text-gray-400">Hadir</div>
                    </div>
                    <div class="rounded-2xl p-3 text-center bg-red-50">
                        <div class="text-lg font-bold text-red-500">{{ $logbooks->whereIn('attendance_status',['sakit','izin'])->count() }}</div>
                        <div class="text-xs text-gray-400">Absen</div>
                    </div>
                </div>

                @if($mentorDone && $dplDone && ($eval?->final_combined_score !== null))
                <div class="mt-3 rounded-2xl p-3 flex items-center justify-between" style="background:#e2e8f0;">
                    <span class="text-xs font-semibold" style="color:#4338ca;">Nilai Akhir Gabungan:</span>
                    <span class="font-bold text-lg" style="color:#4338ca;">
                        {{ number_format($eval->final_combined_score, 2) }}
                        <span class="text-sm">({{ $eval->grade_letter ?? '-' }})</span>
                    </span>
                </div>
                @endif
            </div>
            @empty
            <div class="px-6 py-10 text-center text-gray-400">
                Tidak ada mahasiswa yang ditugaskan ke Anda.
            </div>
            @endforelse
        </div>
    </div>

</div>
</div>
@endsection
