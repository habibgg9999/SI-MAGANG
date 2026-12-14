@extends('layouts.app')

@section('title', 'Kelompok - Kolaborasi Mahasiswa')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <!-- 1. HEADER SECTION -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-indigo-600">
                Kolaborasi Mahasiswa
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                Langkah besar dimulai bersama.
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Kelola kelompokmu dan temukan tim magang yang seprodi serta seangkatan.
            </p>
        </div>

        @if(auth()->check() && auth()->user()->isMahasiswa())
            <div class="shrink-0">
                <a href="{{ route('groups.create') }}"
                   class="inline-flex items-center gap-2 px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Buat Kelompok</span>
                </a>
            </div>
        @endif
    </div>

    <!-- 2. KELOMPOK SAYA BANNER CARD -->
    @if($myGroup)
        @php
            $myAppStatus = $myGroup->latestApplication?->status;
            $myBadgeClass = match($myAppStatus) {
                'diterima', 'selesai' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                'ditolak'             => 'bg-rose-50 text-rose-700 ring-rose-600/20',
                'dibatalkan'          => 'bg-slate-100 text-slate-600 ring-slate-300',
                'menunggu'            => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                default               => 'bg-slate-100 text-slate-700 ring-slate-200',
            };
            $myDotClass = match($myAppStatus) {
                'diterima', 'selesai' => 'bg-emerald-500',
                'ditolak'             => 'bg-rose-500',
                'menunggu'            => 'bg-amber-500',
                default               => 'bg-slate-400',
            };
            $myStatusText = match($myAppStatus) {
                'diterima'   => 'Diterima',
                'selesai'    => 'Selesai',
                'ditolak'    => 'Ditolak',
                'dibatalkan' => 'Dibatalkan',
                'menunggu'   => 'Menunggu verifikasi',
                default      => 'Belum Mengajukan',
            };
        @endphp

        <div class="bg-white rounded-2xl border border-indigo-200/80 ring-1 ring-indigo-500/10 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                <div class="flex items-start gap-4 min-w-0">
                    <div class="w-12 h-12 rounded-2xl bg-indigo-600 text-white font-bold text-base flex items-center justify-center shrink-0 shadow-xs">
                        {{ strtoupper(substr($myGroup->name, 0, 1) . substr(strstr($myGroup->name, ' ') ?: ' ', 1, 1)) }}
                    </div>
                    <div class="min-w-0 space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">Kelompok Saya</span>
                            @if($myGroup->leader?->prodi)
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200">
                                    {{ $myGroup->leader->prodi }}
                                </span>
                            @endif
                            @if($myGroup->leader?->angkatan)
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 tabular-nums">
                                    Angkatan {{ $myGroup->leader->angkatan }}
                                </span>
                            @endif
                        </div>
                        <h2 class="font-bold text-lg sm:text-xl text-slate-900 tracking-tight break-words">{{ $myGroup->name }}</h2>
                        <p class="text-xs text-slate-600 leading-relaxed break-words">
                            {{ $myGroup->description ?? '-' }} &bull; Ketua: <strong class="font-semibold text-slate-700">{{ $myGroup->leader?->name ?? '-' }}</strong>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-4 shrink-0">
                    <!-- Member Avatar Stack -->
                    <div class="flex items-center gap-2.5 bg-slate-50/70 border border-slate-200/80 px-3 py-1.5 rounded-xl">
                        <div class="flex -space-x-2 overflow-hidden">
                            @foreach($myGroup->activeMembers->take(4) as $m)
                                @php
                                    $u = $m->user;
                                    $in = strtoupper(substr($u?->name ?? 'M', 0, 1));
                                    $parts = explode(' ', trim($u?->name ?? ''));
                                    if (count($parts) > 1) {
                                        $in .= strtoupper(substr($parts[1], 0, 1));
                                    }
                                @endphp
                                @if($u?->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($u->avatar))
                                    <img src="{{ asset('storage/' . $u->avatar) }}" alt="{{ $u->name }}"
                                         class="w-7 h-7 rounded-full object-cover ring-2 ring-white">
                                @else
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-indigo-50 ring-2 ring-white text-[11px] font-bold text-indigo-700">
                                        {{ $in }}
                                    </span>
                                @endif
                            @endforeach
                        </div>
                        <span class="text-xs font-semibold text-slate-700 tabular-nums">
                            {{ $myGroup->activeMembers->count() }}/{{ $myGroup->max_members }} anggota
                        </span>
                    </div>

                    <!-- Status Pill -->
                    <div class="text-left sm:text-right">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold ring-1 ring-inset whitespace-nowrap shrink-0 {{ $myBadgeClass }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $myDotClass }}"></span>
                            <span>{{ $myStatusText }}</span>
                        </span>
                        @if($myGroup->latestApplication?->applied_at)
                            <span class="text-[11px] text-slate-400 block mt-1 tabular-nums">
                                Diajukan {{ $myGroup->latestApplication->applied_at->translatedFormat('d M Y') }}
                            </span>
                        @endif
                    </div>

                    <a href="{{ route('groups.show', $myGroup) }}"
                       class="inline-flex items-center gap-1.5 px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition-all whitespace-nowrap shrink-0">
                        <span>Lihat detail</span>
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                        </svg>
                    </a>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100 text-xs text-slate-500">
                <span class="font-semibold text-slate-800">
                    {{ $myGroup->latestApplication?->company?->name ?? 'Belum mengajukan instansi mitra' }}
                </span>
                <span class="text-slate-400">
                    {{ $myGroup->latestApplication?->company?->field ?? '-' }}
                </span>
            </div>
        </div>
    @endif

    <!-- 3. DIREKTORI KELOMPOK TABLE -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-5">

        <div class="flex flex-wrap items-center justify-between gap-2 pb-1">
            <div class="min-w-0">
                <h3 class="font-semibold text-slate-900 text-base tracking-normal">Direktori kelompok</h3>
                <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">Telusuri seluruh kelompok aktif atau tim yang masih membuka pendaftaran anggota.</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200 tabular-nums">
                {{ \App\Models\Group::active()->count() }} kelompok terdaftar
            </span>
        </div>

        <!-- Aligned Search & Filter Toolbar -->
        <form method="GET" action="{{ route('groups.index') }}" class="space-y-4">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <div class="relative flex-1 min-w-[200px]">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama kelompok, ketua, atau mitra..."
                           class="w-full h-10 pl-10 pr-4 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                </div>

                <div class="w-full sm:w-52 shrink-0">
                    <select name="prodi" onchange="this.form.submit()"
                            class="w-full h-10 px-3.5 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-700 cursor-pointer focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                        <option value="">Semua Program Studi</option>
                        @foreach($availableProdis ?? [] as $prodiOpt)
                            <option value="{{ $prodiOpt }}" {{ request('prodi') === $prodiOpt ? 'selected' : '' }}>{{ $prodiOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-44 shrink-0">
                    <select name="status" onchange="this.form.submit()"
                            class="w-full h-10 px-3.5 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-700 cursor-pointer focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                        <option value="">Semua status</option>
                        <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Mencari Anggota</option>
                    </select>
                </div>

                <button type="submit"
                        class="h-10 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-colors whitespace-nowrap shrink-0 inline-flex items-center justify-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                    </svg>
                    <span>Cari</span>
                </button>
            </div>

            <!-- Aligned Filter Pill Tabs -->
            @php
                $totalGroupsCount = \App\Models\Group::active()->count();
                $myGroupsCount = auth()->check() ? \App\Models\Group::active()->whereHas('activeMembers', fn($q) => $q->where('user_id', auth()->id()))->count() : 0;
                $openGroupsCount = $openGroupsCount ?? \App\Models\Group::open()->count();
            @endphp
            <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold tabular-nums transition-all {{ !request('status') ? 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20' : 'bg-slate-50 text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-100' }}">
                    <span>Semua kelompok {{ $totalGroupsCount }}</span>
                </a>
                @if(isset($myGroup) && $myGroup)
                    <a href="{{ route('groups.show', $myGroup) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold tabular-nums bg-slate-50 text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-100 transition-all">
                        <span>Kelompok saya {{ $myGroupsCount }}</span>
                    </a>
                @elseif(auth()->user()?->isMahasiswa())
                    <a href="{{ route('groups.create') }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold tabular-nums bg-slate-50 text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-100 transition-all">
                        <span>Kelompok saya 0 &bull; Buat</span>
                    </a>
                @endif
                <a href="{{ request()->fullUrlWithQuery(['status' => 'open', 'page' => null]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold tabular-nums transition-all {{ request('status') === 'open' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-slate-50 text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-100' }}">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>Mencari anggota {{ $openGroupsCount }}</span>
                </a>
                <a href="{{ request()->fullUrlWithQuery(['status' => 'full', 'page' => null]) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold tabular-nums transition-all {{ request('status') === 'full' ? 'bg-slate-200 text-slate-800 ring-1 ring-inset ring-slate-400/30' : 'bg-slate-50 text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-100' }}">
                    <span>Penuh / Tertutup</span>
                </a>
            </div>
        </form>

        <!-- Table -->
        <div class="overflow-x-auto rounded-xl border border-slate-200/80">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 border-b border-slate-200/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="py-3.5 px-5 whitespace-nowrap">Kelompok / Ketua</th>
                        <th class="py-3.5 px-5 whitespace-nowrap">Mitra / Bidang</th>
                        <th class="py-3.5 px-5 text-center whitespace-nowrap">Anggota</th>
                        <th class="py-3.5 px-5 whitespace-nowrap">Status</th>
                        <th class="py-3.5 px-5 text-right whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($groups as $g)
                        @php
                            $tc = strtoupper(substr($g->name, 0, 1) . substr(strstr($g->name, ' ') ?: ' ', 1, 1));
                            $gAppStatus = $g->latestApplication?->status;
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-5 min-w-0">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ $tc }}
                                    </div>
                                    <div class="min-w-0">
                                        <h4 class="font-bold text-slate-900 text-xs sm:text-sm line-clamp-1">{{ $g->name }}</h4>
                                        <p class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">Ketua: {{ $g->leader?->name ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-5 min-w-0 max-w-xs">
                                <p class="font-semibold text-slate-800 line-clamp-1">{{ $g->latestApplication?->company?->name ?? 'Belum ada instansi' }}</p>
                                <p class="text-[11px] text-slate-400 mt-0.5 line-clamp-1">{{ $g->latestApplication?->company?->field ?? '-' }}</p>
                            </td>
                            <td class="py-3.5 px-5 text-center font-semibold text-slate-700 whitespace-nowrap font-sans tabular-nums">
                                {{ $g->activeMembers->count() }}/{{ $g->max_members }} orang
                            </td>
                            <td class="py-3.5 px-5 whitespace-nowrap">
                                @if($gAppStatus === 'selesai')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                        <span>Selesai</span>
                                    </span>
                                @elseif($gAppStatus === 'diterima')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Diterima</span>
                                    </span>
                                @elseif($gAppStatus === 'ditolak')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        <span>Ditolak</span>
                                    </span>
                                @elseif($gAppStatus === 'dibatalkan')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-300">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        <span>Dibatalkan</span>
                                    </span>
                                @elseif($gAppStatus === 'menunggu')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Menunggu verifikasi</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        <span>Belum Mengajukan</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-right whitespace-nowrap">
                                <a href="{{ route('groups.show', $g) }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-50 hover:border-indigo-300 hover:text-indigo-700 shadow-2xs transition-colors whitespace-nowrap">
                                    <span>Lihat detail</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-slate-400">Tidak ada kelompok yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-2 text-xs text-slate-400">
            <div class="tabular-nums">
                Menampilkan {{ $groups->firstItem() ?? 0 }}&ndash;{{ $groups->lastItem() ?? 0 }} dari {{ $groups->total() }} kelompok
            </div>
            <div>
                {{ $groups->links() }}
            </div>
        </div>

    </div>

    <!-- 4. FOOTER -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-2 text-xs text-slate-400">
        <div>Direktori Kelompok Magang &bull; SI-MAGANG</div>
        <div class="tabular-nums">{{ now()->translatedFormat('d M Y • H.i') }} WIB</div>
    </div>

</div>
@endsection
