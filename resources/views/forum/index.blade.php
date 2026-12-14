@extends('layouts.app')

@section('title', 'Forum - Matchmaking Magang')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <!-- 1. HEADER SECTION -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                Forum Pencarian Tim Magang
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                Temukan rekan sevisi, wujudkan tim impian.
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Cari anggota untuk melengkapi kelompok atau tawarkan keahlianmu kepada tim yang membuka rekrutmen.
            </p>
        </div>

        @if(auth()->user()?->isMahasiswa())
            <div class="shrink-0">
                <a href="{{ route('forum.create') }}"
                   class="inline-flex items-center gap-2 px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Buat Postingan</span>
                </a>
            </div>
        @endif
    </div>

    <!-- 2. SEARCH & FILTER CONTAINER -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
        <form method="GET" action="{{ route('forum.index') }}" class="space-y-4">
            @if(!empty($filters['type']))
                <input type="hidden" name="type" value="{{ $filters['type'] }}">
            @endif
            @if(!empty($filters['status']))
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            @endif

            <div class="flex flex-col sm:flex-row items-center gap-3">
                <div class="relative flex-1 w-full">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input type="text"
                           name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="Cari topik, keahlian, target mitra, atau nama mahasiswa..."
                           class="w-full h-10 pl-10 pr-4 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                </div>

                <div class="w-full sm:w-56 shrink-0">
                    <select name="field" onchange="this.form.submit()"
                            class="w-full h-10 px-3.5 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-xs font-medium text-slate-700 cursor-pointer focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                        <option value="">Semua bidang keahlian</option>
                        @foreach($recommendedFields as $f)
                            <option value="{{ $f }}" {{ ($filters['field'] ?? '') == $f ? 'selected' : '' }}>
                                {{ $f }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit"
                        class="w-full sm:w-auto h-10 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-colors whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" /></svg>
                    <span>Filter</span>
                </button>
            </div>

            <!-- Filter Status & Kategori Pills -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ request()->fullUrlWithQuery(['type' => null, 'page' => null]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold tabular-nums transition-all {{ empty($filters['type']) ? 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20' : 'bg-slate-50 text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-100' }}">
                        <span>Semua feed {{ $totalPosts ?? 0 }}</span>
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['type' => 'cari_anggota', 'page' => null]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold tabular-nums transition-all {{ ($filters['type'] ?? '') === 'cari_anggota' ? 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20' : 'bg-slate-50 text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-100' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                        <span>Butuh Anggota {{ $totalCariAnggota ?? 0 }}</span>
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['type' => 'cari_kelompok', 'page' => null]) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold tabular-nums transition-all {{ ($filters['type'] ?? '') === 'cari_kelompok' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-slate-50 text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-100' }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        <span>Cari Kelompok {{ $totalCariKelompok ?? 0 }}</span>
                    </a>
                </div>

                <div class="flex items-center gap-2 text-xs tabular-nums">
                    <span class="text-slate-400">Status:</span>
                    <a href="{{ request()->fullUrlWithQuery(['status' => 'open', 'page' => null]) }}"
                       class="font-semibold {{ ($filters['status'] ?? 'open') === 'open' ? 'text-indigo-600' : 'text-slate-500 hover:text-slate-800' }}">
                        Terbuka ({{ $totalOpen ?? 0 }})
                    </a>
                    <span class="text-slate-300">&bull;</span>
                    <a href="{{ request()->fullUrlWithQuery(['status' => 'all', 'page' => null]) }}"
                       class="font-semibold {{ ($filters['status'] ?? '') === 'all' ? 'text-indigo-600' : 'text-slate-500 hover:text-slate-800' }}">
                        Semua
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- 3. FEED POSTINGAN BENTO GRID -->
    @if($posts->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($posts as $post)
                @php
                    $isAuthor = $currentUser && $currentUser->id === $post->user_id;
                    $isCariAnggota = $post->type === 'cari_anggota';
                    $waUrl = auth()->check() ? $post->whatsapp_url : null;
                    $postUser = $post->user;
                    $uName = $postUser?->name ?? 'Mahasiswa';
                    $in = strtoupper(substr($uName, 0, 1));
                    $parts = explode(' ', $uName);
                    if (count($parts) > 1) {
                        $in .= strtoupper(substr($parts[1], 0, 1));
                    }
                @endphp

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] flex flex-col justify-between hover:border-indigo-300 transition-all group">
                    <div class="space-y-3.5">
                        <!-- Header Profil Pembuat & Badge -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                @if($postUser?->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($postUser->avatar))
                                    <a href="{{ asset('storage/' . $postUser->avatar) }}" target="_blank" rel="noopener noreferrer"
                                       data-lightbox-src="{{ asset('storage/' . $postUser->avatar) }}"
                                       data-lightbox-title="Foto Profil — {{ $uName }}"
                                       title="Klik untuk memperbesar foto profil"
                                       class="shrink-0 block rounded-full focus:outline-none focus:ring-2 focus:ring-indigo-500/40">
                                        <img src="{{ asset('storage/' . $postUser->avatar) }}" alt="{{ $uName }}"
                                             class="w-9 h-9 rounded-full object-cover ring-1 ring-slate-200 hover:ring-indigo-400 transition-all">
                                    </a>
                                @else
                                    <div class="w-9 h-9 rounded-full {{ $isCariAnggota ? 'bg-indigo-50 text-indigo-700 ring-indigo-600/20' : 'bg-slate-100 text-slate-700 ring-slate-200' }} ring-1 ring-inset font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ $in }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <h4 class="font-bold text-xs text-slate-900 group-hover:text-indigo-600 transition-colors truncate">
                                        {{ $uName }}
                                    </h4>
                                    <p class="text-[11px] text-slate-500 mt-0.5 truncate">
                                        {{ $postUser?->prodi ?? 'Informatika' }}
                                        @if($postUser?->angkatan)
                                            &bull; <span class="tabular-nums">{{ $postUser->angkatan }}</span>
                                        @endif
                                    </p>
                                </div>
                            </div>

                            @if($isCariAnggota)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 shrink-0 tabular-nums">
                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
                                    <span>Butuh Anggota ({{ $post->remaining_group_slots }})</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Cari Kelompok</span>
                                </span>
                            @endif
                        </div>

                        @if($isCariAnggota && $post->group)
                            <div class="px-2.5 py-1.5 rounded-lg bg-slate-50/70 border border-slate-200/70 text-[11px] text-slate-600 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span class="font-semibold text-slate-800 truncate">{{ $post->group->name }}</span>
                            </div>
                        @endif

                        <!-- Title & Timestamp -->
                        <div class="min-w-0">
                            <h3 class="font-semibold text-base text-slate-900 leading-snug tracking-normal break-words">
                                {{ $post->title }}
                            </h3>
                            <span class="text-[11px] font-sans text-slate-500 mt-1 block tabular-nums">
                                {{ $post->created_at ? $post->created_at->diffForHumans() : 'Baru saja' }}
                            </span>
                        </div>

                        <!-- Tags -->
                        <div class="flex flex-wrap gap-1.5">
                            @if($post->field)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-[11px] font-semibold bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200">
                                    {{ $post->field }}
                                </span>
                            @endif
                            @if($post->target_company)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-[11px] font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                                    {{ $post->target_company }}
                                </span>
                            @endif
                        </div>

                        <!-- Body Content -->
                        <p class="text-xs text-slate-600 leading-relaxed line-clamp-3">
                            {{ $post->body }}
                        </p>
                    </div>

                    <!-- Footer & WhatsApp CTA -->
                    <div class="pt-4 mt-4 border-t border-slate-100 space-y-2">
                        @if(!$post->is_fulfilled && $waUrl)
                            <a href="{{ $waUrl }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="w-full inline-flex items-center justify-center gap-2 py-2.5 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs focus:outline-none focus:ring-4 focus:ring-emerald-500/20 transition-all">
                                <svg class="w-4 h-4 fill-current shrink-0" viewBox="0 0 24 24">
                                    <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                                </svg>
                                <span>Hubungi via WhatsApp</span>
                            </a>
                        @elseif($post->is_fulfilled)
                            <div class="py-2 px-3 rounded-xl bg-slate-100 text-center text-xs font-semibold text-slate-500">
                                Sudah terpenuhi
                            </div>
                        @elseif(!auth()->check())
                            <a href="{{ route('login') }}" class="w-full inline-flex items-center justify-center py-2.5 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">
                                Masuk untuk menghubungi
                            </a>
                        @else
                            <div class="py-2 px-3 rounded-xl bg-slate-100 text-center text-xs font-medium text-slate-500">
                                Nomor WA belum diisi
                            </div>
                        @endif

                        @if($isAuthor || ($currentUser && $currentUser->isKoordinator()))
                            <div class="flex items-center justify-between pt-1.5 text-[11px]">
                                <form action="{{ route('forum.toggle', $post) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="font-semibold text-slate-500 hover:text-slate-900">
                                        {{ $post->is_fulfilled ? 'Buka kembali' : 'Tandai selesai' }}
                                    </button>
                                </form>
                                <form action="{{ route('forum.destroy', $post) }}" method="POST" data-confirm="Hapus postingan ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-semibold text-rose-600 hover:text-rose-700">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-slate-200/80 text-xs text-slate-400">
            <div class="tabular-nums">
                Menampilkan {{ $posts->firstItem() ?? 0 }}&ndash;{{ $posts->lastItem() ?? 0 }} dari {{ $posts->total() }} postingan
            </div>
            <div>
                {{ $posts->links() }}
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center max-w-md mx-auto space-y-3 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
            </div>
            <h3 class="font-semibold text-slate-900 text-base tracking-normal">Belum ada postingan</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Tidak ada postingan yang sesuai dengan filter saat ini. Jadilah yang pertama membuat postingan di forum.
            </p>
            @if(auth()->user()?->isMahasiswa())
                <div class="pt-1">
                    <a href="{{ route('forum.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition-all">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Buat Postingan</span>
                    </a>
                </div>
            @endif
        </div>
    @endif

    <!-- 4. FOOTER -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-2 text-xs text-slate-400">
        <div>Forum Matchmaking &bull; SI-MAGANG</div>
        <div class="tabular-nums">{{ now()->translatedFormat('d M Y • H.i') }} WIB</div>
    </div>

</div>
@endsection
