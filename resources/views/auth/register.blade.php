@extends('layouts.app')

@section('title', 'Pendaftaran Akun — SIMAGANG')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 pt-8 pb-16 space-y-6">

    <div class="flex items-center justify-between text-xs font-semibold text-slate-500">
        <a href="{{ route('login') }}" class="hover:text-indigo-600 transition-colors inline-flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Halaman Masuk</span>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-7 sm:p-9 space-y-6">

        <div class="border-b border-slate-100 pb-5">
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600">Registrasi Mahasiswa</span>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-1">Buat Akun Baru</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Lengkapi identitas akademik dan kredensial untuk mengakses layanan magang SI-MAGANG.
            </p>
        </div>

        {{-- SOP Banner --}}
        <div class="rounded-xl bg-amber-50/80 border border-amber-200 px-4 py-3 text-xs text-amber-800 leading-relaxed">
            <strong class="block uppercase tracking-wider text-[11px] text-amber-900 mb-0.5">Syarat Kelayakan Magang (SOP)</strong>
            Mahasiswa aktif minimal <strong>Semester 5</strong> sesuai ketentuan Program Studi. Data ini divalidasi saat pengajuan magang.
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>&bull; {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('register') }}" method="POST" class="space-y-6" id="registerForm">
            @csrf
            <input type="hidden" name="role" value="mahasiswa">

            {{-- Identitas --}}
            <div class="space-y-4">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">1. Identitas Mahasiswa</h2>

                <div class="space-y-1.5">
                    <label for="name_mhs" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="name_mhs" name="name" value="{{ old('name') }}" required
                           placeholder="Nama lengkap sesuai data akademik"
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 border @error('name') border-rose-300 @else border-slate-300 @enderror focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none">
                    @error('name') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="nim" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">NIM</label>
                        <input type="text" id="nim" name="nim" value="{{ old('nim') }}" placeholder="Contoh: 22.11.4821"
                               class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 border border-slate-300 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none">
                    </div>

                    <div class="space-y-1.5">
                        <label for="prodi" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Program Studi</label>
                        <select id="prodi" name="prodi"
                                class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 border border-slate-300 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none">
                            <option value="">-- Pilih Prodi --</option>
                            @foreach([
                                'Sarjana Terapan Teknik Informatika',
                                'Sarjana Terapan Teknologi Rekayasa Komputer Jaringan',
                                'Sarjana Terapan Teknologi Rekayasa Multimedia',
                                'Sarjana Terapan Teknologi Rekayasa Perangkat Lunak',
                            ] as $prodi)
                                <option value="{{ $prodi }}" {{ old('prodi') === $prodi ? 'selected' : '' }}>{{ $prodi }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="angkatan" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Angkatan</label>
                        <select id="angkatan" name="angkatan"
                                class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 border border-slate-300 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none">
                            <option value="">-- Pilih Angkatan --</option>
                            @for($y = date('Y'); $y >= 2019; $y--)
                                <option value="{{ $y }}" {{ old('angkatan') == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label for="phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">No. WhatsApp Aktif</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone') }}" placeholder="Contoh: 081234567890"
                               class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 border border-slate-300 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none">
                    </div>
                </div>
            </div>

            {{-- Data Akademik --}}
            <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-extrabold text-slate-700 uppercase tracking-wider">2. Data Akademik</p>
                    <span class="text-[11px] text-slate-400">Opsional (dapat dilengkapi di profil)</span>
                </div>
                <div class="space-y-1">
                    <label for="semester" class="block text-xs font-semibold text-slate-600">Semester</label>
                    <select id="semester" name="semester" class="w-full text-sm bg-white rounded-xl px-3 py-2 border border-slate-300">
                        <option value="">-- Pilih Semester --</option>
                        @for($s = 1; $s <= 14; $s++)
                            <option value="{{ $s }}" {{ old('semester') == $s ? 'selected' : '' }}>Semester {{ $s }}</option>
                        @endfor
                    </select>
                </div>
            </div>

            {{-- Kredensial --}}
            <div class="space-y-4">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">3. Kredensial Akun</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="username_mhs" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Username Login</label>
                        <input type="text" id="username_mhs" name="username" value="{{ old('username') }}" placeholder="Contoh: ahmad_fauzi"
                               class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 border @error('username') border-rose-300 @else border-slate-300 @enderror focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none">
                        @error('username') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="email_mhs" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Alamat Email <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" id="email_mhs" name="email" value="{{ old('email') }}" required placeholder="nama@kampus.ac.id"
                               class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 border @error('email') border-rose-300 @else border-slate-300 @enderror focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none">
                        @error('email') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="password_mhs" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Kata Sandi <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="password" id="password_mhs" name="password" required placeholder="Minimal 6 karakter"
                                   class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl pl-4 pr-11 py-2.5 border @error('password') border-rose-300 @else border-slate-300 @enderror focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none">
                            <button type="button" onclick="const i = document.getElementById('password_mhs'); i.type = i.type === 'password' ? 'text' : 'password';"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600" title="Lihat/Sembunyikan Kata Sandi">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </button>
                        </div>
                        @error('password') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="password_confirmation_mhs" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Konfirmasi Kata Sandi <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="password" id="password_confirmation_mhs" name="password_confirmation" required placeholder="Ulangi kata sandi"
                                   class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl pl-4 pr-11 py-2.5 border border-slate-300 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 focus:outline-none">
                            <button type="button" onclick="const i = document.getElementById('password_confirmation_mhs'); i.type = i.type === 'password' ? 'text' : 'password';"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600" title="Lihat/Sembunyikan Kata Sandi">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit"
                    class="w-full py-3 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white font-bold text-sm shadow-sm transition-all">
                Daftarkan Akun Mahasiswa
            </button>

            <p class="text-center text-xs text-slate-500 pt-2 border-t border-slate-100">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-bold text-indigo-600 hover:underline">Masuk sekarang &rarr;</a>
            </p>
        </form>
    </div>
</div>
@endsection
