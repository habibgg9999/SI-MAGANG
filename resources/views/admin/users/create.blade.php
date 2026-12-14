@extends('layouts.app')

@section('title', 'Tambah Pengguna')
@section('suppress_global_errors', true)

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    <div class="max-w-3xl mx-auto space-y-6">
    <div class="min-w-0 space-y-1">
        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-indigo-600 transition-colors">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Manajemen Pengguna
        </a>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Tambah Pengguna Baru</h1>
        <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Daftarkan akun baru untuk mahasiswa, Dosen Pembimbing Lapangan (DPL), Pembimbing Lapangan (Mentor Industri), Admin Tata Usaha (TU), Career Development Center (CDC), atau Ketua Program Studi (Kaprodi).</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 sm:p-8">
        @if ($errors->any())
            <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200/80 p-4 text-sm text-rose-700">
                <ul class="list-disc list-inside space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required
                           class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>

                <div>
                    <label for="username" class="block text-sm font-medium text-slate-700 mb-1.5">Username (NIM / NIP / ID) <span class="text-rose-500">*</span></label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" required
                           class="w-full tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1.5">Email <span class="text-rose-500">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required
                           class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>

                <div>
                    <label for="role" class="block text-sm font-medium text-slate-700 mb-1.5">Role Akses <span class="text-rose-500">*</span></label>
                    <select id="role" name="role" required
                            class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                        @foreach ($roles as $r)
                            <option value="{{ $r }}" @selected(old('role') === $r)>{{ strtoupper(str_replace('_', ' ', $r)) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">Password Awal <span class="text-rose-500">*</span></label>
                    <input type="password" id="password" name="password" required minlength="8" placeholder="Minimal 8 karakter"
                           class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>

                <div>
                    <label for="prodi" class="block text-sm font-medium text-slate-700 mb-1.5">Program Studi</label>
                    <input type="text" id="prodi" name="prodi" value="{{ old('prodi', 'Teknik Informatika') }}"
                           class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-700 mb-1.5">No. Telepon / WhatsApp</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx"
                           class="w-full tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>

                <div>
                    <label for="nim" class="block text-sm font-medium text-slate-700 mb-1.5">NIM <span class="text-slate-400 font-normal">(Khusus Mahasiswa)</span></label>
                    <input type="text" id="nim" name="nim" value="{{ old('nim') }}" placeholder="Nomor Induk Mahasiswa"
                           class="w-full font-mono tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>

                <div>
                    <label for="nip" class="block text-sm font-medium text-slate-700 mb-1.5">NIP / NIDN <span class="text-slate-400 font-normal">(Dosen / Staf)</span></label>
                    <input type="text" id="nip" name="nip" value="{{ old('nip') }}" placeholder="Nomor Induk Pegawai"
                           class="w-full font-mono tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>

                <div>
                    <label for="jabatan" class="block text-sm font-medium text-slate-700 mb-1.5">Jabatan / Unit Kerja</label>
                    <input type="text" id="jabatan" name="jabatan" value="{{ old('jabatan') }}" placeholder="Contoh: Dosen Pembimbing / Mentor Lapangan"
                           class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>

                <div>
                    <label for="company_id" class="block text-sm font-medium text-slate-700 mb-1.5">Instansi Mitra <span class="text-slate-400 font-normal">(Khusus Mentor)</span></label>
                    <select id="company_id" name="company_id"
                            class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                        <option value="">-- Tidak terikat mitra --</option>
                        @foreach ($companies ?? [] as $comp)
                            <option value="{{ $comp->id }}" @selected((string) old('company_id') === (string) $comp->id)>{{ $comp->name }} ({{ $comp->city }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100">
                <a href="{{ route('admin.users.index') }}"
                   class="px-4 py-2.5 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Simpan Pengguna
                </button>
            </div>
        </form>
    </div>
    </div>
</div>
@endsection
