<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Autentikasi') - SI-MAGANG</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between bg-slate-50 text-slate-800 antialiased selection:bg-indigo-100 selection:text-indigo-900">

    <!-- Clean Auth Top Bar (tanpa sidebar gelap & tombol duplikat) -->
    <header class="h-14 bg-white/95 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-30">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-full flex items-center justify-between gap-4">
            <a href="{{ route('companies.index') }}" class="flex items-center gap-2.5 group">
                <div class="w-9 h-8 flex items-center justify-center shrink-0 transition-transform duration-150 group-hover:scale-105">
                    <x-brand-logo variant="light" class="w-9 h-7" />
                </div>
                <div>
                    <span class="block font-bold text-sm text-slate-900 tracking-tight leading-none">SI-MAGANG</span>
                    <span class="block text-[10px] font-medium text-slate-500 mt-0.5">Academic Internship OS</span>
                </div>
            </a>

            <a href="{{ route('companies.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-indigo-700 bg-white hover:bg-slate-50 border border-slate-200/80 shadow-2xs transition-colors whitespace-nowrap">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Radar Kuota</span>
            </a>
        </div>
    </header>

    <!-- Flash Notifications -->
    @if(session('success') || session('info') || session('warning') || session('error'))
        <div class="max-w-md w-full mx-auto px-4 pt-4 space-y-2">
            @if(session('success'))
                <div class="px-4 py-3 rounded-xl bg-emerald-50 ring-1 ring-inset ring-emerald-600/20 text-emerald-900 text-xs font-medium">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('info'))
                <div class="px-4 py-3 rounded-xl bg-indigo-50 ring-1 ring-inset ring-indigo-600/20 text-indigo-900 text-xs font-medium">
                    {{ session('info') }}
                </div>
            @endif
            @if(session('warning'))
                <div class="px-4 py-3 rounded-xl bg-amber-50 ring-1 ring-inset ring-amber-600/20 text-amber-900 text-xs font-medium">
                    {{ session('warning') }}
                </div>
            @endif
            @if(session('error'))
                <div class="px-4 py-3 rounded-xl bg-rose-50 ring-1 ring-inset ring-rose-600/20 text-rose-900 text-xs font-medium">
                    {{ session('error') }}
                </div>
            @endif
        </div>
    @endif

    <main class="flex-1 flex items-center justify-center py-6 px-4">
        @yield('content')
    </main>

    <footer class="py-4 text-center text-xs text-slate-400 border-t border-slate-200/80 bg-white/80">
        SI-MAGANG &bull; Sistem Informasi Manajemen Magang Terpadu
    </footer>

    @stack('scripts')
</body>
</html>
