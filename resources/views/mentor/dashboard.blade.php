@extends('layouts.app')

@section('title', 'Dashboard Mentor Industri — SIMAGANG')

@section('content')
<div class="px-6 sm:px-8 pt-6 pb-12 space-y-6 max-w-7xl">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600">
                Portal Mentor Industri
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
                Selamat Datang, {{ Auth::user()?->name ?? 'Mentor Industri' }}
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">
                Pantau aktivitas logbook harian dan berikan penilaian kinerja mahasiswa magang.
            </p>
        </div>

        <div class="shrink-0">
            <span class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                <span>{{ Auth::user()?->mentorCompany?->name ?? Auth::user()?->company?->name ?? 'Instansi Mitra' }}</span>
            </span>
        </div>
    </div>

    {{-- Stats Bento --}}
    @php
        $totalStudents = $students->count();
        $unscoredCount = $students->filter(fn($s) => !$s['is_scored'])->count();
        $scoredCount   = $students->filter(fn($s) => $s['is_scored'])->count();
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Mahasiswa Bimbingan</span>
            <div class="text-3xl font-black text-slate-900 mt-1">{{ $totalStudents }}</div>
            <p class="text-xs text-slate-400 mt-1">Aktif di bawah bimbingan Anda</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Menunggu Penilaian</span>
            <div class="text-3xl font-black text-slate-900 mt-1">{{ $unscoredCount }}</div>
            <p class="text-xs text-slate-400 mt-1">Perlu evaluasi soft & hard skills</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Sudah Dinilai</span>
            <div class="text-3xl font-black text-slate-900 mt-1">{{ $scoredCount }}</div>
            <p class="text-xs text-slate-400 mt-1">Nilai akhir telah terkunci</p>
        </div>
    </div>

    {{-- Daftar Mahasiswa Bimbingan --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">Mahasiswa Bimbingan Anda</h2>
                <p class="text-xs text-slate-500">Konfirmasi logbook harian dan input nilai evaluasi akhir mahasiswa.</p>
            </div>
        </div>

        <div class="divide-y divide-slate-100">
            @forelse($students as $item)
                @php
                    $app         = $item['application'];
                    $student     = $item['student'];
                    $eval        = $item['evaluation'];
                    $isScored    = $item['is_scored'];
                    $pendingLogs = \App\Models\DailyLogbook::where('application_id', $app->id)
                        ->where('user_id', $student->id)
                        ->where('is_acknowledged', false)
                        ->orderBy('date')
                        ->get();
                @endphp
                <div class="p-6 space-y-4 hover:bg-slate-50/40 transition-colors">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-11 h-11 rounded-2xl bg-[#4338ca] text-white font-extrabold text-sm flex items-center justify-center shrink-0 shadow-sm">
                                {{ strtoupper(substr($student->name ?? 'M', 0, 1)) }}
                            </div>
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-bold text-sm sm:text-base text-slate-900">{{ $student->name }}</h3>
                                    @if($app->group?->name)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-600">
                                            {{ $app->group->name }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500">
                                    NIM: <span class="font-mono font-semibold text-slate-700">{{ $student->nim ?? '-' }}</span>
                                    &bull; {{ $student->prodi ?? '-' }}
                                </p>
                                <p class="text-xs text-slate-400">
                                    Logbook: <strong class="text-slate-600">{{ $item['logbook_count'] }} entri</strong>
                                    &bull; Menunggu konfirmasi: <strong class="{{ $pendingLogs->isNotEmpty() ? 'text-amber-600' : 'text-slate-600' }}">{{ $pendingLogs->count() }}</strong>
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                            <a href="{{ route('logbook.export-pdf', [$app, 'student_id' => $student->id]) }}" target="_blank"
                               class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition-colors">
                                Rekap Logbook PDF
                            </a>

                            @if($isScored)
                                <span class="px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    Nilai Terkunci ({{ number_format($eval?->mentor_final_score ?? 0, 1) }})
                                </span>
                                <a href="{{ route('mentor.evaluate', [$app, $student]) }}"
                                   class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-xs font-bold text-white transition-colors">
                                    Lihat Nilai
                                </a>
                            @else
                                <span class="px-3 py-1.5 rounded-xl text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    Belum Dinilai
                                </span>
                                <a href="{{ route('mentor.evaluate', [$app, $student]) }}"
                                   class="px-4 py-2 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-xs font-bold text-white shadow-sm transition-colors">
                                    Beri Nilai
                                </a>
                            @endif
                        </div>
                    </div>

                    @if($pendingLogs->isNotEmpty())
                        <div class="rounded-xl p-4 bg-slate-50 border border-slate-200/80 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-bold text-slate-700">Logbook Menunggu Konfirmasi ({{ $pendingLogs->count() }})</p>
                                <form action="{{ route('mentor.logbooks.acknowledge-all', [$app, $student]) }}" method="POST"
                                      onsubmit="return confirm('Konfirmasi semua {{ $pendingLogs->count() }} logbook {{ $student->name }}?')">
                                    @csrf
                                    <button type="submit"
                                            class="px-3.5 py-1.5 rounded-lg bg-[#4338ca] hover:bg-[#3730a3] text-white text-xs font-bold transition-colors shadow-sm">
                                        ✓ Konfirmasi Semua
                                    </button>
                                </form>
                            </div>

                            <div class="space-y-2.5">
                                @foreach($pendingLogs as $log)
                                    <div class="p-3.5 rounded-xl bg-white border border-slate-200/80 flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                        <div class="space-y-1.5 flex-1">
                                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                                <span class="font-bold text-slate-900">{{ \Carbon\Carbon::parse($log->date)->translatedFormat('d F Y') }}</span>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-700">{{ $log->attendance_status }}</span>
                                                @if($log->time_in)
                                                    <span class="text-slate-400">{{ $log->time_in }} – {{ $log->time_out ?? '...' }}</span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-slate-600 leading-relaxed">{{ $log->activity_description }}</p>
                                            @if($log->photo_proof)
                                                <div class="pt-1">
                                                    <a href="{{ asset('storage/' . $log->photo_proof) }}" target="_blank" class="inline-block">
                                                        <img src="{{ asset('storage/' . $log->photo_proof) }}" alt="Bukti Logbook"
                                                             class="h-20 w-32 object-cover rounded-lg border border-slate-200 hover:opacity-90">
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                        <form action="{{ route('mentor.logbook.acknowledge', $log) }}" method="POST" class="shrink-0">
                                            @csrf
                                            <button type="submit"
                                                    class="px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition-colors">
                                                ✓ Konfirmasi
                                            </button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <div class="px-6 py-14 text-center text-sm text-slate-400">
                    Tidak ada mahasiswa yang ditugaskan ke Anda.
                </div>
            @endforelse
        </div>
    </div>

</div>
@endsection
