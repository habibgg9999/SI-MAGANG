@extends('layouts.app')

@section('title', 'Profil Pengguna — SIMAGANG')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-7 pb-12 space-y-7">

    {{-- Breadcrumbs --}}
    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500">
        <a href="{{ route('dashboard') }}" class="hover:text-blue-600 transition-colors inline-flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Dashboard</span>
        </a>
        <svg class="w-3.5 h-3.5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
        <span class="text-slate-800 font-bold">Profil Akun</span>
    </nav>

    {{-- Profile Hero Bento Card --}}
    <div class="bg-white rounded-3xl p-6 sm:p-9 border border-slate-200/80 shadow-[0_4px_25px_-4px_rgba(15,23,42,0.05)] space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 pb-6 border-b border-slate-100">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center font-extrabold text-2xl shadow-md shadow-blue-500/20 shrink-0">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                            {{ $user->name }}
                        </h1>
                        @if($user->isKoordinator())
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold uppercase bg-amber-50 text-amber-800 border border-amber-200/80">
                                🏛️ Koordinator Magang / Admin
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-extrabold uppercase bg-blue-50 text-blue-700 border border-blue-200/80">
                                🎓 Mahasiswa
                            </span>
                        @endif
                    </div>
                    <p class="text-xs sm:text-sm text-slate-500">
                        Username: <strong class="text-slate-800 font-mono">{{ $user->username ?? '-' }}</strong> &bull; {{ $user->email }}
                    </p>
                </div>
            </div>

            {{-- Logout Button --}}
            <div class="shrink-0">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl border border-rose-200 text-rose-600 hover:bg-rose-50 font-bold text-xs transition-all shadow-2xs active:scale-95 inline-flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Keluar / Logout</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Bento Stats Info --}}
        @if($user->isMahasiswa())
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                <span class="text-xs text-slate-500 font-semibold">Username Login</span>
                <p class="text-base font-extrabold text-slate-900 mt-0.5 font-mono">{{ $user->username ?? '-' }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                <span class="text-xs text-slate-500 font-semibold">NIM</span>
                <p class="text-base font-extrabold text-slate-900 mt-0.5 font-mono">{{ $user->nim ?? '-' }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 col-span-2">
                <span class="text-xs text-slate-500 font-semibold">Program Studi / Angkatan</span>
                <p class="text-sm font-extrabold text-slate-900 mt-0.5">{{ $user->prodi ?? 'Teknik Informatika' }} &bull; {{ $user->angkatan ?? '-' }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-indigo-50/70 border border-indigo-200/80">
                <span class="text-xs text-indigo-700 font-semibold">Semester</span>
                <p class="text-xl font-black text-indigo-900 mt-0.5">{{ $user->semester ?? '-' }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-blue-50/70 border border-blue-200/80">
                <span class="text-xs text-blue-700 font-semibold">SKS Kumulatif</span>
                <p class="text-xl font-black text-blue-900 mt-0.5">{{ $user->sks_lulus ?? '-' }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200/80">
                <span class="text-xs text-emerald-700 font-semibold">IPK</span>
                <p class="text-xl font-black text-emerald-900 mt-0.5">{{ $user->ipk !== null ? number_format((float)$user->ipk, 2) : '-' }}</p>
            </div>
            <div class="p-4 rounded-2xl {{ $user->isEligibleForInternship() ? 'bg-green-50/70 border-green-200/80' : 'bg-amber-50/70 border-amber-200/80' }} border">
                <span class="text-xs {{ $user->isEligibleForInternship() ? 'text-green-700' : 'text-amber-700' }} font-semibold">Kelayakan Magang</span>
                <p class="text-sm font-extrabold {{ $user->isEligibleForInternship() ? 'text-green-900' : 'text-amber-900' }} mt-0.5">
                    {{ $user->isEligibleForInternship() ? '✅ Memenuhi Syarat' : '⚠️ Belum Terpenuhi' }}
                </p>
            </div>
        </div>
        @else
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                <span class="text-xs text-slate-500 font-semibold">Username Login</span>
                <p class="text-base font-extrabold text-slate-900 mt-0.5 font-mono">{{ $user->username ?? '-' }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                <span class="text-xs text-slate-500 font-semibold">Jabatan / Unit Kerja</span>
                <p class="text-base font-extrabold text-slate-900 mt-0.5">{{ $user->jabatan ?? 'Koordinator Magang' }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200/80">
                <span class="text-xs text-amber-800 font-semibold">Akses Administrator</span>
                <p class="text-base font-extrabold text-amber-900 mt-0.5">Penuh (/admin)</p>
            </div>
        </div>
        @endif
    </div>

    {{-- Update Profile Form Bento Card --}}
    <div class="bg-white rounded-3xl p-6 sm:p-9 border border-slate-200/80 shadow-[0_4px_25px_-4px_rgba(15,23,42,0.05)] space-y-6">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-lg font-black text-slate-900">Perbarui Informasi Akun</h2>
            <p class="text-xs text-slate-500 mt-0.5">Perubahan nomor WhatsApp akan otomatis terhubung ke integrasi forum dan koordinasi kelompok.</p>
        </div>

        <form action="{{ route('profile.update') }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Nama --}}
                <div class="space-y-1.5">
                    <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name', $user->name) }}"
                           required
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('name') border-rose-300 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                    @error('name')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- No WhatsApp --}}
                <div class="space-y-1.5">
                    <label for="phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Nomor WhatsApp Aktif
                    </label>
                    <input type="text"
                           id="phone"
                           name="phone"
                           value="{{ old('phone', $user->phone) }}"
                           placeholder="Contoh: 081234567890"
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('phone') border-rose-300 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                    @error('phone')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if($user->isMahasiswa())
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Prodi --}}
                    <div class="space-y-1.5">
                        <label for="prodi" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Program Studi <span class="text-rose-500">*</span>
                        </label>
                        <select id="prodi" name="prodi"
                                class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('prodi') border-rose-300 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                            @foreach(['Teknik Informatika','Sistem Informasi','Sains Data','Ilmu Komputer','Teknik Komputer','Rekayasa Perangkat Lunak','Teknologi Informasi','Teknik Elektro','Teknik Mesin','Matematika','Statistika','Manajemen Bisnis'] as $p)
                                <option value="{{ $p }}" {{ old('prodi', $user->prodi) === $p ? 'selected' : '' }}>{{ $p }}</option>
                            @endforeach
                        </select>
                        @error('prodi')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Angkatan --}}
                    <div class="space-y-1.5">
                        <label for="angkatan" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Tahun Angkatan <span class="text-rose-500">*</span>
                        </label>
                        <select id="angkatan" name="angkatan"
                                class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('angkatan') border-rose-300 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                            @for($y = 2026; $y >= 2018; $y--)
                                <option value="{{ $y }}" {{ old('angkatan', $user->angkatan) == $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                        @error('angkatan')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Academic Metrics --}}
                <div class="rounded-2xl bg-blue-50/50 border border-blue-200/70 p-4 space-y-3">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-base">📊</span>
                        <p class="text-xs font-extrabold text-blue-800 uppercase tracking-wider">Data Akademik</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="space-y-1.5">
                            <label for="semester" class="block text-xs font-semibold text-slate-700">Semester Berjalan</label>
                            <select id="semester" name="semester"
                                    class="w-full text-sm bg-white text-slate-900 rounded-xl px-3 py-2.5 border @error('semester') border-rose-300 @else border-blue-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                                <option value="">-- Pilih --</option>
                                @for($s = 1; $s <= 14; $s++)
                                    <option value="{{ $s }}" {{ old('semester', $user->semester) == $s ? 'selected' : '' }}>Semester {{ $s }}</option>
                                @endfor
                            </select>
                            @error('semester')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="sks_lulus" class="block text-xs font-semibold text-slate-700">SKS Kumulatif</label>
                            <input type="number" id="sks_lulus" name="sks_lulus"
                                   value="{{ old('sks_lulus', $user->sks_lulus) }}"
                                   min="0" max="160" placeholder="Contoh: 85"
                                   class="w-full text-sm bg-white text-slate-900 rounded-xl px-3 py-2.5 border @error('sks_lulus') border-rose-300 @else border-blue-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                            @error('sks_lulus')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="ipk" class="block text-xs font-semibold text-slate-700">IPK Terakhir</label>
                            <input type="number" id="ipk" name="ipk"
                                   value="{{ old('ipk', $user->ipk) }}"
                                   min="0.00" max="4.00" step="0.01" placeholder="Contoh: 3.52"
                                   class="w-full text-sm bg-white text-slate-900 rounded-xl px-3 py-2.5 border @error('ipk') border-rose-300 @else border-blue-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                            @error('ipk')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            @else
                <div class="space-y-1.5">
                    <label for="jabatan" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Jabatan / Unit Kerja <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           id="jabatan"
                           name="jabatan"
                           value="{{ old('jabatan', $user->jabatan ?? $user->prodi) }}"
                           required
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('jabatan') border-rose-300 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                    @error('jabatan')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            {{-- Ganti Password (Opsional) --}}
            <div class="pt-3 border-t border-slate-100 space-y-3">
                <span class="text-xs font-bold text-slate-700 block">Ubah Kata Sandi (Kosongkan jika tidak ingin mengubah)</span>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="password" class="block text-xs font-semibold text-slate-600">Kata Sandi Baru</label>
                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="Minimal 6 karakter"
                               class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('password') border-rose-300 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                        @error('password')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="space-y-1.5">
                        <label for="password_confirmation" class="block text-xs font-semibold text-slate-600">Konfirmasi Kata Sandi Baru</label>
                        <input type="password"
                               id="password_confirmation"
                               name="password_confirmation"
                               placeholder="Ulangi kata sandi baru"
                               class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                    </div>
                </div>
            </div>

            {{-- Action Submit --}}
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <button type="submit"
                        class="px-7 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 active:scale-95 transition-all inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Simpan Perubahan Profil</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
