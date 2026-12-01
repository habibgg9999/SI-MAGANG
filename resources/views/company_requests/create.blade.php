@extends('layouts.app')

@section('title', 'Ajukan Instansi Mitra Baru — SIMAGANG')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 py-8 space-y-6">
    <div>
        <a href="{{ route('company-requests.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">&larr; Kembali ke Daftar Usulan</a>
        <h1 class="text-2xl font-black text-slate-900 mt-2">Usulkan Instansi Mitra Baru</h1>
        <p class="text-sm text-slate-500">Ajukan perusahaan/instansi yang belum terdaftar agar ditinjau oleh Koordinator Magang.</p>
    </div>

    <form action="{{ route('company-requests.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4 shadow-sm">
        @csrf

        <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nama Instansi / Perusahaan *</label>
            <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
            @error('name') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Bidang Usaha *</label>
                <input type="text" name="field" value="{{ old('field') }}" placeholder="Contoh: Software House / Perbankan" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
                @error('field') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Kota / Kabupaten *</label>
                <input type="text" name="city" value="{{ old('city') }}" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
                @error('city') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Alamat Lengkap *</label>
            <textarea name="address" rows="2" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">{{ old('address') }}</textarea>
            @error('address') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Narahubung (HRD/PIC)</label>
                <input type="text" name="contact_person" value="{{ old('contact_person') }}" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-1">No. Telepon / WhatsApp</label>
                <input type="text" name="contact_phone" value="{{ old('contact_phone') }}" class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Alasan Pengusulan *</label>
            <textarea name="reason" rows="3" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-sm">{{ old('reason') }}</textarea>
            @error('reason') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm transition">
            Kirim Usulan Instansi
        </button>
    </form>
</div>
@endsection
