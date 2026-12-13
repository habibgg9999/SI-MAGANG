@extends('layouts.app')

@section('title', 'Tambah Mitra Baru - Panel Koordinator')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <!-- 1. HEADER SECTION -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                Koordinator Magang Program Studi
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                Tambah mitra baru.
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Daftarkan instansi mitra dan tetapkan alokasi kuota resmi penerimaan mahasiswa.
            </p>
        </div>

        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-200 whitespace-nowrap shrink-0">
            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
            <span>Entri mitra baru</span>
        </span>
    </div>

    <!-- 2. TWO COLUMNS LAYOUT -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Kiri: Form Utama (8 cols) -->
        <div class="lg:col-span-8 min-w-0 space-y-6">
            <form action="{{ route('admin.companies.store') }}" method="POST" class="space-y-6">
                @csrf

                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-5">

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-2 space-y-1.5">
                            <label for="name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                Nama instansi / perusahaan <span class="text-rose-500">*</span>
                            </label>
                            <input type="text"
                                   id="name"
                                   name="name"
                                   value="{{ old('name') }}"
                                   required
                                   placeholder="Contoh: PT Telkom Indonesia (Persero) Tbk"
                                   class="w-full text-xs sm:text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                            @error('name')
                                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="type" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                Tipe instansi <span class="text-rose-500">*</span>
                            </label>
                            <select id="type"
                                    name="type"
                                    required
                                    class="w-full text-xs sm:text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 cursor-pointer focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                                <option value="">Pilih tipe</option>
                                @foreach($types as $t)
                                    <option value="{{ $t }}" {{ old('type') === $t ? 'selected' : '' }}>
                                        {{ ucfirst($t) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('type')
                                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="space-y-1.5">
                            <label for="quota" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                Kuota resmi (Slot) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number"
                                   id="quota"
                                   name="quota"
                                   value="{{ old('quota', 5) }}"
                                   min="0"
                                   max="100"
                                   required
                                   class="w-full h-10 text-xs sm:text-sm font-semibold font-sans tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                            @error('quota')
                                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                            <p class="text-[11px] text-slate-500">Dasar perhitungan radar.</p>
                        </div>

                        <div class="space-y-1.5">
                            <label for="city" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                Kota penempatan
                            </label>
                            <input type="text"
                                   id="city"
                                   name="city"
                                   value="{{ old('city') }}"
                                   placeholder="Lhokseumawe / Jakarta"
                                   class="w-full text-xs sm:text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                            @error('city')
                                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="field" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                Bidang magang
                            </label>
                            <input type="text"
                                   id="field"
                                   name="field"
                                   value="{{ old('field') }}"
                                   placeholder="Sistem informasi / IT"
                                   class="w-full text-xs sm:text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                            @error('field')
                                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="address" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                            Alamat kantor instansi
                        </label>
                        <textarea id="address"
                                  name="address"
                                  rows="2"
                                  placeholder="Alamat kantor atau lokasi pelaksanaan magang..."
                                  class="w-full text-xs sm:text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl p-3.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">{{ old('address') }}</textarea>
                        @error('address')
                            <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label for="contact_person" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                Nama PIC / HRD
                            </label>
                            <input type="text"
                                   id="contact_person"
                                   name="contact_person"
                                   value="{{ old('contact_person') }}"
                                   placeholder="Contoh: Bpk. Budi Santoso"
                                   class="w-full text-xs sm:text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                            @error('contact_person')
                                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="contact_phone" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                Nomor telepon / WhatsApp PIC
                            </label>
                            <input type="text"
                                   id="contact_phone"
                                   name="contact_phone"
                                   value="{{ old('contact_phone') }}"
                                   placeholder="081234567890"
                                   class="w-full text-xs sm:text-sm tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                            @error('contact_phone')
                                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/70 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }} class="w-4 h-4 text-indigo-600 rounded focus:ring-indigo-500 border-slate-300">
                            <div class="min-w-0">
                                <span class="text-xs font-semibold text-slate-800">Status aktif</span>
                                <p class="text-[11px] text-slate-500">Tampilkan di Radar Kuota mahasiswa</p>
                            </div>
                        </label>

                        <label class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200/80 bg-slate-50/70 cursor-pointer">
                            <input type="hidden" name="is_approved" value="0">
                            <input type="checkbox" name="is_approved" value="1" {{ old('is_approved', true) ? 'checked' : '' }} class="w-4 h-4 text-indigo-600 rounded focus:ring-indigo-500 border-slate-300">
                            <div class="min-w-0">
                                <span class="text-xs font-semibold text-slate-800">Status terverifikasi</span>
                                <p class="text-[11px] text-slate-500">Mitra resmi yang disetujui kampus</p>
                            </div>
                        </label>
                    </div>

                </div>

                <div class="flex items-center justify-between pt-1">
                    <span class="text-xs text-slate-400">* Wajib diisi</span>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('admin.companies.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition-colors">
                            Batal
                        </a>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all">
                            Simpan instansi
                        </button>
                    </div>
                </div>

            </form>
        </div>

        <!-- Kanan: Panduan Kuota (4 cols) -->
        <div class="lg:col-span-4 min-w-0 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
                <h3 class="font-semibold text-slate-900 text-base tracking-normal">Aturan kuota radar</h3>
                <div class="space-y-3 text-xs">
                    <div class="flex items-start gap-2.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 mt-1.5 shrink-0"></span>
                        <div>
                            <h4 class="font-bold text-slate-900">Hijau (Tersedia)</h4>
                            <p class="text-slate-500 mt-0.5 tabular-nums">Terisi kurang dari 50% dari total kuota resmi.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5 pt-2 border-t border-slate-100">
                        <span class="w-2 h-2 rounded-full bg-amber-500 mt-1.5 shrink-0"></span>
                        <div>
                            <h4 class="font-bold text-slate-900">Kuning (Terbatas)</h4>
                            <p class="text-slate-500 mt-0.5 tabular-nums">Terisi antara 50% hingga 89% dari total kuota.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5 pt-2 border-t border-slate-100">
                        <span class="w-2 h-2 rounded-full bg-rose-500 mt-1.5 shrink-0"></span>
                        <div>
                            <h4 class="font-bold text-slate-900">Merah (Penuh)</h4>
                            <p class="text-slate-500 mt-0.5 tabular-nums">Terisi 90% ke atas atau kuota telah habis.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-indigo-50/70 ring-1 ring-inset ring-indigo-600/20 rounded-2xl p-5 space-y-2">
                <div class="flex items-center gap-2 text-indigo-800 text-xs font-bold">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    <span>Penyelarasan Radar</span>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Data yang disimpan akan langsung muncul di katalog Radar Kuota mahasiswa dan dapat dipilih oleh kelompok magang.
                </p>
            </div>
        </div>

    </div>

    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-2 text-xs text-slate-400">
        <div>Tambah Mitra Resmi &bull; SI-MAGANG</div>
        <div class="tabular-nums">{{ now()->translatedFormat('d M Y • H.i') }} WIB</div>
    </div>

</div>
@endsection
