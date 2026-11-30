@extends('layouts.app')

@section('title', 'Rekap Nilai Magang')

@section('content')
<div class="min-h-screen" style="background:#F8FAF6;">
<div class="max-w-7xl mx-auto px-4 py-8">

    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold" style="color:#0E3D32;">📊 Rekap Nilai Magang Internal Prodi</h1>
            <p class="text-sm text-gray-500 mt-1">Semua data bersifat internal — tidak terhubung ke SIAKAD</p>
        </div>
        <div class="flex gap-3">
            <a href="{{ route('admin.evaluations.export-csv', request()->query()) }}"
               class="flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold text-white shadow bg-blue-700">
                📊 Unduh CSV
            </a>
            <a href="{{ route('admin.evaluations.export-excel', request()->query()) }}"
               class="flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold text-white shadow"
               style="background:#166534;">
                📥 Unduh .xlsx
            </a>
            <a href="{{ route('admin.evaluations.export-pdf', request()->query()) }}"
               class="flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold text-white shadow"
               style="background:#0E3D32;" target="_blank">
                🖨️ Berita Acara PDF
            </a>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-4 gap-4 mb-6">
        <div class="rounded-3xl p-5 text-center shadow-sm" style="background:#EAF2EC;">
            <div class="text-3xl font-bold" style="color:#0E3D32;">{{ $stats['total'] }}</div>
            <div class="text-xs text-gray-500 mt-1">Total Mahasiswa</div>
        </div>
        <div class="rounded-3xl p-5 text-center shadow-sm bg-green-50">
            <div class="text-3xl font-bold text-green-700">{{ $stats['complete'] }}</div>
            <div class="text-xs text-gray-500 mt-1">Nilai Lengkap</div>
        </div>
        <div class="rounded-3xl p-5 text-center shadow-sm bg-amber-50">
            <div class="text-3xl font-bold text-amber-600">{{ $stats['pending'] }}</div>
            <div class="text-xs text-gray-500 mt-1">Belum Lengkap</div>
        </div>
        <div class="rounded-3xl p-5 text-center shadow-sm bg-white">
            <div class="text-3xl font-bold text-gray-700">{{ $stats['avg'] }}</div>
            <div class="text-xs text-gray-500 mt-1">Rata-rata Nilai</div>
        </div>
    </div>

    @if(session('success'))
    <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium" style="background:#EAF2EC; color:#0E3D32;">
        ✅ {{ session('success') }}
    </div>
    @endif

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.evaluations.index') }}" class="rounded-3xl bg-white shadow-sm p-5 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Program Studi</label>
                <select name="prodi" class="w-full border rounded-2xl px-3 py-2 text-sm" style="border-color:#EAF2EC;">
                    <option value="">Semua Prodi</option>
                    @foreach($prodis as $p)
                    <option value="{{ $p }}" {{ request('prodi') == $p ? 'selected' : '' }}>{{ $p }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Angkatan</label>
                <select name="angkatan" class="w-full border rounded-2xl px-3 py-2 text-sm" style="border-color:#EAF2EC;">
                    <option value="">Semua Angkatan</option>
                    @foreach($angkatans as $a)
                    <option value="{{ $a }}" {{ request('angkatan') == $a ? 'selected' : '' }}>{{ $a }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Status</label>
                <select name="status" class="w-full border rounded-2xl px-3 py-2 text-sm" style="border-color:#EAF2EC;">
                    <option value="">Semua Status</option>
                    <option value="complete" {{ request('status') === 'complete' ? 'selected' : '' }}>✅ Nilai Lengkap</option>
                    <option value="pending"  {{ request('status') === 'pending'  ? 'selected' : '' }}>⏳ Belum Lengkap</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 py-2 rounded-full text-sm font-semibold text-white" style="background:#0E3D32;">
                    🔍 Filter
                </button>
                <a href="{{ route('admin.evaluations.index') }}" class="px-4 py-2 rounded-full text-sm font-semibold text-gray-600 bg-gray-100">
                    Reset
                </a>
            </div>
        </div>
    </form>

    {{-- Tabel --}}
    <div class="rounded-3xl bg-white shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr style="background:#0E3D32; color:white;">
                    <th class="px-4 py-3 text-left rounded-tl-3xl">No</th>
                    <th class="px-4 py-3 text-left">Mahasiswa</th>
                    <th class="px-4 py-3 text-left">NIM</th>
                    <th class="px-4 py-3 text-left">Prodi</th>
                    <th class="px-4 py-3 text-left">Instansi</th>
                    <th class="px-4 py-3 text-center">Nilai Mentor</th>
                    <th class="px-4 py-3 text-center">Nilai DPL</th>
                    <th class="px-4 py-3 text-center">Nilai Akhir</th>
                    <th class="px-4 py-3 text-center">Mutu</th>
                    <th class="px-4 py-3 text-center rounded-tr-3xl">SKS MBKM</th>
                </tr>
            </thead>
            <tbody class="divide-y" style="divide-color:#EAF2EC;">
                @forelse($evaluations as $i => $eval)
                @php
                    $gradeColors = [
                        'A'  => 'bg-green-100 text-green-800',
                        'AB' => 'bg-emerald-100 text-emerald-700',
                        'B'  => 'bg-teal-100 text-teal-700',
                        'BC' => 'bg-cyan-100 text-cyan-700',
                        'C'  => 'bg-amber-100 text-amber-700',
                        'D'  => 'bg-orange-100 text-orange-700',
                        'E'  => 'bg-red-100 text-red-700',
                    ];
                    $gradeColor = $gradeColors[$eval->grade_letter ?? ''] ?? 'bg-gray-100 text-gray-600';
                @endphp
                <tr class="{{ $i % 2 === 0 ? '' : '' }}" style="{{ $i % 2 !== 0 ? 'background:#F8FAF6;' : '' }}">
                    <td class="px-4 py-3 text-gray-500">{{ $evaluations->firstItem() + $i }}</td>
                    <td class="px-4 py-3 font-medium text-gray-800">{{ $eval->student?->name ?? '-' }}</td>
                    <td class="px-4 py-3 text-gray-500 font-mono text-xs">{{ $eval->student?->nim ?? '-' }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $eval->student?->prodi ?? '-' }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $eval->application?->company?->name ?? '-' }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($eval->mentor_final_score !== null)
                            <span class="font-semibold" style="color:#0E3D32;">{{ number_format($eval->mentor_final_score, 1) }}</span>
                        @else
                            <span class="text-gray-400 text-xs">–</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if($eval->dpl_final_score !== null)
                            <span class="font-semibold" style="color:#0E3D32;">{{ number_format($eval->dpl_final_score, 1) }}</span>
                        @else
                            <span class="text-gray-400 text-xs">–</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if($eval->final_combined_score !== null)
                            <span class="font-bold text-base" style="color:#0E3D32;">{{ number_format($eval->final_combined_score, 2) }}</span>
                        @else
                            <span class="text-gray-400 text-xs">Belum Lengkap</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center">
                        @if($eval->grade_letter)
                        <span class="px-2 py-0.5 rounded-full text-xs font-bold {{ $gradeColor }}">{{ $eval->grade_letter }}</span>
                        @else
                        <span class="text-gray-400 text-xs">–</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center font-semibold" style="color:#0E3D32;">
                        {{ $eval->mbkm_credits_converted ?? 20 }} SKS
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="px-4 py-10 text-center text-gray-400">
                        📭 Belum ada data evaluasi ditemukan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $evaluations->links() }}</div>

</div>
</div>
@endsection
