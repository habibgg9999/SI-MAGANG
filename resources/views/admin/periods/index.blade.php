@extends('layouts.app')

@section('title', 'Manajemen Periode Magang')
@section('suppress_global_errors', true)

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
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Manajemen Periode Magang</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Tetapkan jadwal pendaftaran magang serta ambang batas minimal semester mahasiswa.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}"
           class="inline-flex items-center gap-2 px-4 h-10 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-xs self-start sm:self-auto whitespace-nowrap shrink-0">
            <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Dashboard
        </a>
    </div>

    {{-- Create Period Form --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6">
        <h2 class="text-base font-semibold text-slate-900 mb-4">Buat Periode Baru</h2>

        @if ($errors->any())
            <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200/80 p-3.5 text-xs text-rose-700">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.periods.store') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-medium text-slate-700 mb-1">Nama Periode <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           placeholder="Contoh: Semester Genap 2026/2027"
                           class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Mulai Daftar <span class="text-rose-500">*</span></label>
                    <input type="date" name="registration_start" value="{{ old('registration_start') }}" required
                           class="w-full tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Batas Daftar <span class="text-rose-500">*</span></label>
                    <input type="date" name="registration_end" value="{{ old('registration_end') }}" required
                           class="w-full tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Tahun Akademik</label>
                    <input type="text" name="academic_year" value="{{ old('academic_year', now()->year . '/' . (now()->year + 1)) }}"
                           placeholder="Contoh: 2026/2027"
                           class="w-full tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>
                <div>
                    <input type="hidden" name="min_sks" value="0">
                    <label class="block text-xs font-medium text-slate-700 mb-1">Min Semester <span class="text-rose-500">*</span></label>
                    <input type="number" name="min_semester" value="{{ old('min_semester', 5) }}" min="1" max="14" required
                           class="w-full tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Mulai Pelaksanaan Magang</label>
                    <input type="date" name="internship_start" value="{{ old('internship_start') }}"
                           class="w-full tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Selesai Pelaksanaan Magang</label>
                    <input type="date" name="internship_end" value="{{ old('internship_end') }}"
                           class="w-full tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-slate-100">
                <label class="inline-flex items-center gap-2.5 cursor-pointer text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active'))
                           class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>Langsung jadikan sebagai periode aktif</span>
                </label>
                <button type="submit"
                        class="inline-flex justify-center items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Simpan Periode
                </button>
            </div>
        </form>
    </div>

    {{-- Periods Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                <thead class="bg-slate-50/80 border-b border-slate-200/80">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nama Periode</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Jadwal Pendaftaran</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Syarat Akademik</th>
                        <th class="px-6 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Status</th>
                        <th class="px-6 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($periods as $p)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-6 py-4 font-semibold text-slate-900 min-w-0 max-w-xs break-words">{{ $p->name }}</td>
                            <td class="px-6 py-4 text-slate-600 tabular-nums text-xs">
                                {{ $p->registration_start->format('d M Y') }} – {{ $p->registration_end->format('d M Y') }}
                            </td>
                            <td class="px-6 py-4 text-slate-700 tabular-nums text-xs font-medium">
                                Minimal Semester {{ $p->min_semester }}
                            </td>
                            <td class="px-6 py-4">
                                @if ($p->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-300/60">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if (! $p->is_active)
                                    <div class="inline-flex items-center gap-2">
                                        <form action="{{ route('admin.periods.activate', $p) }}" method="POST">
                                            @csrf
                                            <button type="submit"
                                                    class="px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-xl transition">
                                                Aktifkan
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.periods.destroy', $p) }}" method="POST"
                                              data-confirm="Hapus periode {{ $p->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-3 py-1.5 text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl transition">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">Sedang berjalan</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-6 text-center text-sm text-slate-500">
                                Belum ada periode magang yang dibuat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (method_exists($periods, 'hasPages') && $periods->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40">
                {{ $periods->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
