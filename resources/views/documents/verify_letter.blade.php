<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keaslian Dokumen Resmi — SIMAGANG</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        pine: {
                            800: '#0E3D32',
                            900: '#08251E',
                        },
                        sage: {
                            50: '#F8FAF6',
                            100: '#EAF2EC',
                            200: '#D0E0D4',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="min-h-full flex flex-col justify-between" style="background-color: #F8FAF6;">

    <!-- Top Navigation Bar -->
    <header class="bg-white/80 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-30">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center text-white font-bold shadow-md"
                     style="background: #0E3D32;">
                    🏛️
                </div>
                <div>
                    <h1 class="font-extrabold text-sm text-slate-900 tracking-tight leading-tight">SIMAGANG</h1>
                    <p class="text-[10px] text-slate-500 font-semibold tracking-wider uppercase">Portal Verifikasi Digital</p>
                </div>
            </a>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold text-emerald-800 bg-emerald-50 border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Sistem Verifikasi Publik
                </span>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 py-10 px-4 sm:px-6">
        <div class="max-w-2xl mx-auto space-y-6">

            @if(isset($verification) && $verification)
                {{-- STATUS: TERVERIFIKASI SAH --}}
                <div class="bg-white rounded-3xl p-6 sm:p-8 border shadow-sm space-y-6"
                     style="border-color: #EAF2EC;">

                    {{-- Header Badge --}}
                    <div class="text-center space-y-3">
                        <div class="w-16 h-16 rounded-3xl mx-auto flex items-center justify-center shadow-lg"
                             style="background: #EAF2EC; color: #0E3D32;">
                            <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <div>
                            <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-extrabold text-emerald-900 bg-emerald-100/80 mb-2">
                                ✓ DOKUMEN RESMI TERVERIFIKASI
                            </span>
                            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                                {{ $verification->document_title }}
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">
                                Dokumen ini sah dan tercatat secara resmi dalam basis data SIMAGANG.
                            </p>
                        </div>
                    </div>

                    {{-- Security Ribbon / Code Box --}}
                    <div class="rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                         style="background: #F8FAF6; border: 1px dashed #D0E0D4;">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Kode Unik Verifikasi</span>
                            <p class="font-mono font-black text-base text-slate-800 tracking-wider">
                                {{ $verification->verification_code }}
                            </p>
                        </div>
                        <div class="text-left sm:text-right">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Nomor Registrasi Surat</span>
                            <p class="font-semibold text-xs text-slate-700">
                                {{ $verification->document_number ?? 'REG-' . $verification->id . '/' . date('Y') }}
                            </p>
                        </div>
                    </div>

                    {{-- Detail Bento Grid --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">

                        {{-- Kartu Mahasiswa --}}
                        <div class="rounded-2xl p-4 border space-y-2" style="background: white; border-color: #EAF2EC;">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-800">
                                Identitas Mahasiswa
                            </span>
                            <div>
                                <p class="font-black text-sm text-slate-900">{{ $verification->student_name ?? '-' }}</p>
                                <p class="text-slate-500 font-medium">NIM: <strong class="text-slate-800 font-mono">{{ $verification->student_nim ?? '-' }}</strong></p>
                                <p class="text-slate-500 mt-0.5">{{ $verification->student_prodi ?? 'Teknik Informatika' }}</p>
                            </div>
                        </div>

                        {{-- Kartu Instansi Mitra --}}
                        <div class="rounded-2xl p-4 border space-y-2" style="background: white; border-color: #EAF2EC;">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-800">
                                Instansi Tujuan / Mitra
                            </span>
                            <div>
                                <p class="font-black text-sm text-slate-900">{{ $verification->company_name ?? 'Mitra Program Magang' }}</p>
                                <p class="text-slate-500 font-medium mt-0.5">Program Magang Industri & Studi Independen</p>
                            </div>
                        </div>

                        {{-- Kartu Pejabat Penandatangan --}}
                        <div class="rounded-2xl p-4 border space-y-2" style="background: white; border-color: #EAF2EC;">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-800">
                                Pejabat Pengesah
                            </span>
                            <div>
                                <p class="font-black text-sm text-slate-900">{{ $verification->signatory_name ?? 'Pimpinan Akademik / CDC' }}</p>
                                <p class="text-slate-500 font-medium">{{ $verification->signatory_title ?? 'Koordinator / CDC' }}</p>
                                @if($verification->signatory_nip)
                                    <p class="text-slate-400 font-mono text-[11px] mt-0.5">NIP: {{ $verification->signatory_nip }}</p>
                                @endif
                            </div>
                        </div>

                        {{-- Kartu Waktu Penerbitan --}}
                        <div class="rounded-2xl p-4 border space-y-2" style="background: white; border-color: #EAF2EC;">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-800">
                                Waktu & Keaslian
                            </span>
                            <div>
                                <p class="font-bold text-slate-800">Diterbitkan Pada:</p>
                                <p class="text-slate-600 font-medium">{{ $verification->issued_at ? $verification->issued_at->translatedFormat('d F Y - H:i') . ' WIB' : '-' }}</p>
                                <p class="text-[11px] text-emerald-700 font-semibold mt-1">Stempel Digital Aktif ✓</p>
                            </div>
                        </div>

                    </div>

                    {{-- Footer Note & Actions --}}
                    <div class="pt-4 border-t flex flex-col sm:flex-row items-center justify-between gap-3"
                         style="border-color: #EAF2EC;">
                        <span class="text-[11px] text-slate-400">
                            Dicek pada: {{ now()->translatedFormat('d F Y, H:i:s') }} WIB
                        </span>
                        <div class="flex items-center gap-2">
                            <button onclick="window.print()"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                <span>Cetak Bukti</span>
                            </button>
                            <a href="{{ route('home') }}"
                               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold text-white transition hover:opacity-90"
                               style="background: #0E3D32;">
                                <span>Kembali ke Beranda</span>
                            </a>
                        </div>
                    </div>

                </div>
            @else
                {{-- STATUS: TIDAK DITEMUKAN / TIDAK VALID --}}
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-rose-100 shadow-sm space-y-6 text-center">
                    <div class="w-16 h-16 rounded-3xl mx-auto flex items-center justify-center bg-rose-50 text-rose-600 shadow-md">
                        <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>

                    <div class="space-y-2">
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-extrabold text-rose-800 bg-rose-100">
                            ⚠️ DOKUMEN TIDAK TERDAFTAR
                        </span>
                        <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                            Kode Verifikasi Tidak Dikenali
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 font-medium max-w-md mx-auto leading-relaxed">
                            Kode <strong class="font-mono text-slate-800">{{ $code ?? '-' }}</strong> tidak ditemukan dalam arsip dokumen resmi SIMAGANG. Harap pastikan dokumen dicetak dari sistem resmi dan barcode tidak rusak.
                        </p>
                    </div>

                    {{-- Form Pencarian Kode Lain --}}
                    <form method="GET" onsubmit="window.location.href='/verify-letter/'+document.getElementById('manualCode').value.trim(); return false;" class="max-w-md mx-auto flex gap-2">
                        <input type="text" id="manualCode" placeholder="Masukkan 12 digit kode unik..."
                               required
                               class="flex-1 px-4 py-2.5 rounded-2xl text-xs border border-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 font-mono uppercase">
                        <button type="submit"
                                class="px-5 py-2.5 rounded-full text-xs font-bold text-white transition hover:opacity-90"
                                style="background: #0E3D32;">
                            Cek Kode
                        </button>
                    </form>

                    <div class="pt-4 border-t border-slate-100">
                        <a href="{{ route('home') }}" class="text-xs font-bold text-slate-500 hover:text-slate-800">
                            ← Kembali ke Halaman Utama
                        </a>
                    </div>
                </div>
            @endif

        </div>
    </main>

    <!-- Footer -->
    <footer class="py-6 text-center text-xs text-slate-400 border-t border-slate-200/60 bg-white">
        <p>&copy; 2026 Program Studi Teknik Informatika — SIMAGANG. All rights reserved.</p>
    </footer>

</body>
</html>
