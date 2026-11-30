@extends('layouts.app')

@section('title', 'Laporan Darurat Mahasiswa')

@section('content')
<div class="min-h-screen" style="background:#F8FAF6;">
<div class="max-w-6xl mx-auto px-4 py-8">

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-red-700">🚨 Laporan Darurat Mahasiswa</h1>
        <p class="text-sm text-gray-500 mt-1">Hanya terlihat oleh Koordinator Magang</p>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="rounded-3xl p-5 text-center shadow-sm bg-red-50">
            <div class="text-3xl font-bold text-red-600">{{ $stats['open'] }}</div>
            <div class="text-xs text-gray-500 mt-1">🔴 Terbuka</div>
        </div>
        <div class="rounded-3xl p-5 text-center shadow-sm bg-amber-50">
            <div class="text-3xl font-bold text-amber-600">{{ $stats['in_review'] }}</div>
            <div class="text-xs text-gray-500 mt-1">🟡 Sedang Ditinjau</div>
        </div>
        <div class="rounded-3xl p-5 text-center shadow-sm" style="background:#EAF2EC;">
            <div class="text-3xl font-bold" style="color:#0E3D32;">{{ $stats['resolved'] }}</div>
            <div class="text-xs text-gray-500 mt-1">✅ Selesai</div>
        </div>
    </div>

    @if(session('success'))
    <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium" style="background:#EAF2EC; color:#0E3D32;">
        ✅ {{ session('success') }}
    </div>
    @endif

    {{-- Tabel Laporan --}}
    <div class="rounded-3xl bg-white shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b" style="border-color:#EAF2EC;">
            <h2 class="font-bold" style="color:#0E3D32;">📋 Semua Laporan</h2>
        </div>
        <div class="divide-y" style="divide-color:#EAF2EC;">
            @forelse($complaints as $complaint)
            @php
                $badgeClass = match($complaint->status) {
                    'open'      => 'bg-red-100 text-red-700',
                    'in_review' => 'bg-amber-100 text-amber-700',
                    'resolved'  => 'bg-green-100 text-green-700',
                    default     => 'bg-gray-100 text-gray-600',
                };
                $badgeLabel = match($complaint->status) {
                    'open'      => '🔴 Terbuka',
                    'in_review' => '🟡 Ditinjau',
                    'resolved'  => '✅ Selesai',
                    default     => $complaint->status,
                };
            @endphp
            <div class="px-6 py-5">
                <div class="flex items-start justify-between gap-4 mb-3">
                    <div>
                        <div class="font-semibold text-gray-800">{{ $complaint->title }}</div>
                        <div class="text-xs text-gray-500 mt-0.5">
                            {{ $complaint->user->name }} ·
                            {{ $complaint->company->name ?? '-' }} ·
                            {{ $complaint->created_at->diffForHumans() }}
                        </div>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $badgeClass }} whitespace-nowrap">
                        {{ $badgeLabel }}
                    </span>
                </div>

                <p class="text-sm text-gray-700 mb-3 leading-relaxed">{{ $complaint->description }}</p>

                @if($complaint->attachment_file)
                <div class="mb-3">
                    <a href="{{ asset('storage/' . $complaint->attachment_file) }}" target="_blank"
                       class="text-xs font-medium underline" style="color:#0E3D32;">📎 Lihat Lampiran</a>
                </div>
                @endif

                @if($complaint->coordinator_response)
                <div class="rounded-2xl p-3 mb-3" style="background:#EAF2EC;">
                    <p class="text-xs font-semibold" style="color:#0E3D32;">Respons Koordinator:</p>
                    <p class="text-sm text-gray-700 mt-1">{{ $complaint->coordinator_response }}</p>
                </div>
                @endif

                {{-- Form Respond --}}
                @if($complaint->status !== 'resolved')
                <details class="mt-2">
                    <summary class="text-xs font-semibold cursor-pointer" style="color:#0E3D32;">
                        💬 Beri Respons / Ubah Status
                    </summary>
                    <form action="{{ route('admin.emergencies.respond', $complaint) }}" method="POST" class="mt-3">
                        @csrf
                        <div class="mb-3">
                            <select name="status" class="w-full border rounded-2xl px-3 py-2 text-sm" style="border-color:#EAF2EC;">
                                <option value="in_review" {{ $complaint->status === 'in_review' ? 'selected' : '' }}>🟡 Sedang Ditinjau</option>
                                <option value="resolved">✅ Selesai/Teratasi</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <textarea name="coordinator_response" rows="3" placeholder="Tuliskan respons atau tindakan yang diambil..."
                                      class="w-full border rounded-2xl px-3 py-2 text-sm resize-none" style="border-color:#EAF2EC;">{{ $complaint->coordinator_response }}</textarea>
                        </div>
                        <button type="submit" class="px-5 py-2 rounded-full text-xs font-semibold text-white" style="background:#0E3D32;">
                            Kirim Respons
                        </button>
                    </form>
                </details>
                @endif
            </div>
            @empty
            <div class="px-6 py-10 text-center text-gray-400">
                🎉 Tidak ada laporan darurat saat ini.
            </div>
            @endforelse
        </div>
    </div>

    <div class="mt-4">{{ $complaints->links() }}</div>

</div>
</div>
@endsection
