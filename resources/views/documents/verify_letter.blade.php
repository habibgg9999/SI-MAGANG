<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keaslian Dokumen Resmi — SIMAGANG</title>

    <!-- Google Fonts: Plus Jakarta Sans & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (Vite & CDN Fallback) -->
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
        }
    </style>
</head>
<body class="min-h-full flex flex-col justify-between bg-slate-50 text-slate-800 antialiased font-sans">

    <!-- Top Navigation Bar -->
    <header class="bg-white/95 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-30">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
                <div>
                    <h1 class="font-bold text-sm text-slate-900 tracking-tight leading-tight">SIMAGANG</h1>
                    <p class="text-[11px] text-slate-500 font-semibold tracking-wider uppercase">Portal Verifikasi Digital</p>
                </div>
            </a>

            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold text-emerald-700 bg-emerald-50 ring-1 ring-inset ring-emerald-600/20 whitespace-nowrap shrink-0">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Sistem Verifikasi Publik</span>
            </span>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 py-10 px-4 sm:px-6">
        <div class="max-w-2xl mx-auto space-y-6">

            @if(isset($verification) && $verification)
                {{-- STATUS: TERVERIFIKASI SAH --}}
                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-emerald-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-6">

                    {{-- Header Seal --}}
                    <div class="text-center space-y-3 pb-4 border-b border-slate-100">
                        <div class="w-16 h-16 rounded-2xl mx-auto flex items-center justify-center bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-600/20 shadow-xs">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <div class="space-y-1.5">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide text-emerald-700 bg-emerald-50 ring-1 ring-inset ring-emerald-600/20">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <span>DOKUMEN RESMI TERVERIFIKASI</span>
                            </span>
                            <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight leading-snug pt-1 break-words">
                                {{ $verification->document_title }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                                Dokumen ini sah dan tercatat secara resmi dalam basis data keaslian SIMAGANG.
                            </p>
                        </div>
                    </div>

                    {{-- Security Code Ribbon --}}
                    <div class="rounded-xl p-4 bg-slate-50/70 border border-dashed border-emerald-300 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Kode Unik Verifikasi</span>
                            <p class="font-mono font-bold text-base text-slate-900 tracking-wider tabular-nums mt-0.5 break-all">
                                {{ $verification->verification_code }}
                            </p>
                        </div>
                        <div class="text-left sm:text-right min-w-0">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nomor Registrasi Surat</span>
                            <p class="font-semibold text-xs text-slate-800 font-sans tabular-nums mt-0.5 break-all">
                                {{ $verification->document_number ?? 'REG-' . $verification->id . '/' . date('Y') }}
                            </p>
                        </div>
                    </div>

                    {{-- Detail Grid --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="rounded-xl p-4 bg-slate-50/70 border border-slate-200/80 space-y-1.5 min-w-0">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">
                                Identitas Mahasiswa
                            </span>
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-slate-900 break-words">{{ $verification->student_name ?? '-' }}</p>
                                <p class="text-slate-600 mt-0.5 tabular-nums">NIM: <strong class="text-slate-900 font-mono">{{ $verification->student_nim ?? '-' }}</strong></p>
                                <p class="text-slate-500 mt-0.5 break-words">{{ $verification->student_prodi ?? 'Teknik Informatika' }}</p>
                            </div>
                        </div>

                        <div class="rounded-xl p-4 bg-slate-50/70 border border-slate-200/80 space-y-1.5 min-w-0">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">
                                Instansi Tujuan / Mitra
                            </span>
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-slate-900 break-words">{{ $verification->company_name ?? 'Mitra Program Magang' }}</p>
                                <p class="text-slate-500 mt-0.5">Program Magang Industri &amp; Studi Independen</p>
                            </div>
                        </div>

                        <div class="rounded-xl p-4 bg-slate-50/70 border border-slate-200/80 space-y-1.5 min-w-0">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">
                                Pejabat Pengesah
                            </span>
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-slate-900 break-words">{{ $verification->signatory_name ?? 'Pimpinan Akademik / CDC' }}</p>
                                <p class="text-slate-600 mt-0.5 break-words">{{ $verification->signatory_title ?? 'Koordinator / CDC' }}</p>
                                @if($verification->signatory_nip)
                                    <p class="text-slate-500 font-mono tabular-nums text-[11px] mt-0.5">NIP: {{ $verification->signatory_nip }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="rounded-xl p-4 bg-slate-50/70 border border-slate-200/80 space-y-1.5 min-w-0">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">
                                Waktu &amp; Keaslian
                            </span>
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-800">Diterbitkan Pada:</p>
                                <p class="text-slate-600 font-sans tabular-nums mt-0.5">{{ $verification->issued_at ? $verification->issued_at->translatedFormat('d F Y - H:i') . ' WIB' : '-' }}</p>
                                <p class="inline-flex items-center gap-1 text-[11px] text-emerald-700 font-semibold mt-1.5">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    <span>Stempel Digital Aktif</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Footer Note & Actions --}}
                    <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                        <span class="text-[11px] text-slate-400 tabular-nums">
                            Dicek pada: {{ now()->translatedFormat('d F Y, H:i:s') }} WIB
                        </span>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="window.print()"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-2xs transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                <span>Cetak Bukti</span>
                            </button>
                            <a href="{{ route('home') }}"
                               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition-colors">
                                <span>Kembali ke Beranda</span>
                            </a>
                        </div>
                    </div>

                </div>
            @else
                {{-- STATUS: TIDAK DITEMUKAN / TIDAK VALID --}}
                <div class="bg-white rounded-2xl p-6 sm:p-8 border border-rose-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-6 text-center">
                    <div class="w-16 h-16 rounded-2xl mx-auto flex items-center justify-center bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-600/20">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>

                    <div class="space-y-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wide text-rose-700 bg-rose-50 ring-1 ring-inset ring-rose-600/20">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            <span>DOKUMEN TIDAK TERDAFTAR</span>
                        </span>
                        <h2 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight leading-snug pt-1">
                            Kode Verifikasi Tidak Dikenali
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-600 max-w-md mx-auto leading-relaxed">
                            Kode <strong class="font-mono text-slate-900 break-all">{{ $code ?? '-' }}</strong> tidak ditemukan dalam arsip dokumen resmi SIMAGANG. Harap pastikan dokumen dicetak dari sistem resmi dan QR code tidak rusak.
                        </p>
                    </div>

                    {{-- Form Pencarian Kode Lain --}}
                    <form method="GET" onsubmit="window.location.href='/verify-letter/'+document.getElementById('manualCode').value.trim(); return false;" class="max-w-md mx-auto flex flex-col sm:flex-row gap-2">
                        <input type="text" id="manualCode" placeholder="Masukkan 12 digit kode unik..."
                               required
                               class="flex-1 min-w-0 px-4 py-2.5 rounded-xl text-xs bg-slate-50/70 focus:bg-white border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none font-mono uppercase tabular-nums">
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition-colors whitespace-nowrap shrink-0">
                            Cek Kode
                        </button>
                    </form>

                    <div class="pt-4 border-t border-slate-100">
                        <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-indigo-600 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                            <span>Kembali ke Halaman Utama</span>
                        </a>
                    </div>
                </div>
            @endif

        </div>
    </main>

    <!-- Footer -->
    <footer class="py-6 text-center text-xs text-slate-400 border-t border-slate-200/80 bg-white">
        <p>&copy; 2026 Program Studi Teknik Informatika &mdash; SIMAGANG. All rights reserved.</p>
    </footer>

</body>
</html>
