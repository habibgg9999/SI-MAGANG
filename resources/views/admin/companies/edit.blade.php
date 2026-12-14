@extends('layouts.app')

@section('title', 'Edit Mitra Industri')
@section('suppress_global_errors', true)

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 space-y-1">
            <a href="{{ route('admin.companies.index') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-indigo-600 transition-colors">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Kembali ke Daftar Mitra
            </a>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Edit Mitra Industri</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Perbarui profil, kuota penerimaan mahasiswa, dan status verifikasi <span class="font-medium text-slate-800">{{ $company->name }}</span>.</p>
        </div>
        @if($company->is_active && $company->is_approved)
            <div class="flex items-center gap-2.5 shrink-0">
                <a href="{{ route('companies.show', $company) }}"
                   class="inline-flex items-center gap-2 px-4 h-10 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-xs whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    Lihat Halaman Publik
                </a>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Form Column --}}
        <div class="min-w-0 lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 sm:p-8">
            @if ($errors->any())
                <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200/80 p-4 text-sm text-rose-700">
                    <div class="flex items-center gap-2 font-semibold mb-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                        </svg>
                        Periksa kembali isian formulir:
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.companies.update', $company) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div class="sm:col-span-2">
                        <label for="name" class="block text-sm font-medium text-slate-700 mb-1.5">
                            Nama Instansi / Perusahaan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="name" name="name" value="{{ old('name', $company->name) }}" required
                               class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                    </div>

                    <div>
                        <label for="type" class="block text-sm font-medium text-slate-700 mb-1.5">
                            Kategori Instansi <span class="text-rose-500">*</span>
                        </label>
                        <select id="type" name="type" required
                                class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                            @foreach ($types as $t)
                                <option value="{{ $t }}" @selected(old('type', $company->type) === $t)>
                                    {{ in_array($t, ['BUMN', 'NGO']) ? $t : ucfirst($t) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="quota" class="block text-sm font-medium text-slate-700 mb-1.5">
                            Kuota Maksimal Mahasiswa <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" id="quota" name="quota"
                               value="{{ old('quota', $company->quota) }}"
                               min="{{ max(0, (int) $company->accepted_members_count) }}"
                               max="100" required
                               class="w-full tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                        <p class="mt-1.5 text-xs text-slate-500 tabular-nums">
                            Saat ini terisi <span class="font-semibold text-slate-700">{{ $company->accepted_members_count }}</span> mahasiswa diterima.
                        </p>
                    </div>

                    <div>
                        <label for="city" class="block text-sm font-medium text-slate-700 mb-1.5">Kota / Kabupaten</label>
                        <input type="text" id="city" name="city" value="{{ old('city', $company->city) }}"
                               placeholder="Contoh: Lhokseumawe / Banda Aceh"
                               class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                    </div>

                    <div>
                        <label for="field" class="block text-sm font-medium text-slate-700 mb-1.5">Bidang Industri</label>
                        <input type="text" id="field" name="field" value="{{ old('field', $company->field) }}"
                               placeholder="Contoh: Teknologi Informasi, Perbankan"
                               class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="address" class="block text-sm font-medium text-slate-700 mb-1.5">Alamat Lengkap</label>
                        <textarea id="address" name="address" rows="3"
                                  class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">{{ old('address', $company->address) }}</textarea>
                    </div>

                    <div>
                        <label for="contact_person" class="block text-sm font-medium text-slate-700 mb-1.5">Narahubung (PIC)</label>
                        <input type="text" id="contact_person" name="contact_person" value="{{ old('contact_person', $company->contact_person) }}"
                               class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                    </div>

                    <div>
                        <label for="contact_phone" class="block text-sm font-medium text-slate-700 mb-1.5">Kontak PIC (Telepon / Email)</label>
                        <input type="text" id="contact_phone" name="contact_phone" value="{{ old('contact_phone', $company->contact_phone) }}"
                               class="w-full tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                    </div>
                </div>

                {{-- Visibility & Verification Flags --}}
                <div class="bg-slate-50/70 rounded-xl border border-slate-200/70 p-4 space-y-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status Operasional Mitra</p>
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $company->is_active))
                               class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="text-sm text-slate-700">
                            <span class="font-medium text-slate-900 block">Mitra Aktif Menerima Pendaftaran</span>
                            <span class="text-xs text-slate-500">Instansi akan muncul di Radar Kuota selama kuota tersedia.</span>
                        </span>
                    </label>
                    <label class="flex items-start gap-3 cursor-pointer">
                        <input type="hidden" name="is_approved" value="0">
                        <input type="checkbox" name="is_approved" value="1" @checked(old('is_approved', $company->is_approved))
                               class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span class="text-sm text-slate-700">
                            <span class="font-medium text-slate-900 block">Terverifikasi Resmi Prodi</span>
                            <span class="text-xs text-slate-500">Menandakan mitra telah lolos verifikasi kelayakan Koordinator Magang.</span>
                        </span>
                    </label>
                </div>

                <div class="pt-2 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 border-t border-slate-100">
                    <a href="{{ route('admin.companies.index') }}"
                       class="inline-flex justify-center items-center px-4 py-2.5 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <button type="submit"
                            class="inline-flex justify-center items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>

        {{-- Right Sidebar: Quota Impact --}}
        <div class="min-w-0 space-y-5">
            @php
                $accepted = (int) $company->accepted_members_count;
                $quota = max(1, (int) $company->quota);
                $fillPct = min(100, (int) round(($accepted / $quota) * 100));
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold tracking-normal text-slate-900">Okupansi Kuota</h2>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium whitespace-nowrap shrink-0 {{ $company->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-300/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $company->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                        {{ $company->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                <div>
                    <div class="flex items-baseline justify-between mb-2">
                        <span class="text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $accepted }} <span class="text-base font-medium text-slate-400">/ {{ $company->quota }}</span></span>
                        <span class="text-xs font-semibold font-sans tabular-nums text-indigo-600">{{ $fillPct }}% terisi</span>
                    </div>
                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full rounded-full {{ $fillPct >= 100 ? 'bg-rose-500' : 'bg-indigo-600' }}" style="width: {{ $fillPct }}%"></div>
                    </div>
                </div>

                <div class="bg-slate-50/70 rounded-xl border border-slate-200/70 p-3.5 text-xs text-slate-600 space-y-1.5">
                    <p class="font-semibold text-slate-800">Ketentuan Perubahan Kuota</p>
                    <p>Kuota minimal tidak dapat diturunkan di bawah jumlah mahasiswa yang sudah berstatus diterima (<span class="font-semibold tabular-nums text-slate-900">{{ $accepted }} mahasiswa</span>).</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 space-y-3">
                <h3 class="text-sm font-semibold text-slate-900">Status Verifikasi</h3>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">Kelayakan Prodi</span>
                    @if($company->is_approved)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Terverifikasi
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Belum Diverifikasi
                        </span>
                    @endif
                </div>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-slate-500">ID Mitra</span>
                    <span class="font-sans font-semibold text-xs tabular-nums text-slate-700">#{{ $company->id }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
