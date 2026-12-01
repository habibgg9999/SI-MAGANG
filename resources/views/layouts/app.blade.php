<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Mahasiswa') - SI-MAGANG</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (Vite & CDN Fallback for complete styling consistency) -->
    @if(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            900: '#1e3a8a',
                        },
                        navy: {
                            900: '#0c1322',
                            800: '#111c2e',
                            700: '#1a263d',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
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
<body class="min-h-screen text-slate-800 antialiased flex bg-slate-50">

    @php
        $currentUser = Auth::user();
        $userInitials = 'G';
        if ($currentUser && $currentUser->name) {
            $parts = explode(' ', trim($currentUser->name));
            $userInitials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
        }
    @endphp

    <!-- 1. LEFT SIDEBAR (DARK NAVY - MATCH FIGMA) -->
    <aside class="w-64 bg-[#0c1322] text-slate-300 flex flex-col justify-between p-4 shrink-0 border-r border-slate-800/80 sticky top-0 h-screen overflow-y-auto z-40 hidden md:flex">
        
        <div class="space-y-6">
            <!-- Brand Logo -->
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-2 pt-1 group">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-600 via-indigo-600 to-sky-500 flex items-center justify-center text-white shadow-md shadow-blue-500/30 group-hover:scale-105 transition-transform">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14v7" />
                    </svg>
                </div>
                <div>
                    <h1 class="font-extrabold text-base text-white tracking-tight leading-none">SI-MAGANG</h1>
                    <p class="text-[9px] font-semibold text-slate-400 tracking-wider uppercase mt-1">Langkah Awal Kariermu</p>
                </div>
            </a>

            <!-- Workspace Selector -->
            <div>
                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 px-2 mb-1.5">Ruang Kerja</span>
                <div class="bg-[#111c2e] border border-slate-800/90 rounded-xl px-3 py-2 flex items-center text-xs font-semibold text-slate-200">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                        <span>{{ $currentUser ? $currentUser->role_label : 'Mahasiswa' }}</span>
                    </div>
                </div>
            </div>

            <!-- Main Navigation Links -->
            <div>
                @if(!$currentUser || !$currentUser->isMentorMitra())
                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 px-2 mb-2">Menu Utama</span>
                @endif
                <nav class="space-y-1">
                    @if(!$currentUser || $currentUser->isMahasiswa())
                    <!-- Ringkasan (Dashboard Mahasiswa) -->
                    <a href="{{ route('dashboard') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('dashboard') ? 'bg-[#4338ca] text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('dashboard') ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span>Ringkasan</span>
                    </a>
                    @endif

                    @if(!$currentUser || !$currentUser->isMentorMitra())
                    <!-- Radar Kuota -->
                    <a href="{{ route('companies.index') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('companies.*') && !request()->routeIs('admin.*') ? 'bg-[#4338ca] text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('companies.*') && !request()->routeIs('admin.*') ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        <span>Radar Kuota</span>
                    </a>

                    <!-- Kelompok -->
                    <a href="{{ route('groups.index') }}" 
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('groups.*') ? 'bg-[#4338ca] text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                        <svg class="w-4 h-4 {{ request()->routeIs('groups.*') ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span>Kelompok</span>
                    </a>

                    <!-- Forum Tim -->
                    <a href="{{ route('forum.index') }}" 
                       class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('forum.*') ? 'bg-[#4338ca] text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                        <div class="flex items-center gap-3">
                            <svg class="w-4 h-4 {{ request()->routeIs('forum.*') ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                            </svg>
                            <span>Forum Tim</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#1a263d] text-slate-300">3</span>
                    </a>
                    @endif

                    @auth
                        @if(auth()->user()->isMahasiswa())
                            <a href="{{ route('documents.upload') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('documents.*') ? 'bg-[#4338ca] text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/></svg>
                                <span>Berkas Magang</span>
                            </a>
                            <!-- Logbook & Laporan Mahasiswa -->
                            <a href="{{ route('logbook.index') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('logbook.*') ? 'bg-[#4338ca] text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <span>E-Logbook</span>
                            </a>
                            <a href="{{ route('reports.index') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('reports.*') ? 'bg-[#4338ca] text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/></svg>
                                <span>Laporan & Sidang</span>
                            </a>
                            <a href="{{ route('company-requests.index') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('company-requests.*') ? 'bg-[#4338ca] text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span>Usulan Instansi</span>
                            </a>
                            <a href="{{ route('student.evaluations.index') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('student.evaluations.*') ? 'bg-[#4338ca] text-white shadow-md shadow-indigo-600/30' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                <span>Nilai & Transkrip</span>
                            </a>
                            <a href="{{ route('emergency.create') }}" 
                               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-semibold transition-all {{ request()->routeIs('emergency.*') ? 'bg-rose-600 text-white shadow-md shadow-rose-600/30' : 'text-slate-400 hover:text-rose-300 hover:bg-slate-800/60' }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                <span>Pengaduan Darurat</span>
                            </a>
                        @endif
                    @endauth

                    <!-- Panel Khusus Role Staff & Pembimbing -->
                    @if($currentUser && $currentUser->isKoordinator())
                        <div class="pt-2 border-t border-slate-800/80 mt-2 space-y-1">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 px-2 mb-1">Koordinator</span>
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-purple-300 hover:text-white hover:bg-purple-900/40 {{ request()->routeIs('admin.dashboard') ? 'bg-purple-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                                <span>Panel Koordinator</span>
                            </a>
                            <a href="{{ route('admin.defenses.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-purple-300 hover:text-white hover:bg-purple-900/40 {{ request()->routeIs('admin.defenses.*') ? 'bg-purple-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>Jadwal Sidang</span>
                            </a>
                            <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-purple-300 hover:text-white hover:bg-purple-900/40 {{ request()->routeIs('admin.users.*') ? 'bg-purple-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <span>Manajemen Pengguna</span>
                            </a>
                            <a href="{{ route('admin.periods.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-purple-300 hover:text-white hover:bg-purple-900/40 {{ request()->routeIs('admin.periods.*') ? 'bg-purple-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Periode Magang</span>
                            </a>
                            <a href="{{ route('admin.audit-logs.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-purple-300 hover:text-white hover:bg-purple-900/40 {{ request()->routeIs('admin.audit-logs.*') ? 'bg-purple-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/></svg>
                                <span>Audit Log</span>
                            </a>
                        </div>
                    @endif

                    @if($currentUser && $currentUser->isKaprodi())
                        <div class="pt-2 border-t border-slate-800/80 mt-2 space-y-1">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 px-2 mb-1">Program Studi</span>
                            <a href="{{ route('kaprodi.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-emerald-300 hover:text-white hover:bg-emerald-900/40 {{ request()->routeIs('kaprodi.dashboard') ? 'bg-emerald-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                <span>Dashboard Kaprodi</span>
                            </a>
                            <a href="{{ route('kaprodi.academic_report') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-emerald-300 hover:text-white hover:bg-emerald-900/40 {{ request()->routeIs('kaprodi.academic*') ? 'bg-emerald-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"/></svg>
                                <span>Laporan Akademik</span>
                            </a>
                            <a href="{{ route('kaprodi.dpl_monitoring') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-emerald-300 hover:text-white hover:bg-emerald-900/40 {{ request()->routeIs('kaprodi.dpl*') ? 'bg-emerald-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span>Monitoring DPL</span>
                            </a>
                            <a href="{{ route('kaprodi.company_analysis') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-emerald-300 hover:text-white hover:bg-emerald-900/40 {{ request()->routeIs('kaprodi.company*') ? 'bg-emerald-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <span>Analisis Mitra</span>
                            </a>
                        </div>
                    @endif

                    @if($currentUser && ($currentUser->isTu() || $currentUser->isKoordinator()))
                        <div class="pt-2 border-t border-slate-800/80 mt-2 space-y-1">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 px-2 mb-1">Tata Usaha</span>
                            <a href="{{ route('tu.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-teal-300 hover:text-white hover:bg-teal-900/40 {{ request()->routeIs('tu.dashboard') ? 'bg-teal-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                <span>Dashboard TU</span>
                            </a>
                            <a href="{{ route('tu.students') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-teal-300 hover:text-white hover:bg-teal-900/40 {{ request()->routeIs('tu.students*') ? 'bg-teal-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <span>Data Mahasiswa</span>
                            </a>
                            <a href="{{ route('tu.documents') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-teal-300 hover:text-white hover:bg-teal-900/40 {{ request()->routeIs('tu.documents*') ? 'bg-teal-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/></svg>
                                <span>Arsip Dokumen</span>
                            </a>
                            <a href="{{ route('tu.applications') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-teal-300 hover:text-white hover:bg-teal-900/40 {{ request()->routeIs('tu.applications*') ? 'bg-teal-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2"/></svg>
                                <span>Pengajuan Magang</span>
                            </a>
                        </div>
                    @endif

                    @if($currentUser && ($currentUser->isCdc() || $currentUser->isKoordinator()))
                        <div class="pt-2 border-t border-slate-800/80 mt-2 space-y-1">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 px-2 mb-1">CDC</span>
                            <a href="{{ route('cdc.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-sky-300 hover:text-white hover:bg-sky-900/40 {{ request()->routeIs('cdc.*') ? 'bg-sky-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/></svg>
                                <span>Portal CDC</span>
                            </a>
                        </div>
                    @endif

                    @if($currentUser && $currentUser->isDpl())
                        <div class="pt-2 border-t border-slate-800/80 mt-2 space-y-1">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 px-2 mb-1">DPL</span>
                            <a href="{{ route('dpl.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-amber-300 hover:text-white hover:bg-amber-900/40 {{ request()->routeIs('dpl.*') ? 'bg-amber-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                <span>Portal DPL</span>
                            </a>
                        </div>
                    @endif

                    @if($currentUser && $currentUser->isMentorMitra())
                        <div class="pt-2 border-t border-slate-800/80 mt-2 space-y-1">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 px-2 mb-1">Mentor Mitra</span>
                            <a href="{{ route('mentor.dashboard') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-orange-300 hover:text-white hover:bg-orange-900/40 {{ request()->routeIs('mentor.dashboard') ? 'bg-orange-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                <span>Portal Mentor</span>
                            </a>
                            <a href="{{ route('mentor.logbooks') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-orange-300 hover:text-white hover:bg-orange-900/40 {{ request()->routeIs('mentor.logbooks') ? 'bg-orange-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                <span>Validasi Logbook</span>
                            </a>
                            <a href="{{ route('mentor.evaluations') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-orange-300 hover:text-white hover:bg-orange-900/40 {{ request()->routeIs('mentor.evaluations') || request()->routeIs('mentor.evaluate*') ? 'bg-orange-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                <span>Penilaian Kinerja</span>
                            </a>
                            <a href="{{ route('notifications.index') }}" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-xs font-semibold text-orange-300 hover:text-white hover:bg-orange-900/40 {{ request()->routeIs('notifications.*') ? 'bg-orange-900/50 text-white' : '' }}">
                                <svg class="w-4 h-4 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                                <span>Notifikasi</span>
                            </a>
                        </div>
                    @endif
                </nav>
            </div>
        </div>

        <!-- Bottom Widgets -->
        <div class="space-y-4 pt-4">
            <!-- Help Box Widget -->
            <div class="bg-[#111c2e] border border-slate-800/80 rounded-2xl p-4 text-xs">
                <div class="w-7 h-7 rounded-full bg-slate-800 flex items-center justify-center text-slate-400 mb-2.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h4 class="font-bold text-white text-xs">Butuh panduan?</h4>
                <p class="text-[11px] text-slate-400 mt-1 leading-relaxed">Temukan alur dan ketentuan program magang.</p>
                <a href="{{ route('help.index') }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-300 hover:text-white mt-2.5 group">
                    <span>Buka pusat bantuan</span>
                    <span class="group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition-transform">↗</span>
                </a>
            </div>

            @guest
            <!-- Guest Auth Box -->
            <div class="border-t border-slate-800/80 pt-3">
                <div class="space-y-2">
                    <p class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Akses Pengguna</p>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('login') }}" class="w-full text-center px-3 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 transition-colors shadow-sm">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="w-full text-center px-3 py-2 rounded-xl text-xs font-bold text-slate-300 bg-slate-800 hover:bg-slate-700 hover:text-white transition-colors border border-slate-700">
                            Daftar
                        </a>
                    </div>
                </div>
            </div>
            @endguest
        </div>
    </aside>

    <!-- 2. MAIN CONTENT AREA (RIGHT) -->
    <div class="flex-1 flex flex-col min-w-0 bg-[#f8fafc]">
        
        <!-- TOP BREADCRUMB & HEADER BAR -->
        <header class="h-16 bg-white border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between gap-3 sticky top-0 z-30">
            <!-- Left: Breadcrumb -->
            <div class="flex items-center gap-2 text-xs font-medium whitespace-nowrap shrink-0">
                <span class="text-slate-400">Ruang kerja</span>
                <span class="text-slate-300">›</span>
                <span class="font-semibold text-slate-800">
                    @if(request()->routeIs('dashboard'))
                        Ringkasan
                    @elseif(request()->routeIs('companies.*'))
                        Radar Kuota
                    @elseif(request()->routeIs('groups.*'))
                        Kelompok
                    @elseif(request()->routeIs('documents.*'))
                        Berkas Magang
                    @elseif(request()->routeIs('forum.*'))
                        Forum Tim
                    @elseif(request()->routeIs('admin.*'))
                        Panel Koordinator
                    @elseif(request()->routeIs('kaprodi.*'))
                        Panel Kaprodi
                    @elseif(request()->routeIs('tu.*'))
                        Panel Tata Usaha
                    @elseif(request()->routeIs('cdc.*'))
                        Portal CDC
                    @elseif(request()->routeIs('dpl.*'))
                        Portal DPL
                    @elseif(request()->routeIs('mentor.*'))
                        Portal Mentor
                    @elseif(request()->routeIs('logbook.*'))
                        E-Logbook
                    @elseif(request()->routeIs('emergency.*'))
                        Pengaduan Darurat
                    @elseif(request()->routeIs('profile.*'))
                        Profil Saya
                    @elseif(request()->routeIs('login'))
                        Masuk Akun
                    @elseif(request()->routeIs('register'))
                        Pendaftaran Akun
                    @else
                        Halaman
                    @endif
                </span>
            </div>

            <!-- Right: Action Icons & User Status -->
            <div class="flex items-center gap-2.5 shrink-0">
                <span class="hidden lg:inline-flex px-3 py-1 bg-slate-50 text-slate-600 text-xs rounded-full border border-slate-200/80 font-medium whitespace-nowrap">
                    Semester Ganjil 2026/2027
                </span>

                @auth
                    <!-- Avatar and Name with profile/logout links -->
                    @php
                        $unreadNotifCount = \App\Models\AppNotification::where('user_id', auth()->id())->whereNull('read_at')->count();
                    @endphp
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('notifications.index') }}" title="Notifikasi" class="relative p-2 rounded-lg text-slate-500 hover:text-blue-600 hover:bg-slate-100 transition-colors shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            @if($unreadNotifCount > 0)
                                <span class="absolute top-1 right-1 w-4 h-4 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center">{{ $unreadNotifCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('profile.show') }}" title="Profil Saya" class="flex items-center gap-2 hover:opacity-80 transition-opacity shrink-0">
                            <div class="w-8 h-8 rounded-full bg-blue-50 text-blue-700 font-bold text-xs flex items-center justify-center border border-blue-200 shrink-0">
                                {{ $userInitials }}
                            </div>
                            <div class="hidden md:block text-left max-w-[150px]">
                                <span class="block text-xs font-bold text-slate-800 leading-tight truncate">{{ auth()->user()->name }}</span>
                                <span class="block text-[10px] font-semibold text-slate-500 truncate">{{ auth()->user()->role_label }}</span>
                            </div>
                        </a>
                        <form action="{{ route('logout') }}" method="POST" class="inline shrink-0">
                            @csrf
                            <button type="submit" title="Keluar / Logout" class="text-xs text-rose-600 hover:text-rose-700 font-bold px-2.5 py-1.5 rounded-lg hover:bg-rose-50 transition-colors whitespace-nowrap">
                                Keluar
                            </button>
                        </form>
                    </div>
                @else
                    <div class="flex items-center gap-2">
                        <a href="{{ route('login') }}" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 transition-colors">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 transition-colors shadow-sm">
                            Daftar
                        </a>
                    </div>
                @endauth
            </div>
        </header>

        <!-- FLASH NOTIFICATIONS -->
        @if(session('success'))
            <div class="mx-4 sm:mx-8 mt-4 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 font-bold ml-2">&times;</button>
            </div>
        @endif
        @if(session('info'))
            <div class="mx-4 sm:mx-8 mt-4 p-4 rounded-2xl bg-indigo-50 border border-indigo-200 text-indigo-800 text-xs flex items-center justify-between">
                <span>{{ session('info') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-indigo-500 font-bold ml-2">&times;</button>
            </div>
        @endif

        <!-- MAIN BODY VIEW -->
        <main class="flex-1 pb-16">
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
