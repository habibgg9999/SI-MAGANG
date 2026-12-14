@extends('layouts.app')

@section('title', 'Kelola Mitra & Kuota - Panel Koordinator')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <!-- 1. HEADER SECTION -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                Koordinator Magang Program Studi
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                Kelola mitra &amp; kuota magang.
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Atur instansi resmi, pantau status kuota, dan tentukan ketersediaan slot mahasiswa.
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <a href="{{ route('admin.dashboard') }}"
               class="inline-flex items-center gap-1.5 px-3.5 h-10 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold border border-slate-200/80 shadow-2xs transition-all whitespace-nowrap shrink-0">
                <span>Dashboard</span>
            </a>
            <a href="{{ route('admin.companies.create') }}"
               class="inline-flex items-center gap-1.5 px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Mitra Baru</span>
            </a>
        </div>
    </div>

    <!-- 2. FILTER & SEARCH BAR -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
        <form method="GET" action="{{ route('admin.companies.index') }}" class="flex flex-col sm:flex-row items-center gap-3">
            <div class="relative flex-1 w-full">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input type="text"
                       name="search"
                       value="{{ $search }}"
                       placeholder="Cari nama instansi, kota, bidang kerja, atau PIC..."
                       class="w-full h-10 pl-10 pr-4 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
            </div>

            <div class="w-full sm:w-52 shrink-0">
                <select name="type" onchange="this.form.submit()" class="w-full h-10 px-3.5 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-700 cursor-pointer focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                    <option value="">Semua tipe instansi</option>
                    <option value="pemerintah" {{ $type === 'pemerintah' ? 'selected' : '' }}>Pemerintah</option>
                    <option value="BUMN" {{ $type === 'BUMN' ? 'selected' : '' }}>BUMN</option>
                    <option value="swasta" {{ $type === 'swasta' ? 'selected' : '' }}>Swasta</option>
                    <option value="NGO" {{ $type === 'NGO' ? 'selected' : '' }}>NGO</option>
                </select>
            </div>

            <button type="submit" class="w-full sm:w-auto h-10 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 shadow-xs transition-colors whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" /></svg>
                <span>Filter</span>
            </button>
        </form>
    </div>

    <!-- 3. TABEL DATA MITRA -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-1">
            <h3 class="text-base font-semibold tracking-normal text-slate-900">Daftar mitra terdaftar</h3>
            <span class="text-xs text-slate-500 font-medium font-sans tabular-nums">Total {{ $companies->total() }} mitra di sistem</span>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200/80">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-3.5 px-5">Nama Instansi / Mitra</th>
                        <th class="py-3.5 px-4">Tipe &amp; Lokasi</th>
                        <th class="py-3.5 px-4 text-center">Status Kuota</th>
                        <th class="py-3.5 px-4 text-right">Kuota Resmi</th>
                        <th class="py-3.5 px-4 text-right">Diterima</th>
                        <th class="py-3.5 px-4 text-center">Publikasi</th>
                        <th class="py-3.5 px-4">Kontak PIC</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($companies as $company)
                        @php
                            $status = $company->quota_status;
                            $level = $status['level'] ?? 'green';
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-5 min-w-0 max-w-xs">
                                @if($company->is_active && $company->is_approved)
                                    <a href="{{ route('companies.show', $company) }}" class="font-semibold text-slate-900 hover:text-indigo-600 transition-colors break-words">
                                        {{ $company->name }}
                                    </a>
                                @else
                                    <span class="font-semibold text-slate-700 break-words">{{ $company->name }}</span>
                                @endif
                                <p class="text-[11px] text-slate-500 mt-0.5 break-words">{{ $company->field ?? 'Sistem informasi' }}</p>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200 whitespace-nowrap">
                                    {{ ucfirst($company->type) }}
                                </span>
                                <p class="text-[11px] text-slate-500 mt-1">{{ $company->city ?? 'Indonesia' }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($level === 'green')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Tersedia</span>
                                    </span>
                                @elseif($level === 'yellow')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Terbatas</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 whitespace-nowrap">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        <span>Penuh</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right font-semibold text-slate-900 font-sans tabular-nums whitespace-nowrap">{{ $company->quota }} slot</td>
                            <td class="py-3.5 px-4 text-right font-semibold text-emerald-700 font-sans tabular-nums whitespace-nowrap">{{ $company->accepted_members_count }} mhs</td>
                            <td class="py-3.5 px-4 text-center">
                                <form action="{{ route('admin.companies.toggle-active', $company) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold cursor-pointer ring-1 ring-inset transition-colors whitespace-nowrap {{ $company->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-500 ring-slate-200' }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $company->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                        <span>{{ $company->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                </form>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 min-w-0 max-w-[180px]">
                                <div class="font-medium text-slate-800 break-words">{{ $company->contact_person ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500 font-sans tabular-nums break-all">{{ $company->contact_phone ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.companies.edit', $company) }}"
                                       class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-50 hover:border-indigo-300 shadow-2xs transition-colors whitespace-nowrap shrink-0">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.companies.destroy', $company) }}" method="POST" onsubmit="return confirm('Hapus instansi ini?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-8 text-slate-400">Tidak ada mitra yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-2 text-xs text-slate-400">
            <div class="tabular-nums">
                Menampilkan {{ $companies->firstItem() ?? 0 }}&ndash;{{ $companies->lastItem() ?? 0 }} dari {{ $companies->total() }} mitra
            </div>
            <div>
                {{ $companies->links() }}
            </div>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-2 text-xs text-slate-400">
        <div>Manajemen Mitra Resmi &bull; SI-MAGANG</div>
        <div class="tabular-nums">{{ now()->translatedFormat('d M Y • H.i') }} WIB</div>
    </div>

</div>
@endsection
