@extends('layouts.app')

@section('title', 'Dashboard Mentor')

@section('content')
<div class="min-h-screen" style="background:#F8FAF6;">
<div class="max-w-6xl mx-auto px-4 py-8">

    {{-- Greeting --}}
    <div class="rounded-3xl p-6 mb-6 shadow-sm" style="background:#0E3D32; color:white;">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-full bg-white bg-opacity-20 flex items-center justify-center text-2xl">🏭</div>
            <div>
                <h1 class="text-xl font-bold">Selamat Datang, {{ Auth::user()?->name ?? 'Mentor Industri' }}</h1>
                <p class="text-sm opacity-80 mt-0.5">Portal Mentor Industri · {{ Auth::user()?->company?->name ?? 'Instansi Mitra' }}</p>
            </div>
        </div>
    </div>

    {{-- Stats Bento --}}
    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="rounded-3xl p-5 text-center shadow-sm" style="background:#EAF2EC;">
            <div class="text-3xl font-bold" style="color:#0E3D32;">{{ $students->count() }}</div>
            <div class="text-xs text-gray-500 mt-1">Mahasiswa Bimbingan</div>
        </div>
        <div class="rounded-3xl p-5 text-center shadow-sm bg-amber-50">
            <div class="text-3xl font-bold text-amber-600">
                {{ $students->filter(fn($s) => !$s['is_scored'])->count() }}
            </div>
            <div class="text-xs text-gray-500 mt-1">Belum Dinilai</div>
        </div>
        <div class="rounded-3xl p-5 text-center shadow-sm bg-white">
            <div class="text-3xl font-bold text-green-700">
                {{ $students->filter(fn($s) => $s['is_scored'])->count() }}
            </div>
            <div class="text-xs text-gray-500 mt-1">Sudah Dinilai</div>
        </div>
    </div>

    @if(session('success'))
    <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium" style="background:#EAF2EC; color:#0E3D32;">
        ✅ {{ session('success') }}
    </div>
    @endif

    {{-- Daftar Mahasiswa --}}
    <div class="rounded-3xl bg-white shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b" style="border-color:#EAF2EC;">
            <h2 class="font-bold" style="color:#0E3D32;">👥 Mahasiswa Bimbingan Anda</h2>
        </div>
        <div class="divide-y" style="divide-color:#EAF2EC;">
            @forelse($students as $item)
            @php
                $app     = $item['application'];
                $student = $item['student'];
                $eval    = $item['evaluation'];
                $isScored = $item['is_scored'];
                $pendingLogs = \App\Models\DailyLogbook::where('application_id', $app->id)
                    ->where('user_id', $student->id)
                    ->where('is_acknowledged', false)->get();
            @endphp
            <div class="px-6 py-4">
                <div class="flex items-center justify-between gap-4 mb-3">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-white text-sm"
                             style="background:#0E3D32;">
                            {{ strtoupper(substr($student->name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="font-semibold text-gray-800">{{ $student->name }}</div>
                            <div class="text-xs text-gray-500">{{ $student->nim ?? '-' }} · {{ $student->prodi ?? '-' }}</div>
                            <div class="text-xs text-gray-400 mt-0.5">
                                Logbook: {{ $item['logbook_count'] }} entri · Belum diakui: {{ $pendingLogs->count() }}
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        @if($isScored)
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">🔒 Nilai Terkunci</span>
                        <a href="{{ route('mentor.evaluate', [$app, $student]) }}"
                           class="px-4 py-2 rounded-full text-xs font-semibold text-white" style="background:#6b7280;">
                            Lihat Nilai
                        </a>
                        @else
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">⏳ Belum Dinilai</span>
                        <a href="{{ route('mentor.evaluate', [$app, $student]) }}"
                           class="px-4 py-2 rounded-full text-xs font-semibold text-white" style="background:#0E3D32;">
                            Beri Nilai
                        </a>
                        @endif
                    </div>
                </div>
                {{-- Logbook Acknowledge --}}
                @if($pendingLogs->isNotEmpty())
                <div class="rounded-2xl p-4" style="background:#F8FAF6;">
                    <p class="text-xs font-semibold text-gray-600 mb-2">📋 Logbook Menunggu Pengakuan:</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($pendingLogs as $log)
                        <form action="{{ route('mentor.logbook.acknowledge', $log) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-1 rounded-full text-xs font-medium border hover:bg-green-50"
                                    style="border-color:#0E3D32; color:#0E3D32;">
                                ✔ {{ \Carbon\Carbon::parse($log->date)->format('d/m') }}
                            </button>
                        </form>
                        @endforeach
                    </div>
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
