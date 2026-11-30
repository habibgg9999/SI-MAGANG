@extends('layouts.app')
@section('title', 'Penjadwalan Sidang Magang — Panel Koordinator')

@section('content')
<div style="background:#F8FAF6; min-height:100vh;" class="px-4 py-8">
<div class="max-w-7xl mx-auto space-y-7">

    {{-- Breadcrumb & Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:underline" style="color:#0E3D32;">Panel Koordinator</a>
                <span>›</span>
                <span class="font-bold text-slate-700">Penjadwalan Sidang Magang</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight" style="color:#0E3D32;">Antrean & Penjadwalan Sidang Magang</h1>
            <p class="text-sm text-slate-500 mt-0.5">Plotting tanggal, jam, ruangan, dan pembimbing penguji untuk mahasiswa yang telah lolos review laporan</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.dashboard') }}"
               class="px-4 py-2 rounded-full text-xs font-bold transition hover:bg-slate-200"
               style="background:#EAF2EC; color:#0E3D32;">
                ← Kembali ke Dashboard
            </a>
        </div>
    </div>

    {{-- Alert Messages --}}
    @if(session('success'))
        <div class="rounded-3xl px-5 py-3 text-sm font-semibold text-emerald-800 bg-emerald-100 border border-emerald-300">
            ✓ {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-3xl px-5 py-3 text-sm font-semibold text-rose-800 bg-rose-100 border border-rose-300">
            ⚠️ {{ session('error') }}
        </div>
    @endif

    {{-- Filter Tab Bar --}}
    <div class="bg-white rounded-3xl p-4 border shadow-sm flex flex-wrap gap-2" style="border-color:#EAF2EC;">
        <a href="{{ route('admin.defenses.index') }}"
           class="px-4 py-2 rounded-full text-xs font-bold transition {{ !$status ? 'text-white' : 'text-slate-600 hover:bg-slate-100' }}"
           style="{{ !$status ? 'background:#0E3D32;' : '' }}">
            Semua Pendaftar
        </a>
        <a href="{{ route('admin.defenses.index', ['status' => 'terdaftar']) }}"
           class="px-4 py-2 rounded-full text-xs font-bold transition {{ $status === 'terdaftar' ? 'text-white' : 'text-slate-600 hover:bg-slate-100' }}"
           style="{{ $status === 'terdaftar' ? 'background:#0E3D32;' : '' }}">
            Menunggu Jadwal (Terdaftar)
        </a>
        <a href="{{ route('admin.defenses.index', ['status' => 'terjadwal']) }}"
           class="px-4 py-2 rounded-full text-xs font-bold transition {{ $status === 'terjadwal' ? 'text-white' : 'text-slate-600 hover:bg-slate-100' }}"
           style="{{ $status === 'terjadwal' ? 'background:#0E3D32;' : '' }}">
            Sudah Terjadwal
        </a>
        <a href="{{ route('admin.defenses.index', ['status' => 'selesai']) }}"
           class="px-4 py-2 rounded-full text-xs font-bold transition {{ $status === 'selesai' ? 'text-white' : 'text-slate-600 hover:bg-slate-100' }}"
           style="{{ $status === 'selesai' ? 'background:#0E3D32;' : '' }}">
            Sidang Selesai
        </a>
    </div>

    {{-- Tabel Antrean Sidang --}}
    <div class="bg-white rounded-3xl border shadow-sm overflow-hidden" style="border-color:#EAF2EC;">
        <div class="px-6 py-4 border-b flex items-center justify-between" style="border-color:#EAF2EC;">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full" style="background:#0E3D32;"></span>
                <h3 class="text-sm font-bold text-slate-800">Daftar Pendaftar Sidang</h3>
            </div>
            <span class="text-xs font-bold text-slate-500">
                Total: {{ $defenses->total() }} Kelompok
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="text-xs uppercase tracking-wider font-bold text-slate-500 border-b"
                        style="background:#F8FAF6; border-color:#EAF2EC;">
                        <th class="py-3.5 px-6">Kelompok / Mahasiswa</th>
                        <th class="py-3.5 px-4">Instansi Mitra</th>
                        <th class="py-3.5 px-4">DPL (Penguji)</th>
                        <th class="py-3.5 px-4">Naskah Laporan</th>
                        <th class="py-3.5 px-4">Status Sidang</th>
                        <th class="py-3.5 px-4">Waktu & Tempat</th>
                        <th class="py-3.5 px-4 text-right">Aksi Penjadwalan</th>
                    </tr>
                </thead>
                <tbody class="divide-y" style="border-color:#EAF2EC;">
                    @forelse($defenses as $def)
                        @php
                            $group = $def->application?->group;
                            $leader = $group?->leader;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-4 px-6">
                                <div class="font-bold text-slate-900">{{ $group?->name ?? 'Kelompok Mandiri' }}</div>
                                <div class="text-xs text-slate-500">Ketua: {{ $leader?->name ?? '-' }} ({{ $leader?->nim ?? '-' }})</div>
                            </td>

                            <td class="py-4 px-4">
                                <div class="font-bold text-slate-800">{{ $def->application?->company?->name ?? 'Mitra Magang' }}</div>
                                <div class="text-xs text-slate-500">{{ $def->application?->company?->city ?? 'Indonesia' }}</div>
                            </td>

                            <td class="py-4 px-4">
                                <div class="font-bold text-slate-800">{{ $def->application?->dpl?->name ?? 'Belum Ditugaskan' }}</div>
                                <div class="text-xs text-slate-500">NIP: {{ $def->application?->dpl?->nip ?? '-' }}</div>
                            </td>

                            <td class="py-4 px-4">
                                @if($def->report_file)
                                    <a href="{{ asset('storage/' . $def->report_file) }}" target="_blank"
                                       class="inline-flex items-center gap-1 px-3 py-1 rounded-xl text-xs font-bold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 transition">
                                        📄 Baca Laporan
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>

                            <td class="py-4 px-4">
                                @php
                                    $sBadge = match($def->defense_status) {
                                        'terjadwal' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'label' => 'Terjadwal'],
                                        'terdaftar' => ['bg' => 'bg-amber-100', 'text' => 'text-amber-800', 'label' => 'Menunggu Jadwal'],
                                        'selesai'   => ['bg' => 'bg-emerald-100', 'text' => 'text-emerald-800', 'label' => 'Selesai'],
                                        default     => ['bg' => 'bg-slate-100', 'text' => 'text-slate-600', 'label' => $def->defense_status],
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $sBadge['bg'] }} {{ $sBadge['text'] }}">
                                    {{ $sBadge['label'] }}
                                </span>
                            </td>

                            <td class="py-4 px-4">
                                @if($def->defense_date)
                                    <div class="font-bold text-slate-800">{{ $def->defense_date->translatedFormat('d M Y, H:i') }}</div>
                                    <div class="text-xs text-slate-500">Ruang: {{ $def->defense_room ?? 'TBA' }}</div>
                                @else
                                    <span class="text-xs text-slate-400 font-medium">Belum Diatur</span>
                                @endif
                            </td>

                            <td class="py-4 px-4 text-right">
                                {{-- Form Penjadwalan Cepat --}}
                                <details class="inline-block text-left">
                                    <summary class="cursor-pointer px-3.5 py-1.5 rounded-full text-xs font-bold transition hover:opacity-90 inline-flex items-center gap-1"
                                             style="background:#EAF2EC; color:#0E3D32;">
                                        <span>⚙️ {{ $def->defense_date ? 'Ubah Jadwal' : 'Atur Jadwal' }}</span>
                                    </summary>
                                    <div class="absolute right-8 mt-2 w-72 bg-white rounded-2xl p-4 shadow-xl border border-slate-200 z-50 space-y-3">
                                        <p class="font-bold text-xs text-slate-800">Plotting Jadwal Sidang</p>
                                        <form action="{{ route('admin.defenses.schedule', $def) }}" method="POST" class="space-y-2.5">
                                            @csrf
                                            <div>
                                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Waktu Sidang</label>
                                                <input type="datetime-local" name="defense_date" required
                                                       value="{{ $def->defense_date ? $def->defense_date->format('Y-m-d\TH:i') : '' }}"
                                                       class="w-full text-xs px-2.5 py-1.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Ruangan / Link</label>
                                                <input type="text" name="defense_room" placeholder="Contoh: Lab Jaringan / Zoom" required
                                                       value="{{ $def->defense_room }}"
                                                       class="w-full text-xs px-2.5 py-1.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                                            </div>
                                            <button type="submit"
                                                    class="w-full py-2 rounded-full text-xs font-bold text-white transition hover:opacity-90"
                                                    style="background:#0E3D32;">
                                                Simpan Jadwal
                                            </button>
                                        </form>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="text-3xl">📋</div>
                                    <p class="font-bold text-slate-700">Tidak ada data pendaftaran sidang</p>
                                    <p class="text-xs text-slate-400">Belum ada mahasiswa yang mengajukan jadwal sidang magang.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($defenses->hasPages())
            <div class="px-6 py-4 border-t" style="border-color:#EAF2EC;">
                {{ $defenses->links() }}
            </div>
        @endif
    </div>

</div>
</div>
@endsection
