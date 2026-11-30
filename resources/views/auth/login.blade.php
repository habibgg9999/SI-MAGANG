@extends('layouts.app')

@section('title', 'Masuk ke Akun — SIMAGANG')

@section('content')
<div class="max-w-md mx-auto px-4 sm:px-6 pt-10 pb-16 space-y-6">

    {{-- Breadcrumbs / Back --}}
    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
        <a href="{{ route('companies.index') }}" class="hover:text-blue-600 transition-colors inline-flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Radar Kuota</span>
        </a>
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200/80">
            Autentikasi SIMAGANG
        </span>
    </div>

    {{-- Main Login Card --}}
    <div class="bg-white rounded-3xl p-7 sm:p-9 border border-slate-200/80 shadow-[0_4px_25px_-4px_rgba(15,23,42,0.05)] space-y-6">

        <div class="space-y-2 text-center">
            <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center mx-auto shadow-md shadow-blue-500/20">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                </svg>
            </div>
            <h1 class="text-2xl font-black text-slate-900 tracking-tight">Selamat Datang</h1>
            <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                Masuk menggunakan <strong>Username</strong> atau <strong>Email</strong>
            </p>
        </div>

        {{-- Flash Messages (Anti-419 & Session Alerts) --}}
        @if(session('error'))
            <div class="rounded-2xl p-4 bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-800 flex items-start gap-2.5">
                <span class="text-base leading-none">⚠️</span>
                <span class="leading-relaxed">{{ session('error') }}</span>
            </div>
        @endif
        @if(session('success'))
            <div class="rounded-2xl p-4 bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800 flex items-start gap-2.5">
                <span class="text-base leading-none">✅</span>
                <span class="leading-relaxed">{{ session('success') }}</span>
            </div>
        @endif

        {{-- Quick Demo Credentials 1-Click Fill (7 Roles) --}}
        <div class="bg-gradient-to-br from-slate-50 via-emerald-50/30 to-white border border-slate-200/90 rounded-2xl p-4 text-xs space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-1.5 font-bold text-slate-800">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>Pilih Akun Demo (1-Click Auto Fill):</span>
                </div>
                <span class="text-[10px] text-slate-400 font-semibold">Semua Password: <code class="text-slate-700 bg-slate-100 px-1 py-0.5 rounded font-mono">password</code></span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-[11px]">
                <button type="button" onclick="fillLogin('mhs_alpha1', 'password')"
                        class="p-2 text-left rounded-xl border border-blue-200 bg-blue-50/70 hover:bg-blue-100/80 transition flex flex-col group">
                    <span class="font-extrabold text-blue-900 flex items-center gap-1">🎓 Mahasiswa</span>
                    <span class="text-[10px] text-blue-600 font-mono">mhs_alpha1</span>
                </button>

                <button type="button" onclick="fillLogin('koordinator', 'password')"
                        class="p-2 text-left rounded-xl border border-purple-200 bg-purple-50/70 hover:bg-purple-100/80 transition flex flex-col group">
                    <span class="font-extrabold text-purple-900 flex items-center gap-1">👑 Koordinator</span>
                    <span class="text-[10px] text-purple-600 font-mono">koordinator</span>
                </button>

                <button type="button" onclick="fillLogin('kaprodi', 'password')"
                        class="p-2 text-left rounded-xl border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100/80 transition flex flex-col group">
                    <span class="font-extrabold text-emerald-900 flex items-center gap-1">🏛️ Kaprodi</span>
                    <span class="text-[10px] text-emerald-600 font-mono">kaprodi</span>
                </button>

                <button type="button" onclick="fillLogin('tu', 'password')"
                        class="p-2 text-left rounded-xl border border-teal-200 bg-teal-50/70 hover:bg-teal-100/80 transition flex flex-col group">
                    <span class="font-extrabold text-teal-900 flex items-center gap-1">📑 Tata Usaha</span>
                    <span class="text-[10px] text-teal-600 font-mono">tu</span>
                </button>

                <button type="button" onclick="fillLogin('cdc', 'password')"
                        class="p-2 text-left rounded-xl border border-sky-200 bg-sky-50/70 hover:bg-sky-100/80 transition flex flex-col group">
                    <span class="font-extrabold text-sky-900 flex items-center gap-1">🏢 Admin CDC</span>
                    <span class="text-[10px] text-sky-600 font-mono">cdc</span>
                </button>

                <button type="button" onclick="fillLogin('dpl1', 'password')"
                        class="p-2 text-left rounded-xl border border-amber-200 bg-amber-50/70 hover:bg-amber-100/80 transition flex flex-col group">
                    <span class="font-extrabold text-amber-900 flex items-center gap-1">👨‍🏫 Dosen (DPL)</span>
                    <span class="text-[10px] text-amber-600 font-mono">dpl1</span>
                </button>
            </div>

            <div class="pt-1">
                <button type="button" onclick="fillLogin('mentor1', 'password')"
                        class="w-full p-2 text-left rounded-xl border border-orange-200 bg-orange-50/70 hover:bg-orange-100/80 transition flex items-center justify-between group">
                    <span class="font-extrabold text-orange-900 flex items-center gap-1">💼 Mentor Industri (PT Telkom):</span>
                    <span class="text-[10px] text-orange-700 font-mono">mentor1</span>
                </button>
            </div>
        </div>

        <script>
            // Anti-419: Auto-refresh page if restored from browser bfcache (Back button) to obtain a fresh CSRF token
            window.addEventListener('pageshow', function(event) {
                if (event.persisted) {
                    window.location.reload();
                }
            });

            function fillLogin(user, pass) {
                const loginInput = document.getElementById('login');
                const passInput = document.getElementById('password');
                if (loginInput && passInput) {
                    loginInput.value = user;
                    passInput.value = pass;
                    loginInput.classList.add('ring-4', 'ring-emerald-200');
                    passInput.classList.add('ring-4', 'ring-emerald-200');
                    setTimeout(() => {
                        loginInput.classList.remove('ring-4', 'ring-emerald-200');
                        passInput.classList.remove('ring-4', 'ring-emerald-200');
                    }, 800);
                }
            }
        </script>

        <form action="{{ route('login') }}" method="POST" class="space-y-5">
            @csrf

            {{-- Input Login (Username / Email / NIM / NIP) --}}
            <div class="space-y-1.5">
                <label for="login" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                    Username / Email / NIM / NIP <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       id="login"
                       name="login"
                       value="{{ old('login') }}"
                       required
                       autofocus
                       placeholder="Contoh: admin, aditya, atau email"
                       class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('login') border-rose-300 bg-rose-50/50 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all placeholder:text-slate-400">
                @error('login')
                    <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            {{-- Password --}}
            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Kata Sandi <span class="text-rose-500">*</span>
                    </label>
                </div>
                <input type="password"
                       id="password"
                       name="password"
                       required
                       placeholder="••••••••"
                       class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('password') border-rose-300 bg-rose-50/50 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all placeholder:text-slate-400">
                @error('password')
                    <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            {{-- Remember Me --}}
            <div class="flex items-center justify-between text-xs pt-0.5">
                <label class="flex items-center gap-2 text-slate-600 cursor-pointer hover:text-slate-900 transition-colors">
                    <input type="checkbox" name="remember" value="1" class="w-4 h-4 rounded-md border-slate-300 text-blue-600 focus:ring-blue-500">
                    <span>Ingat sesi saya</span>
                </label>
            </div>

            {{-- Submit Button --}}
            <div class="pt-2">
                <button type="submit"
                        class="w-full py-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-md shadow-blue-500/20 active:scale-95 transition-all flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                    <span>Masuk ke Akun</span>
                </button>
            </div>
        </form>

        {{-- Footer / Register Link --}}
        <div class="pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
            <p>
                Belum memiliki akun?
                <a href="{{ route('register') }}" class="font-bold text-blue-600 hover:text-blue-700 hover:underline ml-1">
                    Daftar Akun Baru &rarr;
                </a>
            </p>
        </div>

    </div>

</div>
@endsection
