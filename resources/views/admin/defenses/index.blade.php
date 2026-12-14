@extends('layouts.app')

@section('title', 'Jadwal & Pendaftaran Sidang Magang')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 space-y-1">
            <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                </svg>
                <span>Koordinator Magang Program Studi</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Jadwal &amp; Pendaftaran Sidang Magang</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Kelola pendaftaran seminar hasil magang per mahasiswa, verifikasi naskah laporan akhir individu, dan tetapkan ruang sidang.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}"
           class="inline-flex items-center gap-2 px-4 h-10 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-xs self-start sm:self-auto whitespace-nowrap shrink-0">
            <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Dashboard
        </a>
    </div>

    {{-- Filter Tabs --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @php
                $tabs = [
                    '' => 'Semua Pendaftaran',
                    'terdaftar' => 'Menunggu Jadwal',
                    'terjadwal' => 'Terjadwal',
                    'selesai' => 'Selesai',
                ];
            @endphp
            @foreach ($tabs as $tabKey => $tabLabel)
                @php $active = ($status ?? '') === $tabKey; @endphp
                <a href="{{ route('admin.defenses.index', $tabKey !== '' ? ['status' => $tabKey] : []) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-semibold transition whitespace-nowrap shrink-0 {{ $active ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>
        <span class="px-3 py-1.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs font-medium text-slate-600 font-sans tabular-nums whitespace-nowrap shrink-0">
            Total: <span class="font-semibold text-slate-900">{{ $defenses->total() }}</span> pendaftar
        </span>
    </div>

    {{-- Defenses Table / List --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        @if ($defenses->isEmpty())
            <div class="py-16 px-6 text-center space-y-3">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                    </svg>
                </div>
                <p class="text-sm font-semibold text-slate-900">Tidak ada data pendaftaran sidang</p>
                <p class="text-xs text-slate-500">Belum ada mahasiswa yang mendaftar sidang pada kategori status ini.</p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($defenses as $def)
                    @php
                        $group = $def->application?->group;
                        $leader = $group?->leader;
                        $student = $def->user ?? $leader;
                        $company = $def->application?->company;
                        $dpl = $def->application?->dpl;
                        $statusBadge = match ($def->defense_status) {
                            'terjadwal' => 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20',
                            'selesai' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                            default => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
                        };
                        $statusDot = match ($def->defense_status) {
                            'terjadwal' => 'bg-indigo-500',
                            'selesai' => 'bg-emerald-500',
                            default => 'bg-amber-500',
                        };
                        $statusLabel = match ($def->defense_status) {
                            'terjadwal' => 'Terjadwal',
                            'selesai' => 'Selesai',
                            default => 'Menunggu Jadwal',
                        };
                    @endphp
                    <div class="p-5 sm:p-6 hover:bg-slate-50/50 transition">
                        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                            <div class="flex items-start gap-3.5 min-w-0 flex-1">
                                @if($student?->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($student->avatar))
                                    <a href="{{ asset('storage/' . $student->avatar) }}" target="_blank" rel="noopener noreferrer"
                                       data-lightbox-src="{{ asset('storage/' . $student->avatar) }}"
                                       data-lightbox-title="Foto Profil — {{ $student->name }}"
                                       class="shrink-0 block rounded-xl">
                                        <img src="{{ asset('storage/' . $student->avatar) }}" alt="{{ $student->name }}"
                                             class="w-11 h-11 rounded-xl object-cover ring-1 ring-slate-200 hover:ring-indigo-400 transition">
                                    </a>
                                @else
                                    <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-700 font-bold text-sm flex items-center justify-center shrink-0 border border-indigo-100">
                                        {{ strtoupper(substr($student?->name ?? 'MH', 0, 2)) }}
                                    </div>
                                @endif

                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-base font-semibold tracking-normal text-slate-900 break-words">{{ $student?->name ?? 'Mahasiswa #' . $def->id }}</h3>
                                        @if($student?->nim)
                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono tabular-nums text-[11px] font-medium shrink-0">
                                                NIM: {{ $student->nim }}
                                            </span>
                                        @endif
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap shrink-0 {{ $statusBadge }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $statusDot }}"></span>
                                            {{ $statusLabel }}
                                        </span>
                                    </div>

                                    @if($def->title)
                                        <p class="text-xs font-medium text-slate-700 break-words">{{ $def->title }}</p>
                                    @endif

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-x-6 gap-y-1.5 text-xs text-slate-600">
                                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                            <span class="text-slate-400">Kelompok:</span>
                                            <span class="font-medium text-slate-800 break-words">{{ $group?->name ?? '-' }}</span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                            <span class="text-slate-400">Mitra:</span>
                                            <span class="font-medium text-slate-800 break-words">{{ $company?->name ?? '-' }}</span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                            <span class="text-slate-400">DPL:</span>
                                            <span class="font-medium text-slate-800 break-words">{{ $dpl?->name ?? 'Belum ditetapkan' }}</span>
                                        </div>
                                    </div>

                                @if ($def->defense_date || $def->defense_room)
                                    <div class="inline-flex flex-wrap items-center gap-3 pt-1 text-xs text-indigo-700 bg-indigo-50/70 border border-indigo-100 rounded-xl px-3 py-1.5 tabular-nums">
                                        <span class="inline-flex items-center gap-1.5 font-medium">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            {{ $def->defense_date?->format('d M Y, H:i') ?? 'Waktu belum ditentukan' }}
                                        </span>
                                        <span class="text-indigo-300">|</span>
                                        <span class="inline-flex items-center gap-1.5 font-medium">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                            </svg>
                                            Ruang: {{ $def->defense_room ?? '-' }}
                                        </span>
                                    </div>
                                @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                @if ($def->report_file)
                                    <a href="{{ route('reports.download', $def) }}" target="_blank"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition whitespace-nowrap shrink-0">
                                        <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                        </svg>
                                        Unduh Draf Laporan
                                    </a>
                                @endif
                                @if (in_array($def->defense_status, ['terdaftar', 'terjadwal']))
                                    <form action="{{ route('admin.defenses.complete', $def) }}" method="POST"
                                          data-confirm="Tandai sidang laporan akhir {{ $student?->name ?? 'mahasiswa ini' }} selesai?">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl hover:bg-emerald-100 transition whitespace-nowrap shrink-0">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                            </svg>
                                            Tandai Selesai
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        {{-- Inline Schedule Form via <details> --}}
                        @if ($def->defense_status !== 'selesai')
                        <details class="mt-4 pt-4 border-t border-slate-100 group">
                            <summary class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold cursor-pointer list-none select-none transition {{ $def->defense_date ? 'bg-slate-100 text-slate-700 hover:bg-slate-200/70' : 'bg-indigo-600 text-white hover:bg-indigo-700 shadow-xs' }}">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                                </svg>
                                {{ $def->defense_date ? 'Ubah Jadwal Sidang' : 'Atur Jadwal Sidang' }}
                            </summary>

                            <form action="{{ route('admin.defenses.schedule', $def) }}" method="POST"
                                  class="mt-3 p-4 bg-slate-50/70 rounded-xl border border-slate-200/80 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                                @csrf
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Tanggal & Jam Sidang</label>
                                    <input type="datetime-local" name="defense_date" required
                                           value="{{ $def->defense_date?->format('Y-m-d\TH:i') }}"
                                           class="w-full tabular-nums bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700 mb-1">Ruangan / Tautan Sidang</label>
                                    <input type="text" name="defense_room" required
                                           value="{{ $def->defense_room }}"
                                           placeholder="Contoh: Ruang Sidang TI-201"
                                           class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                                </div>
                                <div>
                                    <button type="submit"
                                            class="w-full inline-flex justify-center items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                        </svg>
                                        Simpan Jadwal
                                    </button>
                                </div>
                            </form>
                        </details>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($defenses->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40">
                    {{ $defenses->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
