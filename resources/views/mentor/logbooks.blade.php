@extends('layouts.app')

@section('title', 'Validasi Logbook — Portal Mentor')

@section('content')
<div class="px-6 sm:px-8 pt-6 pb-12 space-y-6 max-w-7xl">
    <div>
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600">Portal Mentor Industri</span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Validasi & Riwayat Logbook</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Seluruh catatan aktivitas harian mahasiswa bimbingan Anda.</p>
    </div>

    {{-- Filter --}}
    <form method="GET" class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm flex flex-wrap items-center gap-3">
        <select name="student_id" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm flex-1 min-w-[200px]">
            <option value="">Semua Mahasiswa Bimbingan</option>
            @foreach($studentsList as $st)
                <option value="{{ $st->id }}" @selected((string)$studentId === (string)$st->id)>{{ $st->name }} ({{ $st->nim ?? '-' }})</option>
            @endforeach
        </select>
        <select name="status" class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            <option value="">Semua Status</option>
            <option value="pending" @selected($status === 'pending')>Menunggu Konfirmasi</option>
            <option value="acknowledged" @selected($status === 'acknowledged')>Sudah Diakui</option>
        </select>
        <button type="submit" class="px-4 py-2 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white text-sm font-bold">Filter</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="divide-y divide-slate-100">
            @forelse($logbooks as $log)
                <div class="p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                    <div class="space-y-2 flex-1">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="font-bold text-slate-900">{{ $log->student?->name ?? '-' }}</span>
                            <span class="text-slate-400">&bull;</span>
                            <span class="font-semibold text-slate-700">{{ \Carbon\Carbon::parse($log->date)->translatedFormat('d F Y') }}</span>
                            @if($log->time_in)
                                <span class="text-slate-400">{{ $log->time_in }} – {{ $log->time_out ?? '...' }}</span>
                            @endif
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-slate-100 text-slate-700">{{ $log->attendance_status }}</span>
                            @if($log->is_acknowledged)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Diakui</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Menunggu</span>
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

                    @if(!$log->is_acknowledged)
                        <form action="{{ route('mentor.logbook.acknowledge', $log) }}" method="POST" class="shrink-0">
                            @csrf
                            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white text-xs font-bold">
                                ✓ Konfirmasi
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="px-6 py-12 text-center text-sm text-slate-400">Belum ada entri logbook yang sesuai filter.</div>
            @endforelse
        </div>
    </div>

    {{ $logbooks->links() }}
</div>
@endsection
