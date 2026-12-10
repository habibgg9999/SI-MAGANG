@extends('layouts.app')
@section('title', 'Unggah LoA (Surat Diterima) & Data Mentor — SIMAGANG')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    <div class="max-w-2xl mx-auto space-y-6">

        {{-- Header --}}
        <div class="text-center space-y-1.5">
            <div class="w-12 h-12 rounded-2xl bg-indigo-600 text-white mx-auto flex items-center justify-center shadow-xs mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600 block">Konfirmasi Hasil Instansi</span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Unggah LoA (Surat Diterima) &amp; Data Mentor</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mx-auto">
                Instansi: <strong class="font-semibold text-slate-800">{{ $application->company->name }}</strong> &bull;
                Kelompok: <strong class="font-semibold text-slate-800">{{ $application->group->name }}</strong>
            </p>
        </div>

        {{-- Info LoA --}}
        <div class="rounded-2xl p-4 bg-indigo-50/70 ring-1 ring-inset ring-indigo-600/20 flex items-start gap-3 text-xs">
            <svg class="w-4 h-4 text-indigo-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div class="space-y-1">
                <p class="font-bold text-indigo-900">Unggah Jawaban Resmi dari Instansi</p>
                <p class="text-indigo-900/80 leading-relaxed">
                    Pilih keputusan dari <strong>{{ $application->company->name }}</strong>. Jika <strong>Diterima</strong>, unggah LoA (Surat Diterima) beserta data Pembimbing Lapangan (Mentor Industri). Jika <strong>Ditolak</strong>, unggah bukti penolakan agar kelompok dapat memilih instansi baru.
                </p>
            </div>
        </div>

        {{-- Errors --}}
        @if($errors->any())
            <div class="rounded-2xl px-5 py-3.5 bg-rose-50 ring-1 ring-inset ring-rose-600/20 text-xs text-rose-800 space-y-1">
                @foreach($errors->all() as $e)
                    <p>&bull; {{ $e }}</p>
                @endforeach
            </div>
        @endif

        {{-- Form --}}
        <form action="{{ route('applications.loa.upload', $application) }}" method="POST"
              enctype="multipart/form-data"
              class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-7 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-5">
            @csrf

            {{-- Pilihan Keputusan Instansi (Tab Cards) --}}
            <div class="space-y-2">
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                    Keputusan dari Instansi <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <label class="cursor-pointer rounded-xl p-3.5 border border-slate-200 bg-slate-50/70 has-checked:border-emerald-500 has-checked:bg-emerald-50/80 has-checked:ring-2 has-checked:ring-emerald-500/20 transition-all">
                        <input type="radio" name="decision" value="diterima" class="sr-only" {{ old('decision', 'diterima') === 'diterima' ? 'checked' : '' }} onchange="toggleDecisionMode('diterima')">
                        <span class="flex items-center gap-1.5 font-bold text-emerald-700">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Diterima Instansi &mdash; LoA (Surat Diterima)</span>
                        </span>
                        <span class="block text-[11px] text-slate-500 mt-1">Unggah LoA (Surat Diterima) &amp; isi data Mentor Industri.</span>
                    </label>
                    <label class="cursor-pointer rounded-xl p-3.5 border border-slate-200 bg-slate-50/70 has-checked:border-rose-500 has-checked:bg-rose-50/80 has-checked:ring-2 has-checked:ring-rose-500/20 transition-all">
                        <input type="radio" name="decision" value="ditolak" class="sr-only" {{ old('decision') === 'ditolak' ? 'checked' : '' }} onchange="toggleDecisionMode('ditolak')">
                        <span class="flex items-center gap-1.5 font-bold text-rose-700">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Ditolak Instansi</span>
                        </span>
                        <span class="block text-[11px] text-slate-500 mt-1">Unggah bukti penolakan &amp; ajukan mitra baru.</span>
                    </label>
                </div>
            </div>

            {{-- LoA File --}}
            <div class="space-y-1.5">
                <label id="file-label" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    Berkas LoA (Surat Diterima) / Bukti Balasan Instansi <span class="text-rose-500">*</span>
                </label>
                <div class="rounded-xl p-3.5 bg-slate-50/70 border border-slate-200">
                    <input type="file" name="loa_file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" required
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-600 file:text-white hover:file:bg-indigo-700 cursor-pointer">
                    <p class="text-[11px] text-slate-400 mt-2">PDF / JPG / PNG / WEBP / DOC / DOCX &mdash; maks. 5 MB</p>
                </div>
            </div>

            <div id="rejection-reason-box" class="hidden space-y-1.5">
                <label for="rejection_reason" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                    Catatan Penolakan Instansi (Opsional)
                </label>
                <textarea id="rejection_reason" name="rejection_reason" rows="2" placeholder="Contoh: Kuota perusahaan sudah penuh untuk periode ini..."
                          class="w-full text-sm rounded-xl px-3.5 py-2.5 bg-slate-50/70 focus:bg-white border border-slate-200 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">{{ old('rejection_reason') }}</textarea>
            </div>

            <div id="mentor-fields-box" class="border-t border-slate-100 pt-5 space-y-4">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-700">
                        Data Mentor Lapangan dari {{ $application->company->name }} <span class="font-normal text-slate-400 normal-case">(Opsional, dapat diisi menyusul)</span>
                    </p>
                </div>

                <div class="space-y-1.5">
                    <label for="mentor_name" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        Nama Lengkap Mentor
                    </label>
                    <input type="text" id="mentor_name" name="mentor_name"
                           value="{{ old('mentor_name') }}"
                           placeholder="Contoh: Budi Santoso, S.T."
                           class="w-full text-sm rounded-xl px-3.5 py-2.5 bg-slate-50/70 focus:bg-white border border-slate-200 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="mentor_email" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                            Email Kantor
                        </label>
                        <input type="email" id="mentor_email" name="mentor_email"
                               value="{{ old('mentor_email') }}"
                               placeholder="mentor@perusahaan.co.id"
                               class="w-full text-sm rounded-xl px-3.5 py-2.5 bg-slate-50/70 focus:bg-white border border-slate-200 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    </div>

                    <div class="space-y-1.5">
                        <label for="mentor_phone" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                            No. WhatsApp
                        </label>
                        <input type="text" id="mentor_phone" name="mentor_phone"
                               value="{{ old('mentor_phone') }}"
                               placeholder="08xxxxxxxxxx"
                               class="w-full text-sm tabular-nums rounded-xl px-3.5 py-2.5 bg-slate-50/70 focus:bg-white border border-slate-200 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="mentor_jabatan" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        Jabatan di Instansi
                    </label>
                    <input type="text" id="mentor_jabatan" name="mentor_jabatan"
                           value="{{ old('mentor_jabatan') }}"
                           placeholder="Contoh: Senior Software Engineer"
                           class="w-full text-sm rounded-xl px-3.5 py-2.5 bg-slate-50/70 focus:bg-white border border-slate-200 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                </div>
            </div>

            <button type="submit" id="loa-submit-btn"
                    class="w-full py-2.5 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all">
                Simpan &amp; Kirim Hasil Instansi
            </button>
        </form>

        <div class="text-center">
            <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Kembali ke Dashboard</span>
            </a>
        </div>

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
        if (fileLabel) fileLabel.innerHTML = 'Berkas LoA (Surat Diterima) Instansi <span class="text-rose-500">*</span>';
    }
}
document.addEventListener('DOMContentLoaded', () => {
    const checked = document.querySelector('input[name="decision"]:checked');
    if (checked) toggleDecisionMode(checked.value);
});
</script>
@endsection
