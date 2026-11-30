@extends('layouts.app')

@section('title', 'Pendaftaran Akun — SIMAGANG')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-16">

    {{-- Header --}}
    <div class="text-center mb-8 space-y-2">
        <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center mx-auto shadow-lg shadow-blue-500/20 mb-4">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
            </svg>
        </div>
        <h1 class="text-3xl font-black text-slate-900 tracking-tight">Buat Akun Baru</h1>
        <p class="text-sm text-slate-500">Pilih peran untuk memulai koordinasi magang mahasiswa secara resmi</p>
    </div>

    {{-- Errors Global --}}
    @if ($errors->any())
        <div class="mb-5 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-sm text-rose-700 space-y-1">
            @foreach ($errors->all() as $error)
                <p class="flex items-start gap-2"><span class="mt-0.5">⚠️</span> {{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('register') }}" method="POST" class="space-y-5" id="registerForm">
        @csrf

        {{-- Role Switcher --}}
        <div class="space-y-2">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                DAFTAR SEBAGAI PERAN <span class="text-rose-500">*</span>
            </label>
            <div class="grid grid-cols-2 gap-3">
                {{-- Mahasiswa Card --}}
                <label id="label-mahasiswa"
                       class="role-card cursor-pointer rounded-2xl border-2 border-blue-500 bg-blue-50/60 p-4 transition-all">
                    <input type="radio" name="role" value="mahasiswa" class="sr-only" id="role-mahasiswa"
                           {{ old('role', 'mahasiswa') === 'mahasiswa' ? 'checked' : '' }}>
                    <div class="flex items-start gap-3">
                        <span class="text-2xl mt-0.5">🎓</span>
                        <div>
                            <p class="font-extrabold text-sm text-slate-900">Mahasiswa</p>
                            <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">Buat kelompok, eksplor radar instansi, dan ajukan magang.</p>
                        </div>
                    </div>
                </label>

                {{-- Koordinator Card --}}
                <label id="label-koordinator"
                       class="role-card cursor-pointer rounded-2xl border-2 border-slate-200 bg-white p-4 transition-all">
                    <input type="radio" name="role" value="koordinator" class="sr-only" id="role-koordinator"
                           {{ old('role') === 'koordinator' ? 'checked' : '' }}>
                    <div class="flex items-start gap-3">
                        <span class="text-2xl mt-0.5">🏛️</span>
                        <div>
                            <p class="font-extrabold text-sm text-slate-900">Koordinator / Admin</p>
                            <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">Kelola kuota mitra, review usulan instansi, dan validasi permohonan.</p>
                        </div>
                    </div>
                </label>
            </div>
        </div>

        {{-- SOP Banner (Mahasiswa Only) --}}
        <div id="sop-banner" class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 flex items-start gap-3 text-sm">
            <span class="text-lg mt-0.5">📋</span>
            <div>
                <p class="font-bold text-amber-800 text-xs uppercase tracking-wider mb-0.5">Syarat Kelayakan Magang (SOP)</p>
                <p class="text-amber-700 text-xs leading-relaxed">Mahasiswa aktif minimal <strong>Semester 5</strong> dengan capaian <strong>≥ 80 SKS</strong> kumulatif. Data ini divalidasi saat pengajuan kelompok.</p>
            </div>
        </div>

        {{-- ======== SECTION MAHASISWA ======== --}}
        <div id="section-mahasiswa" class="space-y-4">

            {{-- Nama Lengkap --}}
            <div class="space-y-1.5">
                <label for="name_mhs" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                    Nama Lengkap <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="name_mhs" name="name"
                       value="{{ old('name') }}"
                       placeholder="Nama lengkap beserta gelar (jika ada)"
                       class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('name') border-rose-300 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                @error('name')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- NIM + Prodi --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="nim" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        NIM <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="nim" name="nim"
                           value="{{ old('nim') }}"
                           placeholder="Contoh: 22.11.4821"
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('nim') border-rose-300 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                    @error('nim')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="prodi" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Program Studi <span class="text-rose-500">*</span>
                    </label>
                    <select id="prodi" name="prodi"
                            class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('prodi') border-rose-300 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                        <option value="">-- Pilih Prodi --</option>
                        @foreach(['Teknik Informatika','Sistem Informasi','Sains Data','Ilmu Komputer','Teknik Komputer','Rekayasa Perangkat Lunak','Teknologi Informasi','Teknik Elektro','Teknik Mesin','Matematika','Statistika','Manajemen Bisnis'] as $prodi)
                            <option value="{{ $prodi }}" {{ old('prodi') === $prodi ? 'selected' : '' }}>{{ $prodi }}</option>
                        @endforeach
                    </select>
                    @error('prodi')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Angkatan + Semester --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="angkatan" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Tahun Angkatan <span class="text-rose-500">*</span>
                    </label>
                    <select id="angkatan" name="angkatan"
                            class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('angkatan') border-rose-300 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                        <option value="">-- Pilih Angkatan --</option>
                        @for($y = 2026; $y >= 2018; $y--)
                            <option value="{{ $y }}" {{ old('angkatan') == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                    @error('angkatan')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        No. WhatsApp Aktif
                    </label>
                    <input type="text" id="phone" name="phone"
                           value="{{ old('phone') }}"
                           placeholder="Contoh: 081234567890"
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('phone') border-rose-300 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                    @error('phone')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Academic Bento Card --}}
            <div class="rounded-2xl bg-blue-50/50 border border-blue-200/70 p-4 space-y-3">
                <div class="flex items-center gap-2 mb-1">
                    <span class="text-base">📊</span>
                    <p class="text-xs font-extrabold text-blue-800 uppercase tracking-wider">Data Akademik</p>
                    <span class="text-xs text-blue-500 font-medium">(opsional, bisa diisi nanti di profil)</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="space-y-1.5">
                        <label for="semester" class="block text-xs font-semibold text-slate-700">
                            Semester Berjalan
                        </label>
                        <select id="semester" name="semester"
                                class="w-full text-sm bg-white text-slate-900 rounded-xl px-3 py-2.5 border @error('semester') border-rose-300 @else border-blue-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                            <option value="">-- Sem --</option>
                            @for($s = 1; $s <= 14; $s++)
                                <option value="{{ $s }}" {{ old('semester') == $s ? 'selected' : '' }}>Semester {{ $s }}</option>
                            @endfor
                        </select>
                        @error('semester')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="sks_lulus" class="block text-xs font-semibold text-slate-700">
                            SKS Kumulatif
                        </label>
                        <input type="number" id="sks_lulus" name="sks_lulus"
                               value="{{ old('sks_lulus') }}"
                               min="0" max="160" placeholder="Contoh: 85"
                               class="w-full text-sm bg-white text-slate-900 rounded-xl px-3 py-2.5 border @error('sks_lulus') border-rose-300 @else border-blue-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                        @error('sks_lulus')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="ipk" class="block text-xs font-semibold text-slate-700">
                            IPK Terakhir
                        </label>
                        <input type="number" id="ipk" name="ipk"
                               value="{{ old('ipk') }}"
                               min="0.00" max="4.00" step="0.01" placeholder="Contoh: 3.52"
                               class="w-full text-sm bg-white text-slate-900 rounded-xl px-3 py-2.5 border @error('ipk') border-rose-300 @else border-blue-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                        @error('ipk')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Username + Email --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="username_mhs" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Username Login <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="username_mhs" name="username"
                           value="{{ old('username') }}"
                           placeholder="Contoh: budi, dimas, desco, andi..."
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('username') border-rose-300 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                    <p class="text-xs text-slate-400">Bisa digunakan langsung untuk masuk bersama kata sandi.</p>
                    @error('username')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="email_mhs" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Alamat Email <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" id="email_mhs" name="email"
                           value="{{ old('email') }}"
                           placeholder="nama@kampus.ac.id"
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('email') border-rose-300 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                    @error('email')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Password --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="password_mhs" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Kata Sandi <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" id="password_mhs" name="password"
                           placeholder="Minimal 6 karakter"
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border @error('password') border-rose-300 @else border-slate-200 @enderror focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                    @error('password')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="password_confirmation_mhs" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Konfirmasi Kata Sandi <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" id="password_confirmation_mhs" name="password_confirmation"
                           placeholder="Ulangi kata sandi"
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                </div>
            </div>
        </div>
        {{-- ======== END SECTION MAHASISWA ======== --}}

        {{-- ======== SECTION KOORDINATOR ======== --}}
        <div id="section-koordinator" class="space-y-4 hidden">

            {{-- Nama --}}
            <div class="space-y-1.5">
                <label for="name_kor" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                    Nama Lengkap <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="name_kor" name="_kor_name" disabled
                       placeholder="Dr. Ir. Contoh Nama, M.Kom."
                       class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
            </div>

            {{-- Username + Email --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="username_kor" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Username Login <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="username_kor" name="_kor_username" disabled
                           placeholder="Contoh: koordinator1"
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                </div>

                <div class="space-y-1.5">
                    <label for="email_kor" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Email Institusi <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" id="email_kor" name="_kor_email" disabled
                           placeholder="koordinator@simagang.ac.id"
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                </div>
            </div>

            {{-- Password --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="password_kor" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Kata Sandi <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" id="password_kor" name="_kor_password" disabled
                           placeholder="Minimal 6 karakter"
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                </div>

                <div class="space-y-1.5">
                    <label for="password_confirmation_kor" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Konfirmasi Kata Sandi <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" id="password_confirmation_kor" name="_kor_password_confirmation" disabled
                           placeholder="Ulangi kata sandi"
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                </div>
            </div>

            {{-- NIP + Jabatan (Opsional) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label for="nip_kor" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider">
                        NIP <span class="text-slate-400 font-normal">(opsional)</span>
                    </label>
                    <input type="text" id="nip_kor" name="_kor_nip" disabled
                           placeholder="Nomor Induk Pegawai"
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                </div>

                <div class="space-y-1.5">
                    <label for="jabatan_kor" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider">
                        Jabatan <span class="text-slate-400 font-normal">(opsional)</span>
                    </label>
                    <input type="text" id="jabatan_kor" name="_kor_jabatan" disabled
                           placeholder="Koordinator Magang"
                           class="w-full text-sm bg-slate-50 focus:bg-white text-slate-900 rounded-xl px-4 py-3 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-100 focus:outline-hidden transition-all">
                </div>
            </div>

            {{-- Info box koordinator --}}
            <div class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 flex items-start gap-3">
                <span class="text-lg mt-0.5">ℹ️</span>
                <p class="text-xs text-amber-700 leading-relaxed">
                    Akun Koordinator mendapatkan akses penuh ke panel administrasi (<strong>/admin</strong>). 
                    Data NIP dan Jabatan bersifat opsional dan dapat diperbarui melalui halaman profil.
                </p>
            </div>
        </div>
        {{-- ======== END SECTION KOORDINATOR ======== --}}

        {{-- Hidden real fields for Koordinator --}}
        <div id="kor-hidden-fields" class="hidden">
            <input type="text" id="name_kor_real" name="_name_kor_real" disabled>
            <input type="text" id="username_kor_real" name="_username_kor_real" disabled>
            <input type="email" id="email_kor_real" name="_email_kor_real" disabled>
            <input type="password" id="password_kor_real" name="_password_kor_real" disabled>
            <input type="password" id="pc_kor_real" name="_pc_kor_real" disabled>
            <input type="text" id="nip_kor_real" name="_nip_kor_real" disabled>
            <input type="text" id="jabatan_kor_real" name="_jabatan_kor_real" disabled>
        </div>

        {{-- Submit Button --}}
        <button type="submit"
                class="w-full py-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-sm shadow-lg shadow-blue-500/20 active:scale-98 transition-all inline-flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
            </svg>
            <span id="submit-label">Daftarkan Akun Mahasiswa</span>
        </button>

        {{-- Link ke Login --}}
        <p class="text-center text-xs text-slate-500 mt-2">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-bold text-blue-600 hover:underline">Masuk sekarang →</a>
        </p>

    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const roleMhs = document.getElementById('role-mahasiswa');
    const roleKor = document.getElementById('role-koordinator');
    const labelMhs = document.getElementById('label-mahasiswa');
    const labelKor = document.getElementById('label-koordinator');
    const sectionMhs = document.getElementById('section-mahasiswa');
    const sectionKor = document.getElementById('section-koordinator');
    const sopBanner = document.getElementById('sop-banner');
    const submitLabel = document.getElementById('submit-label');

    // Koordinator display inputs → map to mahasiswa real fields
    const korMap = {
        name_kor:                  'name_mhs',
        username_kor:              'username_mhs',
        email_kor:                 'email_mhs',
        password_kor:              'password_mhs',
        password_confirmation_kor: 'password_confirmation_mhs',
    };

    function getInputsIn(section) {
        return section.querySelectorAll('input, select, textarea');
    }

    function switchRole(role) {
        const isMhs = role === 'mahasiswa';

        // Visual cards
        labelMhs.classList.toggle('border-blue-500', isMhs);
        labelMhs.classList.toggle('bg-blue-50/60', isMhs);
        labelMhs.classList.toggle('border-slate-200', !isMhs);
        labelMhs.classList.toggle('bg-white', !isMhs);

        labelKor.classList.toggle('border-blue-500', !isMhs);
        labelKor.classList.toggle('bg-blue-50/60', !isMhs);
        labelKor.classList.toggle('border-slate-200', isMhs);
        labelKor.classList.toggle('bg-white', isMhs);

        // Sections
        sectionMhs.classList.toggle('hidden', !isMhs);
        sectionKor.classList.toggle('hidden', isMhs);
        sopBanner.classList.toggle('hidden', !isMhs);
        submitLabel.textContent = isMhs ? 'Daftarkan Akun Mahasiswa' : 'Daftarkan Akun Koordinator';

        // Enable/disable inputs
        getInputsIn(sectionMhs).forEach(el => { el.disabled = !isMhs; });
        getInputsIn(sectionKor).forEach(el => { el.disabled = isMhs; });

        // For koordinator: mirror display inputs to real fields (name, username, email, password, etc.)
        if (!isMhs) {
            syncKorToMhs();
        }
    }

    function syncKorToMhs() {
        // name_kor → name_mhs
        const korInputs = {
            name_kor: document.getElementById('name_kor'),
            username_kor: document.getElementById('username_kor'),
            email_kor: document.getElementById('email_kor'),
            password_kor: document.getElementById('password_kor'),
            password_confirmation_kor: document.getElementById('password_confirmation_kor'),
        };
        const mhsInputs = {
            name_kor: document.getElementById('name_mhs'),
            username_kor: document.getElementById('username_mhs'),
            email_kor: document.getElementById('email_mhs'),
            password_kor: document.getElementById('password_mhs'),
            password_confirmation_kor: document.getElementById('password_confirmation_mhs'),
        };

        Object.keys(korInputs).forEach(key => {
            const src = korInputs[key];
            const dst = mhsInputs[key];
            if (src && dst) {
                // copy current value
                dst.value = src.value;
                // live sync
                src.addEventListener('input', () => { dst.value = src.value; });
            }
        });

        // Also handle nip & jabatan
        const nipKor = document.getElementById('nip_kor');
        const jabKor = document.getElementById('jabatan_kor');

        // We'll inject hidden inputs for nip & jabatan on submit
        const form = document.getElementById('registerForm');
        form.addEventListener('submit', function onSubmit() {
            if (roleKor.checked) {
                // ensure nip & jabatan are passed
                let nipInput = form.querySelector('input[name="nip"]');
                if (!nipInput) {
                    nipInput = document.createElement('input');
                    nipInput.type = 'hidden';
                    nipInput.name = 'nip';
                    form.appendChild(nipInput);
                }
                nipInput.value = nipKor ? nipKor.value : '';

                let jabInput = form.querySelector('input[name="jabatan"]');
                if (!jabInput) {
                    jabInput = document.createElement('input');
                    jabInput.type = 'hidden';
                    jabInput.name = 'jabatan';
                    form.appendChild(jabInput);
                }
                jabInput.value = jabKor ? jabKor.value : 'Koordinator Magang';
            }
        });
    }

    // Listen to radio changes
    roleMhs.addEventListener('change', () => switchRole('mahasiswa'));
    roleKor.addEventListener('change', () => switchRole('koordinator'));

    // Init on load
    const initialRole = roleKor.checked ? 'koordinator' : 'mahasiswa';
    switchRole(initialRole);
})();
</script>
@endpush
