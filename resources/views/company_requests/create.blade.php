@extends('layouts.app')

@section('title', 'Ajukan Instansi Mitra Baru')
@section('suppress_global_errors', true)

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    <div class="max-w-2xl mx-auto space-y-6">
    <div class="space-y-2">
        <a href="{{ route('company-requests.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-700 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Daftar Usulan</span>
        </a>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Usulkan Instansi Mitra Baru</h1>
        <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Ajukan perusahaan atau instansi yang belum terdaftar agar ditinjau dan disetujui oleh Koordinator Magang Program Studi.</p>
    </div>

    <form action="{{ route('company-requests.store') }}" method="POST" enctype="multipart/form-data"
          class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 space-y-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
        @csrf

        @if ($errors->any())
            <div class="rounded-xl bg-rose-50 ring-1 ring-inset ring-rose-600/20 p-4 text-xs text-rose-800 space-y-1">
                <p class="font-bold">Periksa kembali data usulan instansi:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Identitas & Legalitas Instansi --}}
        <div class="space-y-4">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500">1. Identitas &amp; Legalitas Instansi</h2>

            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Nama Instansi / Perusahaan <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: PT Teknologi Nusantara Digital"
                       class="w-full px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Bentuk Badan Hukum</label>
                    <select name="legal_type"
                            class="w-full px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                        <option value="">-- Pilih Badan Hukum --</option>
                        @foreach(['PT', 'CV', 'BUMN', 'Pemerintah', 'Yayasan', 'Lainnya'] as $lt)
                            <option value="{{ $lt }}" {{ old('legal_type') === $lt ? 'selected' : '' }}>{{ $lt }}</option>
                        @endforeach
                    </select>
                    @error('legal_type') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Kategori Instansi</label>
                    <select name="type"
                            class="w-full px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                        @foreach(['swasta' => 'Swasta', 'pemerintah' => 'Pemerintah', 'BUMN' => 'BUMN', 'NGO' => 'NGO / Yayasan'] as $val => $lbl)
                            <option value="{{ $val }}" {{ old('type', 'swasta') === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Bidang Usaha <span class="text-rose-500">*</span></label>
                    <input type="text" name="field" value="{{ old('field') }}" placeholder="Contoh: Software House / Perbankan" required
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    @error('field') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Kota / Kabupaten <span class="text-rose-500">*</span></label>
                    <input type="text" name="city" value="{{ old('city') }}" required placeholder="Contoh: Lhokseumawe"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    @error('city') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Alamat Lengkap <span class="text-rose-500">*</span></label>
                <textarea name="address" rows="2" required placeholder="Alamat lengkap kantor/lokasi penempatan magang..."
                          class="w-full px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">{{ old('address') }}</textarea>
                @error('address') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Sistem Kerja</label>
                    <select name="work_system"
                            class="w-full px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                        @foreach(['onsite' => 'Onsite (WFO)', 'hybrid' => 'Hybrid', 'remote' => 'Remote (WFH)'] as $wsVal => $wsLbl)
                            <option value="{{ $wsVal }}" {{ old('work_system', 'onsite') === $wsVal ? 'selected' : '' }}>{{ $wsLbl }}</option>
                        @endforeach
                    </select>
                    @error('work_system') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Estimasi Kuota</label>
                    <input type="number" name="quota_estimate" value="{{ old('quota_estimate', 2) }}" min="1" max="50"
                           class="w-full h-10 px-4 rounded-xl font-sans tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    @error('quota_estimate') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Website Resmi</label>
                    <input type="url" name="website_url" value="{{ old('website_url') }}" placeholder="https://perusahaan.co.id"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    @error('website_url') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Kontak Narahubung (PIC) --}}
        <div class="pt-5 border-t border-slate-100 space-y-4">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500">2. Narahubung (PIC / HRD Instansi)</h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Nama PIC / HRD</label>
                    <input type="text" name="pic_name" value="{{ old('pic_name') }}" placeholder="Contoh: Ibu Rina HRD"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    @error('pic_name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Email PIC</label>
                    <input type="email" name="pic_email" value="{{ old('pic_email') }}" placeholder="hrd@perusahaan.co.id"
                           class="w-full px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    @error('pic_email') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">No. HP / WhatsApp PIC</label>
                    <input type="text" name="pic_phone" value="{{ old('pic_phone') }}" placeholder="081234567890"
                           class="w-full px-4 py-2.5 rounded-xl tabular-nums bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    @error('pic_phone') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Deskripsi Pekerjaan & Surat Penawaran --}}
        <div class="pt-5 border-t border-slate-100 space-y-4">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500">3. Rencana Magang &amp; Dokumen Pendukung</h2>

            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Deskripsi Pekerjaan / Posisi Magang</label>
                <textarea name="job_description" rows="3" placeholder="Jelaskan posisi, cakupan tugas, atau alasan relevansi dengan Program Studi..."
                          class="w-full px-4 py-2.5 rounded-xl bg-slate-50/70 focus:bg-white border border-slate-200 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">{{ old('job_description') }}</textarea>
                @error('job_description') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="space-y-1.5">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">Surat Penawaran / MoU / Bukti Komunikasi (Opsional)</label>
                <input type="file" name="offer_letter_file" accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer border border-slate-200 bg-slate-50/70 rounded-xl p-1.5">
                <p class="text-[11px] text-slate-400 mt-1">Format: PDF, JPG, PNG &bull; Maksimal 5 MB (disimpan privat).</p>
                @error('offer_letter_file') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <button type="submit"
                class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all">
            Kirim Usulan Instansi
        </button>
    </form>
    </div>
</div>
@endsection
