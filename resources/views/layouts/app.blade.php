<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Mahasiswa') - SI-MAGANG</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <!-- Google Fonts: Plus Jakarta Sans & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (Vite & CDN Fallback for complete styling consistency) -->
    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                            mono: ['"JetBrains Mono"', 'ui-monospace', 'SFMono-Regular', 'Menlo', 'Monaco', 'Consolas', 'monospace'],
                        }
                    }
                }
            }
        </script>
    @endif

    <style>
        html, body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
            font-feature-settings: "cv02", "cv03", "cv04", "cv11";
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        .font-mono, code, kbd, samp, pre {
            font-variant-numeric: tabular-nums;
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 9999px;
        }
    </style>
</head>
<body class="min-h-screen text-slate-800 antialiased flex bg-slate-50 selection:bg-indigo-100 selection:text-indigo-900">

    @php
        $currentUser = Auth::user();
        $userInitials = 'G';
        if ($currentUser && $currentUser->name) {
            $parts = preg_split('/\s+/', trim($currentUser->name));
            $userInitials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
        }
        $activePeriodBanner = \App\Models\InternshipPeriod::currentActive();
        $openForumBadgeCount = \App\Models\ForumPost::where('is_fulfilled', false)->count();
        $dplPendingConsultBadge = 0;
        $studentRevisionConsultBadge = 0;
        if ($currentUser && \Illuminate\Support\Facades\Schema::hasTable('dpl_consultations')) {
            if ($currentUser->isDpl()) {
                $dplPendingConsultBadge = \App\Models\DplConsultation::whereHas('application', fn ($q) => $q->where('dpl_id', $currentUser->id)->whereIn('status', ['diterima', 'selesai']))
                    ->where('status', \App\Models\DplConsultation::STATUS_PENDING)
                    ->count();
            } elseif ($currentUser->isMahasiswa()) {
                $studentRevisionConsultBadge = \App\Models\DplConsultation::where('student_id', $currentUser->id)
                    ->where('status', \App\Models\DplConsultation::STATUS_REVISION)
                    ->count();
            }
        }
    @endphp

    <!-- Mobile Navigation Overlay -->
    <div id="mobile-sidebar-backdrop"
         onclick="toggleMobileSidebar(false)"
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-40 hidden md:hidden transition-opacity"></div>

    <!-- 1. LEFT SIDEBAR (EXECUTIVE DARK SLATE SHELL) -->
    <aside id="app-sidebar"
           class="fixed inset-y-0 left-0 md:sticky md:top-0 w-64 bg-slate-950 text-slate-300 flex flex-col justify-between p-4 shrink-0 border-r border-slate-800/80 h-screen overflow-y-auto custom-scrollbar z-50 -translate-x-full md:translate-x-0 transition-transform duration-200 ease-out">

        <div class="space-y-6">
            <!-- Brand Identity -->
            <div class="flex items-center justify-between px-2 pt-1">
                <a href="{{ $currentUser ? route('dashboard') : route('home') }}" class="flex items-center gap-3 group">
                    <div class="w-10 h-9 flex items-center justify-center shrink-0 transition-transform duration-150 group-hover:scale-105">
                        <x-brand-logo variant="dark" class="w-9 h-7" />
                    </div>
                    <div>
                        <span class="block font-bold text-sm text-white tracking-tight leading-none">SI-MAGANG</span>
                        <span class="block text-[10px] font-medium text-slate-400 tracking-wide mt-1">Academic Internship OS</span>
                    </div>
                </a>
                <button type="button" onclick="toggleMobileSidebar(false)" aria-label="Tutup Menu"
                        class="md:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Workspace Selector -->
            <div>
                <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 px-2.5 mb-1.5">Ruang Kerja</span>
                <div class="bg-slate-900/90 border border-slate-800/90 rounded-xl px-3 py-2 flex items-center justify-between text-xs font-semibold text-slate-200">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2 h-2 rounded-full bg-indigo-500 ring-2 ring-indigo-500/25 shrink-0"></span>
                        <span class="truncate">{{ $currentUser ? $currentUser->role_label : 'Mahasiswa' }}</span>
                    </div>
                    <span class="text-[10px] font-sans font-semibold text-slate-400 uppercase shrink-0">PNL</span>
                </div>
            </div>

            <!-- Main Navigation Links -->
            <div class="space-y-4">
                @if(!$currentUser || !$currentUser->isMentorMitra())
                    <div>
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 px-2.5 mb-1.5">Menu Utama</span>
                        <nav class="space-y-0.5">
                            @if(!$currentUser || $currentUser->isMahasiswa())
                                @php $isDash = request()->routeIs('dashboard'); @endphp
                                <a href="{{ route('dashboard') }}"
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ $isDash ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                                    <svg class="w-4 h-4 shrink-0 {{ $isDash ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                                    </svg>
                                    <span class="truncate min-w-0">Ringkasan</span>
                                </a>
                            @endif

                            @php $isRadar = request()->routeIs('home', 'companies.*') && !request()->routeIs('admin.*'); @endphp
                            <a href="{{ route('companies.index') }}"
                               class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ $isRadar ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                                <svg class="w-4 h-4 shrink-0 {{ $isRadar ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                                <span class="truncate min-w-0">Radar Kuota</span>
                            </a>

                            @php $isGroups = request()->routeIs('groups.*'); @endphp
                            <a href="{{ route('groups.index') }}"
                               class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ $isGroups ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                                <svg class="w-4 h-4 shrink-0 {{ $isGroups ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                <span class="truncate min-w-0">Kelompok</span>
                            </a>

                            @php $isForum = request()->routeIs('forum.*'); @endphp
                                <a href="{{ route('forum.index') }}"
                                   class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-150 {{ $isForum ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <svg class="w-4 h-4 shrink-0 {{ $isForum ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                        </svg>
                                        <span class="truncate min-w-0">Forum Tim</span>
                                    </div>
                                    @if($openForumBadgeCount > 0)
                                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold tabular-nums shrink-0 {{ $isForum ? 'bg-white/20 text-white' : 'bg-slate-800 text-slate-300' }}">
                                            {{ $openForumBadgeCount }}
                                        </span>
                                    @endif
                                </a>
                        </nav>
                    </div>
                @endif

                @auth
                    @if(auth()->user()->isMahasiswa())
                        <div class="pt-3 border-t border-slate-800/80">
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 px-2.5 mb-1.5">Pelaksanaan</span>
                            <nav class="space-y-0.5">
                                @php $isDocs = request()->routeIs('documents.*'); @endphp
                                <a href="{{ route('documents.upload') }}"
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ $isDocs ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/></svg>
                                    <span class="truncate min-w-0">Berkas Magang</span>
                                </a>

                                @php $isLog = request()->routeIs('logbook.*'); @endphp
                                <a href="{{ route('logbook.index') }}"
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ $isLog ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    <span class="truncate min-w-0">E-Logbook</span>
                                </a>

                                @php $isConsult = request()->routeIs('consultations.*'); @endphp
                                <a href="{{ route('consultations.index') }}"
                                   class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ $isConsult ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                        <span class="truncate min-w-0">Bimbingan DPL</span>
                                    </div>
                                    @if($studentRevisionConsultBadge > 0)
                                        <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold tabular-nums shrink-0 {{ $isConsult ? 'bg-white/20 text-white' : 'bg-amber-500/20 text-amber-300' }}">
                                            {{ $studentRevisionConsultBadge }}
                                        </span>
                                    @endif
                                </a>

                                @php $isRep = request()->routeIs('reports.*'); @endphp
                                <a href="{{ route('reports.index') }}"
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ $isRep ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/></svg>
                                    <span class="truncate min-w-0">Laporan &amp; Sidang</span>
                                </a>

                                @php $isReq = request()->routeIs('company-requests.*'); @endphp
                                <a href="{{ route('company-requests.index') }}"
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ $isReq ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                    <span class="truncate min-w-0">Usulan Instansi</span>
                                </a>

                                @php $isEval = request()->routeIs('student.evaluations.*'); @endphp
                                <a href="{{ route('student.evaluations.index') }}"
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ $isEval ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                    <span class="truncate min-w-0">Nilai &amp; Transkrip</span>
                                </a>

                                @php $isEmg = request()->routeIs('emergency.*'); @endphp
                                <a href="{{ route('emergency.create') }}"
                                   class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ $isEmg ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-400 hover:text-rose-300 hover:bg-rose-950/50' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span class="truncate min-w-0">Pengaduan Darurat</span>
                                </a>
                            </nav>
                        </div>
                    @endif
                @endauth

                <!-- Staff & Pembimbing Navigation -->
                @if($currentUser && $currentUser->isKoordinator())
                    <div class="pt-3 border-t border-slate-800/80 space-y-0.5">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 px-2.5 mb-1.5">Koordinator Magang</span>
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('admin.dashboard*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                            <span class="truncate min-w-0">Panel Koordinator</span>
                        </a>
                        <a href="{{ route('admin.companies.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('admin.companies.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <span class="truncate min-w-0">Mitra Industri</span>
                        </a>
                        <a href="{{ route('admin.requests.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('admin.requests.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            <span class="truncate min-w-0">Usulan Mitra</span>
                        </a>
                        <a href="{{ route('admin.plotting-dpl.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('admin.plotting-dpl.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span class="truncate min-w-0">Plotting DPL</span>
                        </a>
                        <a href="{{ route('admin.evaluations.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('admin.evaluations.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            <span class="truncate min-w-0">Rekap Nilai</span>
                        </a>
                        <a href="{{ route('admin.defenses.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('admin.defenses.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span class="truncate min-w-0">Jadwal Sidang</span>
                        </a>
                        <a href="{{ route('admin.emergencies.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('admin.emergencies.*') ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-400 hover:text-rose-300 hover:bg-rose-950/50' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span class="truncate min-w-0">Pengaduan Darurat</span>
                        </a>
                        <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('admin.users.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            <span class="truncate min-w-0">Manajemen Pengguna</span>
                        </a>
                        <a href="{{ route('admin.periods.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('admin.periods.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span class="truncate min-w-0">Periode Magang</span>
                        </a>
                        <a href="{{ route('admin.audit-logs.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('admin.audit-logs.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/></svg>
                            <span class="truncate min-w-0">Audit Log</span>
                        </a>
                    </div>
                @endif

                @if($currentUser && $currentUser->isKaprodi())
                    <div class="pt-3 border-t border-slate-800/80 space-y-0.5">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 px-2.5 mb-1.5">Ketua Program Studi (Kaprodi)</span>
                        <a href="{{ route('kaprodi.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('kaprodi.dashboard') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                            <span class="truncate min-w-0">Dashboard Kaprodi</span>
                        </a>
                        <a href="{{ route('kaprodi.academic_report') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('kaprodi.academic*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"/></svg>
                            <span class="truncate min-w-0">Laporan Akademik</span>
                        </a>
                        <a href="{{ route('kaprodi.dpl_monitoring') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('kaprodi.dpl*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span class="truncate min-w-0">Monitoring DPL</span>
                        </a>
                        <a href="{{ route('kaprodi.company_analysis') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('kaprodi.company*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <span class="truncate min-w-0">Analisis Mitra</span>
                        </a>
                    </div>
                @endif

                @if($currentUser && ($currentUser->isTu() || $currentUser->isKoordinator()))
                    <div class="pt-3 border-t border-slate-800/80 space-y-0.5">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 px-2.5 mb-1.5">Admin Tata Usaha (TU)</span>
                        <a href="{{ route('tu.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('tu.dashboard') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                            <span class="truncate min-w-0">Dashboard TU</span>
                        </a>
                        <a href="{{ route('tu.students') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('tu.students*', 'tu.student.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            <span class="truncate min-w-0">Data Mahasiswa</span>
                        </a>
                        <a href="{{ route('tu.documents') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('tu.documents*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/></svg>
                            <span class="truncate min-w-0">Arsip Dokumen</span>
                        </a>
                        <a href="{{ route('tu.applications') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('tu.applications*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2"/></svg>
                            <span class="truncate min-w-0">Pengajuan Magang</span>
                        </a>
                    </div>
                @endif

                @if($currentUser && ($currentUser->isCdc() || $currentUser->isKoordinator()))
                    <div class="pt-3 border-t border-slate-800/80 space-y-0.5">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 px-2.5 mb-1.5">Career Development Center</span>
                        <a href="{{ route('cdc.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('cdc.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/></svg>
                            <span class="truncate min-w-0">Portal CDC</span>
                        </a>
                    </div>
                @endif

                @if($currentUser && $currentUser->isDpl())
                    <div class="pt-3 border-t border-slate-800/80 space-y-0.5">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 px-2.5 mb-1.5">Pembimbing (DPL)</span>
                        @php
                            $isDplConsultNav = request()->routeIs('dpl.consultations.*', 'dpl.student.consultations');
                            $isDplPortalNav  = request()->routeIs('dpl.*') && !$isDplConsultNav;
                        @endphp
                        <a href="{{ route('dpl.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ $isDplPortalNav ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span class="truncate min-w-0">Portal DPL</span>
                        </a>
                        <a href="{{ route('dpl.consultations.index') }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ $isDplConsultNav ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                <span class="truncate min-w-0">Bimbingan Mahasiswa</span>
                            </div>
                            @if($dplPendingConsultBadge > 0)
                                <span class="px-1.5 py-0.5 rounded-md text-[10px] font-bold tabular-nums shrink-0 {{ $isDplConsultNav ? 'bg-white/20 text-white' : 'bg-amber-500/20 text-amber-300' }}">
                                    {{ $dplPendingConsultBadge }}
                                </span>
                            @endif
                        </a>
                    </div>
                @endif

                @if($currentUser && $currentUser->isMentorMitra())
                    <div class="pt-3 border-t border-slate-800/80 space-y-0.5">
                        <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 px-2.5 mb-1.5">Mentor Industri</span>
                        <a href="{{ route('mentor.dashboard') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('mentor.dashboard') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span class="truncate min-w-0">Portal Mentor</span>
                        </a>
                        <a href="{{ route('mentor.logbooks') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('mentor.logbooks') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                            <span class="truncate min-w-0">Validasi Logbook</span>
                        </a>
                        <a href="{{ route('mentor.evaluations') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('mentor.evaluations') || request()->routeIs('mentor.evaluate*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            <span class="truncate min-w-0">Penilaian Kinerja</span>
                        </a>
                        <a href="{{ route('notifications.index') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-semibold min-w-0 transition-all duration-150 {{ request()->routeIs('notifications.*') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-400 hover:text-slate-100 hover:bg-white/[0.06]' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            <span class="truncate min-w-0">Notifikasi</span>
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <!-- Bottom Widgets -->
        <div class="space-y-4 pt-4">
            <div class="bg-slate-900/90 border border-slate-800/80 rounded-2xl p-4 text-xs">
                <div class="w-7 h-7 rounded-lg bg-slate-800 flex items-center justify-center text-indigo-400 mb-2.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h4 class="font-bold text-white text-xs">Butuh panduan?</h4>
                <p class="text-[11px] text-slate-400 mt-1 leading-relaxed">Temukan alur, SOP, dan syarat resmi program magang.</p>
                <a href="{{ route('help.index') }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-indigo-300 hover:text-white mt-2.5 group transition-colors">
                    <span>Buka pusat bantuan</span>
                    <svg class="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 17L17 7M7 7h10v10"/>
                    </svg>
                </a>
            </div>

            @guest
                <div class="border-t border-slate-800/80 pt-3">
                    <div class="space-y-2">
                        <p class="text-[10px] uppercase font-semibold text-slate-500 tracking-wider">Akses Pengguna</p>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('login') }}" class="w-full text-center px-3 py-2 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition-colors shadow-xs">
                                Masuk
                            </a>
                            <a href="{{ route('register') }}" class="w-full text-center px-3 py-2 rounded-xl text-xs font-semibold text-slate-200 bg-slate-900 hover:bg-slate-800 border border-slate-700 transition-colors">
                                Daftar
                            </a>
                        </div>
                    </div>
                </div>
            @endguest
        </div>
    </aside>

    <!-- 2. MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col min-w-0 overflow-x-clip bg-slate-50">

        <!-- TOP BAR -->
        <header class="h-16 bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3 sticky top-0 z-30">
            <!-- Left: Mobile Toggle & Crisp Breadcrumb -->
            <div class="flex items-center gap-2 text-xs font-medium min-w-0 flex-1">
                <button type="button" onclick="toggleMobileSidebar(true)" aria-label="Buka Menu"
                        class="md:hidden p-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <span class="hidden xl:inline text-slate-400 shrink-0">Ruang kerja</span>
                <svg class="hidden xl:inline w-3.5 h-3.5 text-slate-300 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
                <span class="font-semibold text-slate-900 truncate min-w-0">
                    @if(request()->routeIs('dashboard'))
                        Ringkasan
                    @elseif(request()->routeIs('home', 'companies.*'))
                        Radar Kuota
                    @elseif(request()->routeIs('company-requests.*'))
                        Usulan Instansi
                    @elseif(request()->routeIs('groups.*'))
                        Kelompok
                    @elseif(request()->routeIs('documents.*'))
                        Berkas Magang
                    @elseif(request()->routeIs('forum.*'))
                        Forum Tim
                    @elseif(request()->routeIs('reports.*'))
                        Laporan &amp; Sidang
                    @elseif(request()->routeIs('student.evaluations.*'))
                        Nilai &amp; Transkrip
                    @elseif(request()->routeIs('notifications.*'))
                        Notifikasi
                    @elseif(request()->routeIs('help.*'))
                        Pusat Bantuan
                    @elseif(request()->routeIs('admin.*'))
                        Panel Koordinator
                    @elseif(request()->routeIs('kaprodi.*'))
                        Portal Kaprodi
                    @elseif(request()->routeIs('tu.*'))
                        Tata Usaha (TU)
                    @elseif(request()->routeIs('cdc.*'))
                        Portal CDC
                    @elseif(request()->routeIs('dpl.*'))
                        Portal DPL
                    @elseif(request()->routeIs('mentor.*'))
                        Portal Mentor
                    @elseif(request()->routeIs('logbook.*'))
                        E-Logbook
                    @elseif(request()->routeIs('consultations.*'))
                        Bimbingan DPL
                    @elseif(request()->routeIs('applications.loa.*'))
                        Unggah LoA &amp; Mentor
                    @elseif(request()->routeIs('emergency.*'))
                        Pengaduan Darurat
                    @elseif(request()->routeIs('profile.*'))
                        Profil Saya
                    @else
                        SI-MAGANG
                    @endif
                </span>
            </div>

            <!-- Right: Period Pill, Notifications & Profile -->
            <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                <span class="hidden xl:inline-flex items-center gap-2 px-3 py-1 bg-slate-50 text-slate-600 text-xs rounded-full border border-slate-200/80 font-medium whitespace-nowrap tabular-nums">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>{{ $activePeriodBanner?->name ?? 'Semester Ganjil 2026/2027' }}</span>
                </span>

                @auth
                    @php
                        $unreadNotifCount = \App\Models\AppNotification::where('user_id', auth()->id())->whereNull('read_at')->count();
                    @endphp
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('notifications.index') }}" title="Notifikasi"
                           class="relative p-2 rounded-xl border border-transparent text-slate-500 hover:text-indigo-600 hover:bg-slate-100/80 transition-colors shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            @if($unreadNotifCount > 0)
                                <span class="absolute top-1 right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold tabular-nums flex items-center justify-center ring-2 ring-white">{{ $unreadNotifCount }}</span>
                            @endif
                        </a>

                        <div class="h-5 w-px bg-slate-200 hidden sm:block"></div>

                        <a href="{{ route('profile.show') }}" title="Profil Saya"
                           class="flex items-center gap-2.5 px-2 py-1 rounded-xl hover:bg-slate-100/80 transition-colors shrink-0">
                            @if($currentUser?->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($currentUser->avatar))
                                <img src="{{ asset('storage/' . $currentUser->avatar) }}" alt="{{ $currentUser->name }}"
                                     class="w-8 h-8 rounded-full object-cover ring-1 ring-slate-200 shrink-0">
                            @else
                                <div class="w-8 h-8 rounded-full bg-indigo-50 text-indigo-700 font-bold text-xs flex items-center justify-center ring-1 ring-inset ring-indigo-600/20 shrink-0">
                                    {{ $userInitials }}
                                </div>
                            @endif
                            <div class="hidden md:block text-left max-w-[130px] xl:max-w-[175px] min-w-0">
                                <span class="block text-xs font-bold text-slate-900 leading-tight truncate">{{ auth()->user()->name }}</span>
                                <span class="block text-[11px] font-medium text-slate-500 truncate">{{ auth()->user()->role_label }}</span>
                            </div>
                        </a>

                        <form action="{{ route('logout') }}" method="POST" class="inline shrink-0">
                            @csrf
                            <button type="submit" title="Keluar / Logout"
                                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-rose-700 px-3 py-1.5 rounded-xl border border-slate-200/80 bg-white hover:bg-rose-50 hover:border-rose-200 transition-colors whitespace-nowrap shadow-2xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                @else
                    <div class="flex items-center gap-2">
                        <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 hover:text-slate-900 bg-white hover:bg-slate-50 border border-slate-200/90 shadow-2xs transition-colors">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition-colors shadow-xs">
                            Daftar
                        </a>
                    </div>
                @endauth
            </div>
        </header>

        <!-- FLASH NOTIFICATIONS -->
        <div class="space-y-3">
            @if(session('success'))
                <div class="mx-4 sm:mx-8 mt-4 px-4 py-3.5 rounded-2xl bg-emerald-50 ring-1 ring-inset ring-emerald-600/20 text-emerald-900 text-xs font-medium flex items-center justify-between gap-3 shadow-2xs">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup pesan" class="p-1 rounded-lg text-emerald-600 hover:bg-emerald-100 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @endif
            @if(session('info'))
                <div class="mx-4 sm:mx-8 mt-4 px-4 py-3.5 rounded-2xl bg-indigo-50 ring-1 ring-inset ring-indigo-600/20 text-indigo-900 text-xs font-medium flex items-center justify-between gap-3 shadow-2xs">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ session('info') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup pesan" class="p-1 rounded-lg text-indigo-600 hover:bg-indigo-100 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @endif
            @if(session('warning'))
                <div class="mx-4 sm:mx-8 mt-4 px-4 py-3.5 rounded-2xl bg-amber-50 ring-1 ring-inset ring-amber-600/20 text-amber-900 text-xs font-medium flex items-center justify-between gap-3 shadow-2xs">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span>{{ session('warning') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup pesan" class="p-1 rounded-lg text-amber-600 hover:bg-amber-100 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @endif
            @if(session('error'))
                <div class="mx-4 sm:mx-8 mt-4 px-4 py-3.5 rounded-2xl bg-rose-50 ring-1 ring-inset ring-rose-600/20 text-rose-900 text-xs font-medium flex items-center justify-between gap-3 shadow-2xs">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup pesan" class="p-1 rounded-lg text-rose-600 hover:bg-rose-100 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @endif
            @if($errors->any() && !View::hasSection('suppress_global_errors'))
                <div class="mx-4 sm:mx-8 mt-4 px-4 py-3.5 rounded-2xl bg-rose-50 ring-1 ring-inset ring-rose-600/20 text-rose-900 text-xs font-medium flex items-start justify-between gap-3 shadow-2xs">
                    <div class="flex items-start gap-2.5 min-w-0">
                        <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div class="space-y-1 min-w-0">
                            <p class="font-semibold text-rose-900">Mohon periksa kembali isian formulir:</p>
                            <ul class="list-disc list-inside space-y-0.5 text-rose-800">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup pesan" class="p-1 rounded-lg text-rose-600 hover:bg-rose-100 transition-colors shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @endif
        </div>

        <!-- MAIN BODY VIEW -->
        <main class="flex-1 min-w-0 pb-16">
            @yield('content')
        </main>
    </div>

    <!-- GLOBAL IMAGE LIGHTBOX MODAL -->
    <div id="global-image-lightbox"
         role="dialog"
         aria-modal="true"
         aria-labelledby="global-lightbox-title"
         class="hidden fixed inset-0 z-50 items-center justify-center p-4 sm:p-6">
        <div id="global-lightbox-backdrop"
             class="fixed inset-0 bg-slate-950/80 backdrop-blur-xs transition-opacity"
             aria-hidden="true"></div>

        <div class="relative z-10 w-full max-w-4xl bg-white rounded-2xl border border-slate-200/80 shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
            <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-b border-slate-200/80 bg-white">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-2 h-2 rounded-full bg-indigo-600 shrink-0"></span>
                    <h3 id="global-lightbox-title" class="text-sm font-semibold text-slate-900 truncate">Pratinjau Gambar</h3>
                </div>
                <button type="button"
                        id="global-lightbox-close-x"
                        aria-label="Tutup pratinjau"
                        class="p-1.5 rounded-xl text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-auto bg-slate-900/95 flex items-center justify-center p-4 sm:p-6 min-h-[240px]">
                <img id="global-lightbox-img"
                     src=""
                     alt="Pratinjau Gambar"
                     class="max-h-[70vh] max-w-full w-auto h-auto object-contain rounded-xl shadow-lg bg-white">
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 border-t border-slate-200/80 bg-slate-50/90">
                <p class="text-xs text-slate-500">Tekan <kbd class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[11px] font-mono text-slate-700">Esc</kbd> atau klik latar belakang untuk menutup.</p>
                <div class="flex items-center gap-2 shrink-0">
                    <a id="global-lightbox-open-tab"
                       href="#"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                        </svg>
                        <span>Buka di Tab Baru</span>
                    </a>
                    <button type="button"
                            id="global-lightbox-close-btn"
                            class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-semibold text-white bg-slate-900 hover:bg-slate-800 transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleMobileSidebar(show) {
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('mobile-sidebar-backdrop');
            if (!sidebar || !backdrop) return;
            if (show) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

        (function initGlobalImageLightbox() {
            const modal = document.getElementById('global-image-lightbox');
            const backdrop = document.getElementById('global-lightbox-backdrop');
            const imgEl = document.getElementById('global-lightbox-img');
            const titleEl = document.getElementById('global-lightbox-title');
            const openTabEl = document.getElementById('global-lightbox-open-tab');
            const closeXBtn = document.getElementById('global-lightbox-close-x');
            const closeBtn = document.getElementById('global-lightbox-close-btn');

            if (!modal || !imgEl) return;

            function openLightbox(src, title) {
                if (!src) return;
                const safeTitle = (title && title.trim()) ? title.trim() : 'Pratinjau Gambar';
                imgEl.src = src;
                imgEl.alt = safeTitle;
                if (titleEl) titleEl.textContent = safeTitle;
                if (openTabEl) openTabEl.href = src;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                document.body.classList.add('overflow-hidden');
                if (closeXBtn) closeXBtn.focus();
            }

            function closeLightbox() {
                if (modal.classList.contains('hidden')) return;
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.body.classList.remove('overflow-hidden');
                imgEl.removeAttribute('src');
            }

            document.addEventListener('click', function (event) {
                if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }
                const trigger = event.target.closest('[data-lightbox-src]');
                if (!trigger) return;
                const src = trigger.getAttribute('data-lightbox-src');
                if (!src) return;
                event.preventDefault();
                const nestedImg = trigger.querySelector('img');
                const title = trigger.getAttribute('data-lightbox-title')
                    || (nestedImg ? nestedImg.getAttribute('alt') : '')
                    || 'Pratinjau Gambar';
                openLightbox(src, title);
            });

            if (backdrop) backdrop.addEventListener('click', closeLightbox);
            if (closeXBtn) closeXBtn.addEventListener('click', closeLightbox);
            if (closeBtn) closeBtn.addEventListener('click', closeLightbox);

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeLightbox();
                }
            });
        })();

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (form && form.dataset && form.dataset.confirm) {
                if (!window.confirm(form.dataset.confirm)) {
                    event.preventDefault();
                }
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
