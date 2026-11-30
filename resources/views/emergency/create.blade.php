@extends('layouts.app')

@section('title', 'Laporkan Kendala Magang')

@section('content')
<div class="min-h-screen" style="background:#F8FAF6;">
<div class="max-w-2xl mx-auto px-4 py-8">

    <div class="mb-6">
        <a href="{{ route('dashboard') }}" class="text-sm font-medium" style="color:#0E3D32;">← Kembali ke Dashboard</a>
        <h1 class="text-2xl font-bold mt-2 text-red-700">🚨 Laporkan Kendala Magang</h1>
        <p class="text-sm text-gray-500 mt-1">Gunakan form ini jika mengalami kendala serius di tempat magang.</p>
    </div>

    {{-- Disclaimer Kerahasiaan --}}
    <div class="rounded-3xl p-5 mb-6 border-2 border-red-200 bg-red-50">
        <div class="flex items-start gap-3">
            <span class="text-2xl">🔐</span>
            <div>
                <p class="font-bold text-red-700 text-sm">Laporan Bersifat RAHASIA</p>
                <p class="text-xs text-red-600 mt-1 leading-relaxed">
                    Laporan ini hanya akan dilihat oleh <strong>Koordinator Magang</strong>.
                    Mentor industri dan Dosen Pembimbing Lapangan (DPL) <strong>tidak memiliki akses</strong> ke laporan ini.
                    Sampaikan kendala Anda dengan jelas dan jujur.
                </p>
            </div>
        </div>
    </div>

    @if(session('success'))
    <div class="mb-4 px-4 py-3 rounded-2xl text-sm font-medium" style="background:#EAF2EC; color:#0E3D32;">
        ✅ {{ session('success') }}
    </div>
    @endif

    <div class="rounded-3xl bg-white shadow-sm p-6">
        <form action="{{ route('emergency.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="mb-5">
                <label class="block text-sm font-bold mb-2 text-gray-700">Judul Masalah <span class="text-red-500">*</span></label>
                <input type="text" name="title" required placeholder="Contoh: Perlakuan tidak wajar dari atasan"
                       value="{{ old('title') }}"
                       class="w-full border rounded-2xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-red-300" style="border-color:#fca5a5;">
                @error('title') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-5">
                <label class="block text-sm font-bold mb-2 text-gray-700">Deskripsi Kendala <span class="text-red-500">*</span></label>
                <textarea name="description" rows="6" required
                          placeholder="Ceritakan secara detail apa yang terjadi, kapan, dan siapa yang terlibat..."
                          class="w-full border rounded-2xl px-4 py-3 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-red-300" style="border-color:#fca5a5;">{{ old('description') }}</textarea>
                @error('description') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="mb-6">
                <label class="block text-sm font-bold mb-2 text-gray-700">
                    Bukti Lampiran <span class="text-gray-400 font-normal">(opsional — foto/dokumen)</span>
                </label>
                <div class="border-2 border-dashed rounded-2xl p-4 text-center" style="border-color:#fca5a5;">
                    <input type="file" name="attachment_file" accept="image/*,.pdf,.doc,.docx"
                           class="text-sm text-gray-600">
                    <p class="text-xs text-gray-400 mt-2">Format: JPG, PNG, PDF, DOC (maks. 5MB)</p>
                </div>
                @error('attachment_file') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>

            <button type="submit" onclick="return confirm('Kirim laporan ini ke Koordinator Magang?')"
                    class="w-full py-3 rounded-full font-bold text-white text-sm shadow bg-red-600 hover:bg-red-700">
                🚨 Kirim Laporan Darurat
            </button>
        </form>
    </div>

    <p class="text-center text-xs text-gray-400 mt-4">
        Laporan akan segera diterima dan ditindaklanjuti oleh Koordinator Magang.
    </p>

</div>
</div>
@endsection
