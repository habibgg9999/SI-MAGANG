@extends('layouts.app')

@section('title', 'Radar Kuota - Eksplorasi Mitra')

@section('content')
@php
    $activePeriodRadar = \App\Models\InternshipPeriod::currentActive();
@endphp
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <!-- 1. HEADER SECTION -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-indigo-600">
                Radar Kuota Instansi Magang
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                Temukan tempat bertumbuh.
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Pantau sisa kuota mitra, antrean pendaftar menunggu, dan pilih penempatan terbaik untuk tim Anda.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @auth
                @if(auth()->user()->isMahasiswa())
                    <a href="{{ route('company-requests.create') }}"
                       class="inline-flex items-center gap-2 px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Usulkan Instansi Baru</span>
                    </a>
                @endif
            @endauth
            <a href="{{ route('companies.index') }}"
               class="inline-flex items-center gap-2 px-3.5 h-10 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold border border-slate-200/80 shadow-2xs transition-all whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>Reset Filter</span>
            </a>
        </div>
    </div>

    <!-- KPI SUMMARY ROW -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] min-w-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Mitra Aktif</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-sans tabular-nums tracking-tight">{{ $totalCompanies ?? 0 }}</p>
            <p class="text-xs text-slate-400 mt-0.5">Terverifikasi Koordinator</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] min-w-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">Total Kuota</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-sans tabular-nums tracking-tight">{{ $totalQuota ?? 0 }}</p>
            <p class="text-xs text-slate-400 mt-0.5 font-sans tabular-nums">Sisa {{ max(0, ($totalQuota ?? 0) - ($totalAcceptedMembers ?? 0)) }} kursi terbuka</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] min-w-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600">Mahasiswa Diterima</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-sans tabular-nums tracking-tight">{{ $totalAcceptedMembers ?? 0 }}</p>
            <p class="text-xs text-slate-400 mt-0.5">Telah menempati kuota</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] min-w-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-600">Pendaftar Menunggu</span>
            <p class="text-2xl font-bold text-slate-900 mt-1 font-sans tabular-nums tracking-tight">{{ $totalPendingMembers ?? 0 }}</p>
            <p class="text-xs text-slate-400 mt-0.5">Menunggu konfirmasi mitra</p>
        </div>
    </div>

    <!-- 2. SEARCH & FILTER CONTAINER -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
        <form method="GET" action="{{ route('companies.index') }}" class="space-y-4">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            @if(request('sort'))
                <input type="hidden" name="sort" value="{{ request('sort') }}">
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
                <!-- Search Input -->
                <div class="relative sm:col-span-2 lg:col-span-4 min-w-0">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama instansi, kota, atau bidang magang..."
                           class="w-full h-10 pl-10 pr-4 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                </div>

                <!-- Tipe Select -->
                <div class="lg:col-span-2 min-w-0">
                    <select name="type" onchange="this.form.submit()"
                            class="w-full h-10 px-3.5 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-700 cursor-pointer focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                        <option value="">Semua kategori</option>
                        @foreach($types ?? ['pemerintah', 'swasta', 'BUMN', 'NGO'] as $t)
                            <option value="{{ $t }}" {{ request('type') === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Lokasi Select -->
                <div class="lg:col-span-2 min-w-0">
                    <select name="city" onchange="this.form.submit()"
                            class="w-full h-10 px-3.5 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-700 cursor-pointer focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                        <option value="">Semua lokasi</option>
                        @foreach($cities as $c)
                            <option value="{{ $c }}" {{ request('city') === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Bidang Select -->
                <div class="lg:col-span-2 min-w-0">
                    <select name="field" onchange="this.form.submit()"
                            class="w-full h-10 px-3.5 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-700 cursor-pointer focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                        <option value="">Semua bidang</option>
                        @foreach($fields as $f)
                            <option value="{{ $f }}" {{ request('field') === $f ? 'selected' : '' }}>{{ $f }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-2">
                    <button type="submit"
                            class="w-full h-10 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-colors whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter</span>
                    </button>
                </div>
            </div>

            <!-- Filter Status Pills & Info -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold tabular-nums whitespace-nowrap transition-all {{ !request('status') ? 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 ring-1 ring-inset ring-slate-200' }}">
                        <span>Semua mitra {{ $totalCompanies ?? 0 }}</span>
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['status' => 'green', 'page' => null]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold tabular-nums whitespace-nowrap transition-all {{ request('status') === 'green' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 ring-1 ring-inset ring-slate-200' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>Tersedia {{ $greenCount ?? 0 }}</span>
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['status' => 'yellow', 'page' => null]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold tabular-nums whitespace-nowrap transition-all {{ request('status') === 'yellow' ? 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 ring-1 ring-inset ring-slate-200' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                        <span>Terbatas {{ $yellowCount ?? 0 }}</span>
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['status' => 'red', 'page' => null]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold tabular-nums whitespace-nowrap transition-all {{ request('status') === 'red' ? 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20' : 'bg-slate-50 text-slate-600 hover:bg-slate-100 ring-1 ring-inset ring-slate-200' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                        <span>Penuh {{ $redCount ?? 0 }}</span>
                    </a>
                </div>

                <span class="text-xs text-slate-400">
                    Kuota diperbarui secara real-time oleh Koordinator Magang Program Studi
                </span>
            </div>
        </form>
    </div>

    <!-- 3. COMPANY CARDS CATALOG -->
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <span class="font-bold text-slate-700 tabular-nums">
                {{ $companies->total() }} mitra magang &bull; <span class="font-normal text-slate-500">{{ $activePeriodRadar?->name ?? 'Periode Jan - Mar 2027' }}</span>
            </span>

            <form method="GET" action="{{ route('companies.index') }}" class="flex items-center gap-1.5">
                @foreach(['search', 'type', 'city', 'field', 'status'] as $keepKey)
                    @if(request($keepKey))
                        <input type="hidden" name="{{ $keepKey }}" value="{{ request($keepKey) }}">
                    @endif
                @endforeach
                <span class="text-slate-400">Urutkan:</span>
                <select name="sort" onchange="this.form.submit()" class="bg-white border border-slate-200 rounded-lg px-2.5 py-1 text-xs font-semibold text-slate-700 outline-none cursor-pointer focus:border-indigo-500">
                    <option value="quota_asc" {{ request('sort', 'quota_asc') === 'quota_asc' ? 'selected' : '' }}>Paling relevan</option>
                    <option value="name_asc" {{ request('sort') === 'name_asc' ? 'selected' : '' }}>Nama A-Z</option>
                    <option value="quota_count_desc" {{ request('sort') === 'quota_count_desc' ? 'selected' : '' }}>Kuota terbanyak</option>
                </select>
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($companies as $company)
                @php
                    $status = $company->quota_status;
                    $level = $status['level'] ?? 'green';
                    $percentage = $company->quota > 0 ? min(100, round(($company->accepted_members_count / $company->quota) * 100)) : 100;
                    $pendingCount = (int) ($company->pending_members_count ?? 0);
                    $firstChar = strtoupper(substr(trim(preg_replace('/^(PT|CV|UD)\s+/i', '', $company->name)), 0, 1)) ?: 'M';
                @endphp

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] flex flex-col justify-between hover:border-indigo-300 transition-all group">
                    <div class="space-y-4">
                        <!-- Top Icon & Status Pill -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="w-10 h-10 rounded-xl {{ $company->type === 'pemerintah' ? 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200' : 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20' }} flex items-center justify-center font-bold text-sm shrink-0">
                                @if($company->type === 'pemerintah')
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                @else
                                    {{ $firstChar }}
                                @endif
                            </div>

                            @if($level === 'green')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 whitespace-nowrap shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Tersedia</span>
                                </span>
                            @elseif($level === 'yellow')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 whitespace-nowrap shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    <span>Terbatas</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 whitespace-nowrap shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    <span>Penuh</span>
                                </span>
                            @endif
                        </div>

                        <!-- Company Info -->
                        <div class="min-w-0">
                            <h3 class="font-semibold text-sm text-slate-900 group-hover:text-indigo-600 transition-colors line-clamp-2 min-h-[2.5rem] leading-snug break-words">
                                {{ $company->name }}
                            </h3>
                            <div class="flex items-center gap-1 text-[11px] text-slate-500 mt-1 min-w-0">
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span class="truncate">{{ $company->city }} &bull; {{ ucfirst($company->type) }}</span>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1 line-clamp-1">
                                {{ $company->field }}
                            </p>
                        </div>

                        <!-- Quota Progress Bar -->
                        <div class="space-y-1.5 pt-2">
                            <div class="flex items-center justify-between gap-2 text-xs font-sans tabular-nums tracking-tight">
                                <span class="font-bold text-slate-800">{{ $company->remaining_quota }} kuota tersisa</span>
                                <span class="text-slate-400 text-[11px] shrink-0">{{ $company->accepted_members_count ?? 0 }}/{{ $company->quota }} terisi</span>
                            </div>
                            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-500 {{ $level === 'green' ? 'bg-indigo-600' : ($level === 'yellow' ? 'bg-amber-500' : 'bg-rose-500') }}"
                                     style="width: {{ $percentage }}%;"></div>
                            </div>
                            <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500 font-sans tabular-nums">
                                <span>{{ $pendingCount }} pendaftar menunggu</span>
                                <span>{{ $percentage }}%</span>
                            </div>
                        </div>
                    </div>

                    <!-- Card Footer -->
                    <div class="flex items-center justify-between gap-2 pt-4 mt-4 border-t border-slate-100 text-xs">
                        <span class="text-[11px] text-slate-400 font-medium truncate">
                            {{ $activePeriodRadar?->name ?? 'Jan - Mar 2027' }}
                        </span>
                        <a href="{{ route('companies.show', $company) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-semibold hover:bg-slate-50 hover:border-indigo-300 hover:text-indigo-700 shadow-2xs transition-colors whitespace-nowrap shrink-0">
                            <span>Lihat detail</span>
                            <svg class="w-3.5 h-3.5 text-slate-400 group-hover:text-indigo-600" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                            </svg>
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-2xl border border-slate-200/80 p-10 text-center text-slate-500 text-xs space-y-1">
                    <p class="font-semibold text-slate-700 text-sm">Tidak ada mitra yang ditemukan</p>
                    <p>Sesuaikan kata kunci pencarian atau pilih filter kota/bidang lainnya.</p>
                </div>
            @endforelse
        </div>

        <!-- 4. PAGINATION & FOOTER -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-slate-200/80 text-xs text-slate-400">
            <div class="tabular-nums">
                Menampilkan {{ $companies->firstItem() ?? 0 }}&ndash;{{ $companies->lastItem() ?? 0 }} dari {{ $companies->total() }} mitra terverifikasi
            </div>
            <div>
                {{ $companies->links() }}
            </div>
        </div>
    </div>

</div>
@endsection
