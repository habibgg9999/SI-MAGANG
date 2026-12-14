@extends('layouts.app')

@section('title', 'Profil Pengguna')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    {{-- Breadcrumbs --}}
    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500">
        <a href="{{ route('dashboard') }}" class="hover:text-indigo-600 transition-colors inline-flex items-center gap-1.5">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Dashboard</span>
        </a>
        <svg class="w-3.5 h-3.5 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
        </svg>
        <span class="text-slate-900 font-semibold">Profil Akun</span>
    </nav>

    {{-- Profile Hero Card --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6 pb-6 border-b border-slate-100">
            <div class="flex items-center gap-4 min-w-0">
                @if($user->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar))
                    <a href="{{ asset('storage/' . $user->avatar) }}" target="_blank" rel="noopener noreferrer"
                       data-lightbox-src="{{ asset('storage/' . $user->avatar) }}"
                       data-lightbox-title="Foto Profil — {{ $user->name }}"
                       title="Klik untuk memperbesar foto profil"
                       class="shrink-0 group block rounded-2xl focus:outline-none focus:ring-4 focus:ring-indigo-500/20">
                        <img src="{{ asset('storage/' . $user->avatar) }}" alt="{{ $user->name }}"
                             class="w-16 h-16 rounded-2xl object-cover ring-1 ring-slate-200 group-hover:ring-indigo-400 shadow-xs transition-all">
                    </a>
                @else
                    <div class="w-16 h-16 rounded-2xl bg-indigo-600 text-white flex items-center justify-center font-bold text-2xl shadow-xs ring-1 ring-indigo-600/20 shrink-0">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
                <div class="space-y-1.5 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight leading-snug break-words">
                            {{ $user->name }}
                        </h1>
                        @php
                            $roleBadgeStyle = match($user->role) {
                                'koordinator'  => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                                'mentor_mitra' => 'bg-slate-100 text-slate-700 ring-slate-300/70',
                                'dpl'          => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
                                'kaprodi'      => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                                'tu'           => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
                                'cdc'          => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
                                default        => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
                            };
                            $roleDotStyle = match($user->role) {
                                'koordinator'  => 'bg-amber-500',
                                'mentor_mitra' => 'bg-slate-500',
                                'dpl'          => 'bg-indigo-500',
                                'kaprodi'      => 'bg-emerald-500',
                                'tu'           => 'bg-indigo-500',
                                'cdc'          => 'bg-indigo-500',
                                default        => 'bg-indigo-500',
                            };
                        @endphp
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold uppercase tracking-wide ring-1 ring-inset {{ $roleBadgeStyle }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ $roleDotStyle }}"></span>
                            <span>{{ $user->role_label }}</span>
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-500 truncate">
                        Username: <strong class="text-slate-800 font-mono">{{ $user->username ?? '-' }}</strong> &bull; {{ $user->email }}
                    </p>
                </div>
            </div>

            {{-- Logout Button --}}
            <div class="shrink-0">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="px-4 py-2 rounded-xl border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 font-semibold text-xs transition-all shadow-2xs inline-flex items-center gap-2 focus:outline-none focus:ring-4 focus:ring-rose-500/15">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Keluar / Logout</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Profile Metrics Grid --}}
        @if($user->isMahasiswa())
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/70 col-span-1 lg:col-span-2">
                    <span class="text-[11px] text-slate-500 font-semibold uppercase tracking-wider">Username Login</span>
                    <p class="text-sm font-bold text-slate-900 mt-1 font-mono truncate">{{ $user->username ?? '-' }}</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/70 col-span-1 lg:col-span-2">
                    <span class="text-[11px] text-slate-500 font-semibold uppercase tracking-wider">NIM</span>
                    <p class="text-sm font-bold text-slate-900 mt-1 font-mono tabular-nums tracking-tight">{{ $user->nim ?? '-' }}</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/70 col-span-1 lg:col-span-1 min-w-0">
                    <span class="text-[11px] text-slate-500 font-semibold uppercase tracking-wider">Semester</span>
                    <p class="text-xl font-bold text-indigo-700 mt-0.5 font-sans tabular-nums tracking-tight">{{ $user->semester ?? '-' }}</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/70 col-span-1 lg:col-span-1 min-w-0">
                    <span class="text-[11px] text-slate-500 font-semibold uppercase tracking-wider">Angkatan</span>
                    <p class="text-xl font-bold text-slate-900 mt-0.5 font-sans tabular-nums tracking-tight">{{ $user->angkatan ?? '-' }}</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/70 col-span-2 sm:col-span-2 lg:col-span-4">
                    <span class="text-[11px] text-slate-500 font-semibold uppercase tracking-wider">Program Studi</span>
                    <p class="text-sm font-bold text-slate-900 mt-1">{{ $user->prodi ?? 'Teknik Informatika' }}</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/70 col-span-2 sm:col-span-1 lg:col-span-2 flex flex-col justify-between">
                    <span class="text-[11px] text-slate-500 font-semibold uppercase tracking-wider">Kelayakan Magang</span>
                    <div class="mt-1.5">
                        @if($user->isEligibleForInternship())
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span>Memenuhi Syarat</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                <span>Belum Terpenuhi</span>
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/70">
                    <span class="text-[11px] text-slate-500 font-semibold uppercase tracking-wider">Username Login</span>
                    <p class="text-sm font-bold text-slate-900 mt-1 font-mono">{{ $user->username ?? '-' }}</p>
                </div>
                <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/70">
                    <span class="text-[11px] text-slate-500 font-semibold uppercase tracking-wider">Jabatan / Unit Kerja</span>
                    <p class="text-sm font-bold text-slate-900 mt-1">{{ $user->jabatan ?? $user->role_label }}</p>
                </div>
                @if($user->isKoordinator())
                    <div class="p-4 rounded-xl bg-amber-50/60 border border-amber-200/80">
                        <span class="text-[11px] text-amber-700 font-semibold uppercase tracking-wider">Akses Administrator</span>
                        <p class="text-sm font-bold text-amber-900 mt-1">Penuh (<code class="font-mono">/admin</code>)</p>
                    </div>
                @elseif($user->isMentorMitra())
                    <div class="p-4 rounded-xl bg-orange-50/60 border border-orange-200/80">
                        <span class="text-[11px] text-orange-700 font-semibold uppercase tracking-wider">Instansi Mitra</span>
                        <p class="text-sm font-bold text-orange-900 mt-1">{{ $user->mentorCompany?->name ?? 'Mitra Industri' }}</p>
                    </div>
                @else
                    <div class="p-4 rounded-xl bg-indigo-50/60 border border-indigo-200/80">
                        <span class="text-[11px] text-indigo-700 font-semibold uppercase tracking-wider">Hak Akses Portal</span>
                        <p class="text-sm font-bold text-indigo-900 mt-1">{{ $user->role_label }}</p>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- Update Profile Form Card --}}
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-6">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-base font-semibold text-slate-900 tracking-normal">Perbarui Informasi Akun</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-0.5 leading-relaxed">Perubahan nomor WhatsApp otomatis terhubung ke integrasi forum dan koordinasi kelompok.</p>
        </div>

        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            {{-- Upload & Preview Foto Profil --}}
            <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-xl bg-slate-50/70 border border-slate-200/80">
                @if($user->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->avatar))
                    <a href="{{ asset('storage/' . $user->avatar) }}" target="_blank" rel="noopener noreferrer"
                       data-lightbox-src="{{ asset('storage/' . $user->avatar) }}"
                       data-lightbox-title="Foto Profil — {{ $user->name }}"
                       title="Klik untuk memperbesar foto profil"
                       class="shrink-0 group block rounded-2xl focus:outline-none focus:ring-4 focus:ring-indigo-500/20">
                        <img src="{{ asset('storage/' . $user->avatar) }}" alt="Foto Profil {{ $user->name }}"
                             class="w-16 h-16 rounded-2xl object-cover ring-1 ring-slate-200 group-hover:ring-indigo-400 transition-all">
                    </a>
                @else
                    <div class="w-16 h-16 rounded-2xl bg-indigo-600 text-white flex items-center justify-center font-bold text-xl shrink-0">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
                <div class="flex-1 space-y-1.5">
                    <label for="avatar" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        Foto Profil <span class="text-slate-400 font-normal normal-case">(JPG, PNG, WEBP &bull; Maks. 2 MB)</span>
                    </label>
                    <input type="file"
                           id="avatar"
                           name="avatar"
                           accept="image/jpeg,image/png,image/webp"
                           class="w-full text-xs text-slate-600 file:mr-3 file:px-4 file:py-2 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                    @error('avatar')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Nama --}}
                <div class="space-y-1.5">
                    <label for="name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        Nama Lengkap <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name', $user->name) }}"
                           required
                           class="w-full text-sm bg-slate-50/70 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 border @error('name') border-rose-300 @else border-slate-200 @enderror focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    @error('name')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- No WhatsApp --}}
                <div class="space-y-1.5">
                    <label for="phone" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                        Nomor WhatsApp Aktif
                    </label>
                    <input type="text"
                           id="phone"
                           name="phone"
                           value="{{ old('phone', $user->phone) }}"
                           placeholder="Contoh: 081234567890"
                           class="w-full h-10 text-sm font-sans tabular-nums bg-slate-50/70 focus:bg-white text-slate-900 rounded-xl px-4 border @error('phone') border-rose-300 @else border-slate-200 @enderror focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    @error('phone')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if($user->isMahasiswa())
                @php
                    $isCohortLocked = isset($myGroup) && $myGroup !== null;
                    $isProdiLocked = $isCohortLocked && filled($user->prodi);
                    $isAngkatanLocked = $isCohortLocked && filled($user->angkatan);
                    $isSemesterLocked = $user->semester !== null;
                    $maxAngkatanYear = max(2026, (int) now()->year);
                @endphp
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Prodi --}}
                    <div class="space-y-1.5">
                        <label for="prodi" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                            Program Studi <span class="text-rose-500">*</span>
                        </label>
                        @if($isProdiLocked)
                            <input type="hidden" name="prodi" value="{{ $user->prodi }}">
                        @endif
                        <select id="prodi" name="prodi" @disabled($isProdiLocked)
                                class="w-full text-sm {{ $isProdiLocked ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'bg-slate-50/70 focus:bg-white text-slate-900' }} rounded-xl px-4 py-2.5 border @error('prodi') border-rose-300 @else border-slate-200 @enderror focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                            <option value="">-- Pilih Program Studi --</option>
                            @php
                                $prodiOptions = ['Sarjana Terapan Teknik Informatika','Sarjana Terapan Teknologi Rekayasa Komputer Jaringan','Sarjana Terapan Teknologi Rekayasa Multimedia','Sarjana Terapan Teknologi Rekayasa Perangkat Lunak','Teknik Informatika','Sistem Informasi','Sains Data','Ilmu Komputer','Teknik Komputer','Rekayasa Perangkat Lunak','Teknologi Informasi','Teknik Elektro','Teknik Mesin','Matematika','Statistika','Manajemen Bisnis'];
                                if ($user->prodi && !in_array($user->prodi, $prodiOptions, true)) {
                                    array_unshift($prodiOptions, $user->prodi);
                                }
                            @endphp
                            @foreach($prodiOptions as $p)
                                <option value="{{ $p }}" {{ old('prodi', $user->prodi) === $p ? 'selected' : '' }}>{{ $p }}</option>
                            @endforeach
                        </select>
                        @if($isProdiLocked)
                            <p class="text-[11px] text-slate-500">Program Studi terkunci selama Anda tergabung dalam kelompok aktif.</p>
                        @endif
                        @error('prodi')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Angkatan --}}
                    <div class="space-y-1.5">
                        <label for="angkatan" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                            Tahun Angkatan <span class="text-rose-500">*</span>
                        </label>
                        @if($isAngkatanLocked)
                            <input type="hidden" name="angkatan" value="{{ $user->angkatan }}">
                        @endif
                        <select id="angkatan" name="angkatan" @disabled($isAngkatanLocked)
                                class="w-full text-sm tabular-nums {{ $isAngkatanLocked ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'bg-slate-50/70 focus:bg-white text-slate-900' }} rounded-xl px-4 py-2.5 border @error('angkatan') border-rose-300 @else border-slate-200 @enderror focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                            <option value="">-- Pilih Angkatan --</option>
                            @for($y = $maxAngkatanYear; $y >= 2018; $y--)
                                <option value="{{ $y }}" {{ (string) old('angkatan', $user->angkatan) === (string) $y ? 'selected' : '' }}>{{ $y }}</option>
                            @endfor
                        </select>
                        @if($isAngkatanLocked)
                            <p class="text-[11px] text-slate-500">Tahun Angkatan terkunci selama Anda tergabung dalam kelompok aktif.</p>
                        @endif
                        @error('angkatan')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Academic Metrics --}}
                <div class="rounded-xl bg-indigo-50/50 border border-indigo-200/70 p-4 space-y-3">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                        <p class="text-xs font-semibold text-indigo-900 uppercase tracking-wider">Data Akademik</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="semester" class="block text-xs font-medium text-slate-700">Semester Berjalan</label>
                        @if($isSemesterLocked)
                            <input type="hidden" name="semester" value="{{ $user->semester }}">
                        @endif
                        <select id="semester" name="semester" @disabled($isSemesterLocked)
                                class="w-full text-sm tabular-nums {{ $isSemesterLocked ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'bg-white text-slate-900' }} rounded-xl px-3.5 py-2.5 border @error('semester') border-rose-300 @else border-slate-200 @enderror focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                            <option value="">-- Pilih --</option>
                            @for($s = 1; $s <= 14; $s++)
                                <option value="{{ $s }}" {{ (string) old('semester', $user->semester) === (string) $s ? 'selected' : '' }}>Semester {{ $s }}</option>
                            @endfor
                        </select>
                        @if($isSemesterLocked)
                            <p class="text-[11px] text-slate-500">Data semester resmi diverifikasi sistem; hubungi Koordinator jika perlu penyesuaian.</p>
                        @endif
                        @error('semester')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            @else
                <div class="space-y-1.5">
                    <label for="jabatan" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        Jabatan / Unit Kerja <span class="text-rose-500">*</span>
                    </label>
                    <input type="text"
                           id="jabatan"
                           name="jabatan"
                           value="{{ old('jabatan', $user->jabatan ?? $user->prodi) }}"
                           required
                           class="w-full text-sm bg-slate-50/70 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 border @error('jabatan') border-rose-300 @else border-slate-200 @enderror focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    @error('jabatan')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            {{-- Ganti Password (Opsional) --}}
            <div class="pt-4 border-t border-slate-100 space-y-3">
                <span class="text-xs font-semibold text-slate-700 block">Ubah Kata Sandi <span class="text-slate-400 font-normal">(Kosongkan jika tidak ingin mengubah)</span></span>
                <div class="space-y-1.5">
                    <label for="current_password" class="block text-xs font-medium text-slate-600">Kata Sandi Saat Ini</label>
                    <input type="password"
                           id="current_password"
                           name="current_password"
                           placeholder="Wajib diisi jika ingin mengganti kata sandi"
                           class="w-full text-sm bg-slate-50/70 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 border @error('current_password') border-rose-300 @else border-slate-200 @enderror focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    @error('current_password')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="password" class="block text-xs font-medium text-slate-600">Kata Sandi Baru</label>
                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="Minimal 8 karakter"
                               class="w-full text-sm bg-slate-50/70 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 border @error('password') border-rose-300 @else border-slate-200 @enderror focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                        @error('password')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="space-y-1.5">
                        <label for="password_confirmation" class="block text-xs font-medium text-slate-600">Konfirmasi Kata Sandi Baru</label>
                        <input type="password"
                               id="password_confirmation"
                               name="password_confirmation"
                               placeholder="Ulangi kata sandi baru"
                               class="w-full text-sm bg-slate-50/70 focus:bg-white text-slate-900 rounded-xl px-4 py-2.5 border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    </div>
                </div>
            </div>

            {{-- Action Submit --}}
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <button type="submit"
                        class="h-10 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all inline-flex items-center gap-2 whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Simpan Perubahan Profil</span>
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
