@extends('layouts.app')
@section('title', 'Unggah LOA & Data Mentor — SIMAGANG')

@section('content')
<div style="background:#F8FAF6; min-height:100vh;" class="px-4 py-10">
<div class="max-w-xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="text-center space-y-1 mb-2">
        <div class="w-14 h-14 rounded-full mx-auto flex items-center justify-center shadow-lg mb-3"
             style="background:linear-gradient(135deg,#0E3D32,#1a6b58);">
            <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
        </div>
        <h1 class="text-2xl font-black tracking-tight" style="color:#0E3D32;">Unggah LOA & Data Mentor</h1>
        <p class="text-sm text-slate-500">
            Instansi: <strong>{{ $application->company->name }}</strong> &bull;
            Kelompok: <strong>{{ $application->group->name }}</strong>
        </p>
    </div>

    {{-- Info LOA --}}
    <div class="rounded-3xl p-4 text-sm" style="background:#EAF2EC; border:1px solid #c3dfc9;">
        <p class="font-bold mb-1" style="color:#0E3D32;">📋 Apa itu LOA?</p>
        <p class="text-slate-600 text-xs leading-relaxed">
            <strong>Letter of Acceptance (LOA)</strong> adalah surat resmi dari instansi yang menyatakan
            Anda diterima magang. Unggah LOA beserta data kontak mentor lapangan dari {{ $application->company->name }}.
            Sistem akan otomatis membuatkan akun mentor setelah disetujui koordinator.
        </p>
    </div>

    {{-- Errors --}}
    @if($errors->any())
        <div class="rounded-3xl px-5 py-3 text-sm text-rose-700" style="background:#FEE2E2; border:1px solid #FCA5A5;">
            @foreach($errors->all() as $e) <p>⚠️ {{ $e }}</p> @endforeach
        </div>
    @endif

    {{-- Form --}}
    <form action="{{ route('applications.loa.upload', $application) }}" method="POST"
          enctype="multipart/form-data"
          class="rounded-3xl p-7 shadow-sm space-y-5" style="background:white; border:1px solid #EAF2EC;">
        @csrf

        {{-- LOA File --}}
        <div class="space-y-2">
            <label class="text-xs font-extrabold uppercase tracking-widest" style="color:#0E3D32;">
                File LOA <span class="text-rose-500">*</span>
            </label>
            <div class="rounded-2xl p-4" style="background:#F8FAF6; border:1px solid #EAF2EC;">
                <input type="file" name="loa_file" accept=".pdf,.jpg,.jpeg,.png" required
                       class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-full
                              file:border-0 file:text-xs file:font-bold file:text-white cursor-pointer"
                       style="file:background:#0E3D32;">
                <p class="text-xs text-slate-400 mt-1.5">PDF / JPG / PNG — maks 5 MB</p>
            </div>
        </div>

        <div class="border-t pt-5" style="border-color:#EAF2EC;">
            <p class="text-xs font-extrabold uppercase tracking-widest mb-4" style="color:#0E3D32;">
                👤 Data Mentor Lapangan dari {{ $application->company->name }}
            </p>

            {{-- Nama Mentor --}}
            <div class="space-y-1.5 mb-4">
                <label for="mentor_name" class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                    Nama Lengkap Mentor <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="mentor_name" name="mentor_name"
                       value="{{ old('mentor_name') }}"
                       placeholder="Contoh: Budi Santoso, S.T."
                       class="w-full text-sm rounded-2xl px-4 py-3 border focus:outline-none transition-all"
                       style="background:#F8FAF6; border-color:#EAF2EC; color:#111;"
                       onfocus="this.style.borderColor='#0E3D32'" onblur="this.style.borderColor='#EAF2EC'">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Email Mentor --}}
                <div class="space-y-1.5">
                    <label for="mentor_email" class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Email Kantor <span class="text-rose-500">*</span>
                    </label>
                    <input type="email" id="mentor_email" name="mentor_email"
                           value="{{ old('mentor_email') }}"
                           placeholder="mentor@perusahaan.co.id"
                           class="w-full text-sm rounded-2xl px-4 py-3 border focus:outline-none transition-all"
                           style="background:#F8FAF6; border-color:#EAF2EC;"
                           onfocus="this.style.borderColor='#0E3D32'" onblur="this.style.borderColor='#EAF2EC'">
                </div>

                {{-- WA Mentor --}}
                <div class="space-y-1.5">
                    <label for="mentor_phone" class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                        No. WhatsApp
                    </label>
                    <input type="text" id="mentor_phone" name="mentor_phone"
                           value="{{ old('mentor_phone') }}"
                           placeholder="08xxxxxxxxxx"
                           class="w-full text-sm rounded-2xl px-4 py-3 border focus:outline-none transition-all"
                           style="background:#F8FAF6; border-color:#EAF2EC;"
                           onfocus="this.style.borderColor='#0E3D32'" onblur="this.style.borderColor='#EAF2EC'">
                </div>
            </div>

            {{-- Jabatan Mentor --}}
            <div class="space-y-1.5 mt-4">
                <label for="mentor_jabatan" class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                    Jabatan di Instansi <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="mentor_jabatan" name="mentor_jabatan"
                       value="{{ old('mentor_jabatan') }}"
                       placeholder="Contoh: Senior Software Engineer"
                       class="w-full text-sm rounded-2xl px-4 py-3 border focus:outline-none transition-all"
                       style="background:#F8FAF6; border-color:#EAF2EC;"
                       onfocus="this.style.borderColor='#0E3D32'" onblur="this.style.borderColor='#EAF2EC'">
            </div>
        </div>

        <button type="submit" class="w-full py-3.5 rounded-full text-sm font-extrabold text-white shadow-xl"
                style="background:linear-gradient(135deg,#0E3D32,#1a6b58);">
            📤 Unggah LOA & Data Mentor
        </button>
    </form>

    <a href="{{ route('dashboard') }}" class="block text-center text-xs text-slate-500 hover:underline mt-2">
        ← Kembali ke Dashboard
    </a>

</div>
</div>
@endsection
