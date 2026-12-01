@extends('layouts.app')
@section('title', 'Unggah LOA & Data Mentor — SIMAGANG')

@section('content')
<div style="background:#F8FAFC; min-height:100vh;" class="px-4 py-10">
<div class="max-w-xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="text-center space-y-1 mb-2">
        <div class="w-14 h-14 rounded-full mx-auto flex items-center justify-center shadow-lg mb-3"
             style="background:linear-gradient(135deg,#4338ca,#3730a3);">
            <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
        </div>
        <h1 class="text-2xl font-black tracking-tight" style="color:#4338ca;">Unggah LOA & Data Mentor</h1>
        <p class="text-sm text-slate-500">
            Instansi: <strong>{{ $application->company->name }}</strong> &bull;
            Kelompok: <strong>{{ $application->group->name }}</strong>
        </p>
    </div>

    {{-- Info LOA --}}
    <div class="rounded-3xl p-4 text-sm" style="background:#e2e8f0; border:1px solid #c3dfc9;">
        <p class="font-bold mb-1" style="color:#4338ca;">📋 Unggah Jawaban / Surat dari Instansi</p>
        <p class="text-slate-600 text-xs leading-relaxed">
            Pilih keputusan dari <strong>{{ $application->company->name }}</strong>. Jika <strong>Diterima</strong>, unggah Letter of Acceptance (LOA) beserta data mentor lapangan. Jika <strong>Ditolak</strong>, tetap unggah bukti surat penolakan agar kelompok dapat langsung mencari instansi magang lain.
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
          class="rounded-3xl p-7 shadow-sm space-y-5" style="background:white; border:1px solid #e2e8f0;">
        @csrf

        {{-- Pilihan Keputusan Instansi --}}
        <div class="space-y-2">
            <label class="text-xs font-extrabold uppercase tracking-widest" style="color:#4338ca;">
                Keputusan dari Instansi <span class="text-rose-500">*</span>
            </label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <label class="cursor-pointer rounded-2xl p-3.5 border border-slate-200 has-checked:border-emerald-500 has-checked:bg-emerald-50 transition-all">
                    <input type="radio" name="decision" value="diterima" class="sr-only" {{ old('decision', 'diterima') === 'diterima' ? 'checked' : '' }} onchange="toggleDecisionMode('diterima')">
                    <span class="block font-bold text-emerald-700">✅ Diterima Instansi (LOA)</span>
                    <span class="block text-[11px] text-slate-500 mt-0.5">Unggah LOA + isi data mentor lapangan.</span>
                </label>
                <label class="cursor-pointer rounded-2xl p-3.5 border border-slate-200 has-checked:border-rose-500 has-checked:bg-rose-50 transition-all">
                    <input type="radio" name="decision" value="ditolak" class="sr-only" {{ old('decision') === 'ditolak' ? 'checked' : '' }} onchange="toggleDecisionMode('ditolak')">
                    <span class="block font-bold text-rose-700">❌ Ditolak Instansi</span>
                    <span class="block text-[11px] text-slate-500 mt-0.5">Tetap unggah surat penolakan &amp; cari tempat lain.</span>
                </label>
            </div>
        </div>

        {{-- LOA File --}}
        <div class="space-y-2">
            <label id="file-label" class="text-xs font-extrabold uppercase tracking-widest" style="color:#4338ca;">
                File LOA / Bukti Balasan Instansi <span class="text-rose-500">*</span>
            </label>
            <div class="rounded-2xl p-4" style="background:#F8FAFC; border:1px solid #e2e8f0;">
                <input type="file" name="loa_file" accept=".pdf,.jpg,.jpeg,.png" required
                       class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-full
                              file:border-0 file:text-xs file:font-bold file:text-white cursor-pointer"
                       style="file:background:#4338ca;">
                <p class="text-xs text-slate-400 mt-1.5">PDF / JPG / PNG — maks 5 MB</p>
            </div>
        </div>

        <div id="rejection-reason-box" class="hidden space-y-1.5">
            <label for="rejection_reason" class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                Catatan Penolakan Instansi (Opsional)
            </label>
            <textarea id="rejection_reason" name="rejection_reason" rows="2" placeholder="Contoh: Kuota perusahaan sudah penuh untuk periode ini..."
                      class="w-full text-sm rounded-2xl px-4 py-3 border focus:outline-none"
                      style="background:#F8FAFC; border-color:#e2e8f0;">{{ old('rejection_reason') }}</textarea>
        </div>

        <div id="mentor-fields-box" class="border-t pt-5" style="border-color:#e2e8f0;">
            <p class="text-xs font-extrabold uppercase tracking-widest mb-4" style="color:#4338ca;">
                👤 Data Mentor Lapangan dari {{ $application->company->name }} <span class="font-normal text-slate-400 normal-case">(Opsional, dapat diisi menyusul)</span>
            </p>

            {{-- Nama Mentor --}}
            <div class="space-y-1.5 mb-4">
                <label for="mentor_name" class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                    Nama Lengkap Mentor
                </label>
                <input type="text" id="mentor_name" name="mentor_name"
                       value="{{ old('mentor_name') }}"
                       placeholder="Contoh: Budi Santoso, S.T."
                       class="w-full text-sm rounded-2xl px-4 py-3 border focus:outline-none transition-all"
                       style="background:#F8FAFC; border-color:#e2e8f0; color:#111;"
                       onfocus="this.style.borderColor='#4338ca'" onblur="this.style.borderColor='#e2e8f0'">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Email Mentor --}}
                <div class="space-y-1.5">
                    <label for="mentor_email" class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Email Kantor
                    </label>
                    <input type="email" id="mentor_email" name="mentor_email"
                           value="{{ old('mentor_email') }}"
                           placeholder="mentor@perusahaan.co.id"
                           class="w-full text-sm rounded-2xl px-4 py-3 border focus:outline-none transition-all"
                           style="background:#F8FAFC; border-color:#e2e8f0;"
                           onfocus="this.style.borderColor='#4338ca'" onblur="this.style.borderColor='#e2e8f0'">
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
                           style="background:#F8FAFC; border-color:#e2e8f0;"
                           onfocus="this.style.borderColor='#4338ca'" onblur="this.style.borderColor='#e2e8f0'">
                </div>
            </div>

            {{-- Jabatan Mentor --}}
            <div class="space-y-1.5 mt-4">
                <label for="mentor_jabatan" class="text-xs font-bold text-slate-700 uppercase tracking-wider">
                    Jabatan di Instansi
                </label>
                <input type="text" id="mentor_jabatan" name="mentor_jabatan"
                       value="{{ old('mentor_jabatan') }}"
                       placeholder="Contoh: Senior Software Engineer"
                       class="w-full text-sm rounded-2xl px-4 py-3 border focus:outline-none transition-all"
                       style="background:#F8FAFC; border-color:#e2e8f0;"
                       onfocus="this.style.borderColor='#4338ca'" onblur="this.style.borderColor='#e2e8f0'">
            </div>
        </div>

        <button type="submit" id="loa-submit-btn" class="w-full py-3.5 rounded-full text-sm font-extrabold text-white shadow-xl"
                style="background:linear-gradient(135deg,#4338ca,#3730a3);">
            📤 Simpan &amp; Kirim Hasil Instansi
        </button>
    </form>

    <a href="{{ route('dashboard') }}" class="block text-center text-xs text-slate-500 hover:underline mt-2">
        ← Kembali ke Dashboard
    </a>

</div>
</div>
<script>
function toggleDecisionMode(mode) {
    const mentorBox = document.getElementById('mentor-fields-box');
    const rejectBox = document.getElementById('rejection-reason-box');
    const fileLabel = document.getElementById('file-label');
    if (mode === 'ditolak') {
        mentorBox?.classList.add('hidden');
        rejectBox?.classList.remove('hidden');
        if (fileLabel) fileLabel.innerHTML = 'Surat / Bukti Penolakan Instansi <span class="text-rose-500">*</span>';
    } else {
        mentorBox?.classList.remove('hidden');
        rejectBox?.classList.add('hidden');
        if (fileLabel) fileLabel.innerHTML = 'File LOA Penerimaan Instansi <span class="text-rose-500">*</span>';
    }
}
document.addEventListener('DOMContentLoaded', () => {
    const checked = document.querySelector('input[name="decision"]:checked');
    if (checked) toggleDecisionMode(checked.value);
});
</script>
@endsection
