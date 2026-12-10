@extends('layouts.app')

@section('title', 'Masuk ke Akun — SIMAGANG')

@section('content')
<div class="max-w-md mx-auto px-4 sm:px-6 pt-10 pb-16 space-y-5">

    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
        <a href="{{ route('companies.index') }}" class="hover:text-indigo-600 transition-colors inline-flex items-center gap-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Radar Kuota</span>
        </a>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
            <span class="w-1.5 h-1.5 rounded-full bg-indigo-600"></span>
            <span>Portal Autentikasi</span>
        </span>
    </div>

    <div class="bg-white rounded-2xl p-7 sm:p-9 border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-6">

        <div class="space-y-1.5 text-center">
            <div class="w-11 h-11 rounded-xl bg-indigo-600 text-white flex items-center justify-center mx-auto shadow-xs ring-1 ring-indigo-600/20">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                </svg>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug pt-1">Selamat Datang</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">
                Masuk menggunakan <strong class="font-semibold text-slate-700">Username</strong>, <strong class="font-semibold text-slate-700">Email</strong>, <strong class="font-semibold text-slate-700">NIM</strong>, atau <strong class="font-semibold text-slate-700">NIP</strong>
            </p>
        </div>

        <form action="{{ route('login') }}" method="POST" class="space-y-4">
            @csrf

            <div class="space-y-1.5">
                <label for="login" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    Username / Email / NIM / NIP <span class="text-rose-500">*</span>
                </label>
                <input type="text"
                       id="login"
                       name="login"
                       value="{{ old('login') }}"
                       required
                       autofocus
                       placeholder="Masukkan username, email, NIM, atau NIP"
                       class="w-full h-10 text-sm bg-slate-50/70 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 border @error('login') border-rose-300 bg-rose-50/40 @else border-slate-200 @enderror focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all placeholder:text-slate-400">
                @error('login')
                    <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="password" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    Kata Sandi <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input type="password"
                           id="password"
                           name="password"
                           required
                           placeholder="Masukkan kata sandi"
                           class="w-full h-10 text-sm bg-slate-50/70 focus:bg-white text-slate-900 rounded-xl pl-4 pr-11 py-2.5 border @error('password') border-rose-300 bg-rose-50/40 @else border-slate-200 @enderror focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all placeholder:text-slate-400">
                    <button type="button" onclick="const i = document.getElementById('password'); i.type = i.type === 'password' ? 'text' : 'password';"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600" title="Lihat/Sembunyikan Kata Sandi">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </button>
                </div>
                @error('password')
                    <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between text-xs pt-0.5">
                <label class="flex items-center gap-2 text-slate-600 cursor-pointer hover:text-slate-900">
                    <input type="checkbox" name="remember" value="1" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500/30">
                    <span>Ingat sesi saya</span>
                </label>
                <a href="{{ route('password.request') }}" class="text-indigo-600 hover:text-indigo-700 font-semibold whitespace-nowrap">Lupa kata sandi?</a>
            </div>

            <button type="submit"
                    class="w-full h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all whitespace-nowrap shrink-0">
                Masuk ke Akun
            </button>
        </form>

        @if(app()->environment('local', 'testing'))
            <div class="pt-5 border-t border-slate-100 space-y-3">
                <div class="flex items-center justify-between text-[11px]">
                    <span class="font-semibold text-slate-600">Pilih Akun Demo (1-Click Auto Fill):</span>
                    <span class="text-slate-400">Kata sandi: <code class="bg-slate-100 text-slate-700 px-1.5 py-0.5 rounded font-mono">password</code></span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs">
                    <button type="button" onclick="fillLogin('mhs_alpha1', 'password')" class="px-3 py-2 text-left rounded-xl bg-slate-50/70 border border-slate-200/80 hover:border-indigo-300 hover:bg-indigo-50/50 transition-all flex flex-col justify-between gap-0.5 min-w-0">
                        <span class="font-semibold text-slate-800 block truncate">Mahasiswa</span>
                        <span class="text-[11px] text-slate-500 font-mono truncate">mhs_alpha1</span>
                    </button>
                    <button type="button" onclick="fillLogin('koordinator', 'password')" class="px-3 py-2 text-left rounded-xl bg-slate-50/70 border border-slate-200/80 hover:border-indigo-300 hover:bg-indigo-50/50 transition-all flex flex-col justify-between gap-0.5 min-w-0">
                        <span class="font-semibold text-slate-800 block truncate">Koordinator</span>
                        <span class="text-[11px] text-slate-500 font-mono truncate">koordinator</span>
                    </button>
                    <button type="button" onclick="fillLogin('kaprodi', 'password')" class="px-3 py-2 text-left rounded-xl bg-slate-50/70 border border-slate-200/80 hover:border-indigo-300 hover:bg-indigo-50/50 transition-all flex flex-col justify-between gap-0.5 min-w-0">
                        <span class="font-semibold text-slate-800 block truncate">Kaprodi</span>
                        <span class="text-[11px] text-slate-500 font-mono truncate">kaprodi</span>
                    </button>
                    <button type="button" onclick="fillLogin('tu', 'password')" class="px-3 py-2 text-left rounded-xl bg-slate-50/70 border border-slate-200/80 hover:border-indigo-300 hover:bg-indigo-50/50 transition-all flex flex-col justify-between gap-0.5 min-w-0">
                        <span class="font-semibold text-slate-800 block truncate">Tata Usaha</span>
                        <span class="text-[11px] text-slate-500 font-mono truncate">tu</span>
                    </button>
                    <button type="button" onclick="fillLogin('cdc', 'password')" class="px-3 py-2 text-left rounded-xl bg-slate-50/70 border border-slate-200/80 hover:border-indigo-300 hover:bg-indigo-50/50 transition-all flex flex-col justify-between gap-0.5 min-w-0">
                        <span class="font-semibold text-slate-800 block truncate">Admin CDC</span>
                        <span class="text-[11px] text-slate-500 font-mono truncate">cdc</span>
                    </button>
                    <button type="button" onclick="fillLogin('dpl1', 'password')" class="px-3 py-2 text-left rounded-xl bg-slate-50/70 border border-slate-200/80 hover:border-indigo-300 hover:bg-indigo-50/50 transition-all flex flex-col justify-between gap-0.5 min-w-0">
                        <span class="font-semibold text-slate-800 block truncate">Dosen (DPL)</span>
                        <span class="text-[11px] text-slate-500 font-mono truncate">dpl1</span>
                    </button>
                    <button type="button" onclick="fillLogin('mentor1', 'password')" class="col-span-2 sm:col-span-3 px-3 py-2 text-left rounded-xl bg-slate-50/70 border border-slate-200/80 hover:border-indigo-300 hover:bg-indigo-50/50 transition-all flex items-center justify-between gap-2 min-w-0">
                        <span class="font-semibold text-slate-800 truncate min-w-0">Mentor Industri (PT Telkom)</span>
                        <span class="text-[11px] text-slate-500 font-mono shrink-0">mentor1</span>
                    </button>
                </div>
            </div>
        @endif

        <div class="pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
            Belum memiliki akun mahasiswa?
            <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-700 ml-1 inline-flex items-center gap-1">
                <span>Daftar Akun Baru</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </a>
        </div>

    </div>

</div>

<script>
window.addEventListener('pageshow', function(event) {
    if (event.persisted) window.location.reload();
});
</script>
@if(app()->environment('local', 'testing'))
<script>
function fillLogin(user, pass) {
    const loginInput = document.getElementById('login');
    const passInput = document.getElementById('password');
    if (loginInput && passInput) {
        loginInput.value = user;
        passInput.value = pass;
    }
}
</script>
@endif
@endsection
