@extends('layouts.app')

@section('title', 'E-Logbook Harian')

@section('content')
<div class="min-h-screen" style="background:#F8FAF6;">
<div class="max-w-5xl mx-auto px-4 py-8">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold" style="color:#0E3D32;">📓 E-Logbook Harian</h1>
            <p class="text-sm text-gray-500 mt-1">Catat aktivitas magang Anda setiap hari</p>
        </div>
        @if($application)
        <a href="{{ route('logbook.export-pdf', $application) }}"
           class="flex items-center gap-2 px-5 py-2 text-sm font-semibold text-white rounded-full shadow"
           style="background:#0E3D32;" target="_blank">
            🖨️ Cetak Rekap PDF
        </a>
        @endif
    </div>

    @if(session('success'))
    <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium" style="background:#EAF2EC; color:#0E3D32;">
        ✅ {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium bg-red-50 text-red-700">
        ❌ {{ session('error') }}
    </div>
    @endif

    {{-- Stats Bento --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        @php
            $hadir = $logbooks->where('attendance_status','hadir')->count();
            $izin  = $logbooks->where('attendance_status','izin')->count();
            $sakit = $logbooks->where('attendance_status','sakit')->count();
            $total = $logbooks->count();
        @endphp
        <div class="rounded-3xl p-5 text-center shadow-sm" style="background:#EAF2EC;">
            <div class="text-3xl font-bold" style="color:#0E3D32;">{{ $hadir }}</div>
            <div class="text-xs text-gray-500 mt-1">Hari Hadir</div>
        </div>
        <div class="rounded-3xl p-5 text-center shadow-sm bg-amber-50">
            <div class="text-3xl font-bold text-amber-600">{{ $izin }}</div>
            <div class="text-xs text-gray-500 mt-1">Hari Izin</div>
        </div>
        <div class="rounded-3xl p-5 text-center shadow-sm bg-red-50">
            <div class="text-3xl font-bold text-red-500">{{ $sakit }}</div>
            <div class="text-xs text-gray-500 mt-1">Hari Sakit</div>
        </div>
        <div class="rounded-3xl p-5 text-center shadow-sm bg-white">
            <div class="text-3xl font-bold text-gray-700">{{ $total }}</div>
            <div class="text-xs text-gray-500 mt-1">Total Hari</div>
        </div>
    </div>

    {{-- Tambah Logbook --}}
    @if($application)
    <div class="rounded-3xl shadow-sm mb-6 overflow-hidden" style="background:white;">
        <button onclick="toggleForm()" class="w-full flex items-center justify-between px-6 py-4 font-semibold" style="color:#0E3D32;">
            <span>➕ Tambah Entri Logbook Hari Ini</span>
            <span id="form-arrow">▼</span>
        </button>
        <div id="logbook-form" class="hidden px-6 pb-6">
            <form action="{{ route('logbook.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="application_id" value="{{ $application->id }}">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Tanggal</label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" required
                               class="w-full border rounded-2xl px-4 py-2 text-sm focus:outline-none focus:ring-2" style="border-color:#EAF2EC; focus-ring-color:#0E3D32;">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Jam Masuk</label>
                        <input type="time" name="time_in" required
                               class="w-full border rounded-2xl px-4 py-2 text-sm focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Jam Pulang</label>
                        <input type="time" name="time_out"
                               class="w-full border rounded-2xl px-4 py-2 text-sm focus:outline-none">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Status Kehadiran</label>
                    <div class="flex gap-4">
                        @foreach(['hadir'=>'✅ Hadir','izin'=>'🟡 Izin','sakit'=>'🔴 Sakit'] as $val=>$label)
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="attendance_status" value="{{ $val }}" {{ $val==='hadir' ? 'checked' : '' }}
                                   class="accent-green-800">
                            <span class="text-sm">{{ $label }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
                <div class="mb-4">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Deskripsi Kegiatan</label>
                    <textarea name="activity_description" rows="3" required placeholder="Tuliskan kegiatan yang dilakukan hari ini..."
                              class="w-full border rounded-2xl px-4 py-2 text-sm resize-none focus:outline-none" style="border-color:#EAF2EC;"></textarea>
                </div>
                <div class="mb-4">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Foto Bukti Dokumentasi <span class="text-gray-400">(opsional)</span></label>
                    <input type="file" name="photo_proof" accept="image/*"
                           class="text-sm text-gray-600 file:mr-3 file:px-4 file:py-2 file:rounded-full file:border-0 file:text-sm file:font-semibold file:text-white"
                           style="--file-bg:#0E3D32;" >
                </div>
                <button type="submit" class="px-6 py-2 text-sm font-semibold text-white rounded-full" style="background:#0E3D32;">
                    💾 Simpan Logbook
                </button>
            </form>
        </div>
    </div>
    @else
    <div class="rounded-3xl p-5 mb-6 text-center text-sm text-amber-700 bg-amber-50">
        ⚠️ Belum ada pengajuan magang aktif. Silakan ajukan permohonan magang terlebih dahulu.
    </div>
    @endif

    {{-- Timeline Logbook --}}
    <div class="space-y-4">
        @forelse($logbooks as $log)
        @php
            $badgeClass = match($log->attendance_status) {
                'hadir' => 'bg-green-100 text-green-800',
                'izin'  => 'bg-amber-100 text-amber-700',
                'sakit' => 'bg-red-100 text-red-700',
                default => 'bg-gray-100 text-gray-600',
            };
            $badgeIcon = match($log->attendance_status) {
                'hadir' => '✅', 'izin' => '🟡', 'sakit' => '🔴', default => '⬜'
            };
        @endphp
        <div class="rounded-3xl bg-white shadow-sm p-5">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-3">
                    <div class="text-sm font-bold" style="color:#0E3D32;">
                        {{ \Carbon\Carbon::parse($log->date)->translatedFormat('d F Y') }}
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $badgeClass }}">
                        {{ $badgeIcon }} {{ ucfirst($log->attendance_status) }}
                    </span>
                    @if($log->is_acknowledged)
                    <span class="px-2 py-0.5 rounded-full text-xs bg-green-100 text-green-700">✔ Diakui Mentor</span>
                    @endif
                </div>
                <div class="flex items-center gap-3 text-xs text-gray-400">
                    @if($log->time_in) <span>🕐 {{ $log->time_in }} – {{ $log->time_out ?? '...' }}</span> @endif
                    <form action="{{ route('logbook.destroy', $log) }}" method="POST" onsubmit="return confirm('Hapus logbook ini?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="text-red-400 hover:text-red-600 text-xs">🗑</button>
                    </form>
                </div>
            </div>
            <p class="mt-3 text-sm text-gray-700 leading-relaxed">{{ $log->activity_description }}</p>
            @if($log->photo_proof)
            <div class="mt-3">
                <img src="{{ asset('storage/' . $log->photo_proof) }}" alt="Bukti" class="h-32 object-cover rounded-2xl">
            </div>
            @endif
        </div>
        @empty
        <div class="rounded-3xl bg-white shadow-sm p-10 text-center text-gray-400">
            📭 Belum ada entri logbook. Mulai catat aktivitas harian Anda!
        </div>
        @endforelse
    </div>

</div>
</div>

<script>
function toggleForm() {
    const form = document.getElementById('logbook-form');
    const arrow = document.getElementById('form-arrow');
    form.classList.toggle('hidden');
    arrow.textContent = form.classList.contains('hidden') ? '▼' : '▲';
}
</script>
@endsection
