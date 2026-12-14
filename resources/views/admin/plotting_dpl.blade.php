@extends('layouts.app')
@section('title', 'Plotting DPL')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">Koordinator Magang Program Studi</span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">Plotting Dosen Pembimbing Lapangan (DPL)</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">Penetapan Dosen Pembimbing Lapangan (DPL) untuk kelompok magang yang telah diterima instansi mitra.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}"
           class="inline-flex items-center gap-1.5 px-3.5 h-10 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold border border-slate-200/80 shadow-2xs transition-all whitespace-nowrap shrink-0">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            <span>Kembali ke Admin</span>
        </a>
    </div>

    {{-- Belum Punya DPL --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-semibold tracking-normal text-slate-900">Belum Ada DPL</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold font-sans tabular-nums bg-indigo-600 text-white whitespace-nowrap shrink-0">{{ $unassigned->count() }}</span>
                </div>
                <p class="text-xs text-slate-600 mt-0.5">Kelompok yang sudah diterima namun belum ditetapkan DPL-nya.</p>
            </div>
        </div>

        @if($unassigned->isEmpty())
            <div class="py-10 text-center text-slate-400 space-y-2">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </div>
                <p class="text-sm font-semibold text-slate-700">Semua kelompok sudah memiliki DPL.</p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($unassigned as $app)
                    <div class="px-6 py-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4 hover:bg-slate-50/40 transition-colors">
                        <div class="space-y-1.5 min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold text-sm text-slate-900 break-words">{{ $app->group?->name ?? '-' }}</span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 whitespace-nowrap shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Diterima</span>
                                </span>
                                @if($app->loa_file)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 whitespace-nowrap shrink-0">
                                        LoA (Surat Diterima) Ada
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-600 break-words">{{ $app->company?->name ?? '-' }} &bull; {{ $app->company?->city ?? '-' }}</p>
                            <div class="flex gap-1.5 flex-wrap pt-1">
                                @php
                                    $unassignedMembers = ($app->group?->activeUsers?->isNotEmpty() ?? false)
                                        ? $app->group->activeUsers
                                        : ($app->group?->members?->map->user?->filter()->values() ?? collect());
                                @endphp
                                @foreach($unassignedMembers as $m)
                                    <span class="text-[11px] px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200 whitespace-nowrap">{{ $m->name }}</span>
                                @endforeach
                            </div>
                        </div>

                        <form action="{{ route('admin.plotting-dpl.assign', $app) }}" method="POST"
                              class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
                            @csrf
                            <select name="dpl_id" required
                                    class="h-10 text-xs sm:text-sm rounded-xl px-3.5 bg-slate-50/70 focus:bg-white border border-slate-200 text-slate-900 min-w-[220px] focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                                <option value="">-- Pilih DPL --</option>
                                @foreach($dplUsers as $dpl)
                                    <option value="{{ $dpl->id }}">{{ $dpl->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit"
                                    class="inline-flex items-center justify-center gap-1.5 px-4 h-10 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-colors whitespace-nowrap shrink-0">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <span>Tugaskan</span>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Sudah Ada DPL --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 flex items-center justify-between">
            <h2 class="font-semibold text-base text-slate-900 tracking-normal">Sudah Memiliki DPL</h2>
        </div>
        @if($assigned->isEmpty())
            <div class="py-10 text-center text-xs text-slate-400">Belum ada kelompok yang memiliki DPL.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs sm:text-sm text-left">
                    <thead class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            @foreach(['Kelompok', 'Instansi', 'DPL', 'Mahasiswa', 'Surat Tugas'] as $h)
                                <th class="px-5 py-3.5">{{ $h }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($assigned as $app)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="px-5 py-4 font-semibold text-slate-900 min-w-0 max-w-xs break-words">{{ $app->group?->name ?? '-' }}</td>
                                <td class="px-5 py-4 text-xs text-slate-600 min-w-0 max-w-xs break-words">{{ $app->company?->name ?? '-' }}</td>
                                <td class="px-5 py-4 min-w-0 max-w-xs">
                                    <p class="font-semibold text-slate-900 break-words">{{ $app->dpl?->name ?? '-' }}</p>
                                    <p class="text-xs text-slate-500 break-all">{{ $app->dpl?->email ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex gap-1.5 flex-wrap">
                                        @php
                                            $groupMembers = ($app->group?->activeUsers?->isNotEmpty() ?? false)
                                                ? $app->group->activeUsers
                                                : ($app->group?->members?->map->user?->filter()->values() ?? collect());
                                        @endphp
                                        @foreach($groupMembers->take(3) as $m)
                                            <span class="text-[11px] px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200 whitespace-nowrap">{{ $m->name }}</span>
                                        @endforeach
                                        @if($groupMembers->count() > 3)
                                            <span class="text-[11px] text-slate-400 tabular-nums">+{{ $groupMembers->count() - 3 }} lainnya</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="flex flex-col items-start gap-2">
                                        @if(str_contains($app->notes ?? '', '[DPL_LETTER]'))
                                            <a href="{{ route('admin.plotting-dpl.download-letter', $app) }}" target="_blank" rel="noopener noreferrer"
                                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 text-xs font-semibold hover:bg-indigo-100 transition-colors whitespace-nowrap shrink-0">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                <span>Unduh Surat Tugas</span>
                                            </a>
                                        @else
                                            <span class="text-xs text-slate-400">&mdash;</span>
                                        @endif
                                        <details class="w-full">
                                            <summary class="text-[11px] font-semibold text-slate-600 hover:text-indigo-600 cursor-pointer select-none list-none">
                                                Ganti DPL &darr;
                                            </summary>
                                            <form action="{{ route('admin.plotting-dpl.assign', $app) }}" method="POST"
                                                  data-confirm="Alihkan penugasan DPL untuk {{ $app->group?->name ?? 'kelompok ini' }}? Surat Tugas & QR lama akan dicabut otomatis."
                                                  class="mt-2 flex items-center gap-1.5">
                                                @csrf
                                                <select name="dpl_id" required
                                                        class="h-8 text-[11px] rounded-lg px-2 bg-white border border-slate-200 text-slate-800 max-w-[180px] focus:border-indigo-500 focus:outline-none">
                                                    @foreach($dplUsers as $dpl)
                                                        <option value="{{ $dpl->id }}" @selected((int) $app->dpl_id === (int) $dpl->id)>{{ $dpl->name }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit"
                                                        class="h-8 px-2.5 rounded-lg text-[11px] font-semibold bg-indigo-600 hover:bg-indigo-700 text-white transition whitespace-nowrap">
                                                    Simpan
                                                </button>
                                            </form>
                                        </details>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-slate-100">{{ $assigned->links() }}</div>
        @endif
    </div>

    {{-- Info Card --}}
    <div class="bg-indigo-50/70 ring-1 ring-inset ring-indigo-600/20 rounded-2xl p-5 flex items-start gap-3 text-xs">
        <svg class="w-4 h-4 text-indigo-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <div>
            <p class="font-bold text-indigo-900">Belum ada DPL di sistem?</p>
            <p class="text-indigo-900/80 mt-0.5 leading-relaxed">
                Tambahkan akun dosen dengan role <code class="font-mono bg-white/80 px-1.5 py-0.5 rounded">dpl</code> melalui halaman
                <a href="{{ route('admin.users.index') }}" class="underline font-semibold text-indigo-700">manajemen pengguna</a>.
                DPL akan otomatis muncul di daftar dropdown penugasan.
            </p>
        </div>
    </div>

</div>
@endsection
