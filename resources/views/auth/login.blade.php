@extends('layouts.app')

@section('title', 'Masuk ke Akun — SIMAGANG')

@section('content')
<div class="max-w-md mx-auto px-4 sm:px-6 pt-10 pb-16 space-y-5">

    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
        <a href="{{ route('companies.index') }}" class="hover:text-indigo-600 transition-colors inline-flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Radar Kuota</span>
        </a>
        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80">
            Portal Autentikasi
        </span>
    </div>

    <div class="bg-white rounded-2xl p-7 sm:p-9 border border-slate-200/80 shadow-sm space-y-6">

        <div class="space-y-1.5 text-center">
            <div class="w-11 h-11 rounded-xl bg-[#4338ca] text-white flex items-center justify-center mx-auto shadow-sm">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                </svg>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight pt-1">Selamat Datang</h1>
            <p class="text-xs sm:text-sm text-slate-500">
                Masuk menggunakan <strong>Username</strong>, <strong>Email</strong>, <strong>NIM</strong>, atau <strong>NIP</strong>
            </p>
        </div>

        <form action="{{ route('login') }}" method="POST" class="space-y-4">
            @csrf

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
                       placeholder="Masukkan username, email, NIM, atau NIP"
                       class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 border @error('login') border-rose-300 bg-rose-50/50 @else border-slate-300 @enderror focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none transition-all placeholder:text-slate-400">
                @error('login')
                    <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-1.5">
                <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                    Kata Sandi <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <input type="password"
                           id="password"
                           name="password"
                           required
                           placeholder="••••••••"
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl pl-4 pr-11 py-2.5 border @error('password') border-rose-300 bg-rose-50/50 @else border-slate-300 @enderror focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none transition-all placeholder:text-slate-400">
                    <button type="button" onclick="const i = document.getElementById('password'); i.type = i.type === 'password' ? 'text' : 'password';"
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600" title="Lihat/Sembunyikan Kata Sandi">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </button>
                </div>
                @error('password')
                    <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-between text-xs pt-0.5">
                <label class="flex items-center gap-2 text-slate-600 cursor-pointer hover:text-slate-900">
                    <input type="checkbox" name="remember" value="1" class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>Ingat sesi saya</span>
                </label>
                <a href="{{ route('password.request') }}" class="text-indigo-600 hover:underline font-semibold">Lupa password?</a>
            </div>

            <button type="submit"
                    class="w-full py-3 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white font-bold text-sm shadow-sm transition-all">
                Masuk ke Akun
            </button>
        </form>

        @if(app()->environment('local', 'testing'))
            <div class="pt-4 border-t border-slate-100 space-y-2.5">
                <div class="flex items-center justify-between text-[11px]">
                    <span class="font-bold text-slate-600">Pilih Akun Demo (1-Click Auto Fill):</span>
                    <span class="text-slate-400">Password: <code class="bg-slate-100 text-slate-700 px-1.5 py-0.5 rounded font-mono">password</code></span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-[11px]">
                    <button type="button" onclick="fillLogin('mhs_alpha1', 'password')" class="px-2.5 py-1.5 text-left rounded-lg border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition">
                        <span class="font-bold text-slate-800 block">Mahasiswa</span>
                        <span class="text-[10px] text-slate-400 font-mono">mhs_alpha1</span>
                    </button>
                    <button type="button" onclick="fillLogin('koordinator', 'password')" class="px-2.5 py-1.5 text-left rounded-lg border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition">
                        <span class="font-bold text-slate-800 block">Koordinator</span>
                        <span class="text-[10px] text-slate-400 font-mono">koordinator</span>
                    </button>
                    <button type="button" onclick="fillLogin('kaprodi', 'password')" class="px-2.5 py-1.5 text-left rounded-lg border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition">
                        <span class="font-bold text-slate-800 block">Kaprodi</span>
                        <span class="text-[10px] text-slate-400 font-mono">kaprodi</span>
                    </button>
                    <button type="button" onclick="fillLogin('tu', 'password')" class="px-2.5 py-1.5 text-left rounded-lg border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition">
                        <span class="font-bold text-slate-800 block">Tata Usaha</span>
                        <span class="text-[10px] text-slate-400 font-mono">tu</span>
                    </button>
                    <button type="button" onclick="fillLogin('cdc', 'password')" class="px-2.5 py-1.5 text-left rounded-lg border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition">
                        <span class="font-bold text-slate-800 block">Admin CDC</span>
                        <span class="text-[10px] text-slate-400 font-mono">cdc</span>
                    </button>
                    <button type="button" onclick="fillLogin('dpl1', 'password')" class="px-2.5 py-1.5 text-left rounded-lg border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition">
                        <span class="font-bold text-slate-800 block">Dosen (DPL)</span>
                        <span class="text-[10px] text-slate-400 font-mono">dpl1</span>
                    </button>
                    <button type="button" onclick="fillLogin('mentor1', 'password')" class="col-span-2 sm:col-span-3 px-2.5 py-1.5 text-left rounded-lg border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/50 transition flex items-center justify-between">
                        <span class="font-bold text-slate-800">Mentor Industri (PT Telkom)</span>
                        <span class="text-[10px] text-slate-400 font-mono">mentor1</span>
                    </button>
                </div>
            </div>
        @endif

        <div class="pt-4 border-t border-slate-100 text-center text-xs text-slate-500">
            Belum memiliki akun mahasiswa?
            <a href="{{ route('register') }}" class="font-bold text-indigo-600 hover:underline ml-1">
                Daftar Akun Baru &rarr;
            </a>
        </div>

    </div>

</div>

<script>
window.addEventListener('pageshow', function(event) {
    if (event.persisted) window.location.reload();
});
function fillLogin(user, pass) {
    const loginInput = document.getElementById('login');
    const passInput = document.getElementById('password');
    if (loginInput && passInput) {
        loginInput.value = user;
        passInput.value = pass;
    }
}
</script>
@endsection
