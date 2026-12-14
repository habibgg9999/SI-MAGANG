@extends('layouts.app')

@section('title', 'Daftar Mahasiswa — TU')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 space-y-1.5">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold uppercase tracking-wider">
                <a href="{{ route('tu.dashboard') }}" class="text-indigo-600 hover:text-indigo-700 transition-colors">Admin Tata Usaha (TU)</a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-500">Daftar Mahasiswa</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Daftar Mahasiswa</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Total <span class="font-semibold font-sans tabular-nums text-slate-800">{{ $students->total() }}</span> mahasiswa terdaftar dalam sistem magang.</p>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap">
            <a href="{{ route('tu.dashboard') }}"
               class="inline-flex items-center gap-1.5 h-10 px-4 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-xs whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Dashboard
            </a>
            <a href="{{ route('tu.students.export-csv', request()->query()) }}"
               class="inline-flex items-center gap-1.5 h-10 px-4 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs transition whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                Ekspor CSV
            </a>
        </div>
    </div>

    {{-- Search & Filter --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4">
        <form method="GET" action="{{ route('tu.students') }}" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
            <div class="flex-1 min-w-0">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Cari Nama / NIM</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Ketik nama atau NIM mahasiswa..."
                           class="w-full h-10 pl-10 pr-4 text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>
            </div>
            <div class="sm:w-56">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Status Dokumen</label>
                <select name="doc_status"
                        class="w-full h-10 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                    <option value="">Semua Status</option>
                    @foreach($docStatuses as $val => $label)
                        <option value="{{ $val }}" @selected(request('doc_status') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="submit"
                        class="h-10 px-5 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs transition whitespace-nowrap shrink-0">
                    Cari
                </button>
                @if(request('search') || request('doc_status'))
                    <a href="{{ route('tu.students') }}"
                       class="inline-flex items-center h-10 px-4 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200/70 rounded-xl transition whitespace-nowrap shrink-0">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Students Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        @if($students->isEmpty())
            <div class="py-16 px-6 text-center space-y-3">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </div>
                <p class="font-semibold text-base text-slate-900">Tidak ada mahasiswa ditemukan</p>
                <p class="text-xs text-slate-500">Coba ubah kata kunci pencarian atau filter status dokumen.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full divide-y divide-slate-200/80 text-sm">
                    <thead class="bg-slate-50/80 border-b border-slate-200/80">
                        <tr>
                            <th class="pl-4 pr-2 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 w-10">No</th>
                            <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mahasiswa</th>
                            <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">NIM</th>
                            <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Prodi / Angkatan</th>
                            <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Status Dokumen</th>
                            <th class="px-3 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Instansi Magang</th>
                            <th class="pl-2 pr-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($students as $i => $student)
                            @php
                                $doc = $student->initialDocument;
                                $group = $student->activeGroups->first();
                                $app = $group?->latestApplication;
                                $shortDocLabel = match($doc?->status) {
                                    'draft'                => 'Draft',
                                    'submitted'            => 'Menunggu Koordinator',
                                    'verified_koordinator' => $doc->tu_letter_issued_at ? 'Surat TU Terbit' : 'Siap Surat TU',
                                    'approved_cdc'         => 'Surat CDC Terbit',
                                    'rejected'             => 'Perlu Revisi',
                                    default                => 'Belum Unggah',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition align-middle">
                                <td class="pl-4 pr-2 py-3 text-xs text-slate-400 font-sans tabular-nums">{{ $students->firstItem() + $i }}</td>
                                <td class="px-3 py-3 min-w-0 max-w-[210px]">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        @if($student->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($student->avatar))
                                            <a href="{{ asset('storage/' . $student->avatar) }}" target="_blank" rel="noopener noreferrer"
                                               data-lightbox-src="{{ asset('storage/' . $student->avatar) }}"
                                               data-lightbox-title="Foto Profil — {{ $student->name }}"
                                               title="Klik untuk memperbesar foto profil"
                                               class="shrink-0 block rounded-full">
                                                <img src="{{ asset('storage/' . $student->avatar) }}" alt="{{ $student->name }}"
                                                     class="w-7 h-7 rounded-full object-cover ring-1 ring-slate-200 hover:ring-indigo-400 transition">
                                            </a>
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <p class="font-semibold text-xs sm:text-sm text-slate-900 truncate" title="{{ $student->name }}">{{ $student->name }}</p>
                                            <p class="text-[11px] text-slate-500 truncate" title="{{ $student->email }}">{{ $student->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 font-mono text-xs tabular-nums text-slate-700 whitespace-nowrap">{{ $student->nim ?? '-' }}</td>
                                <td class="px-3 py-3 min-w-0 max-w-[140px]">
                                    <p class="text-xs font-medium text-slate-800 leading-snug break-words">{{ $student->prodi ?? '-' }}</p>
                                    <p class="text-[11px] font-sans tabular-nums text-slate-500 whitespace-nowrap">{{ $student->angkatan ?? '-' }} / Sem {{ $student->semester ?? '-' }}</p>
                                </td>
                                <td class="px-3 py-3">
                                    @if($doc)
                                        <span title="{{ $doc->status_label }}"
                                              class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold whitespace-nowrap shrink-0 {{ $doc->status_badge_class }}">
                                            <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $doc->status_dot_class }}"></span>
                                            <span>{{ $shortDocLabel }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-500 ring-1 ring-inset ring-slate-300/60 whitespace-nowrap shrink-0">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400 shrink-0"></span>
                                            <span>Belum Unggah</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-xs min-w-0 max-w-[175px]">
                                    @if($app?->company)
                                        <p class="font-semibold text-slate-800 leading-snug break-words line-clamp-2" title="{{ $app->company->name }}">{{ $app->company->name }}</p>
                                        @php
                                            $appBadge = match($app->status ?? '') {
                                                'menunggu'   => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
                                                'diterima'   => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                                                'ditolak'    => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
                                                'selesai'    => 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20',
                                                default      => 'bg-slate-100 text-slate-600',
                                            };
                                        @endphp
                                        <span class="mt-1 inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium whitespace-nowrap shrink-0 {{ $appBadge }}">
                                            {{ ucfirst($app->status) }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">Belum Mendaftar</span>
                                    @endif
                                </td>
                                <td class="pl-2 pr-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('tu.students.show', $student) }}"
                                       class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 transition whitespace-nowrap shrink-0">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($students->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40">
                    {{ $students->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
