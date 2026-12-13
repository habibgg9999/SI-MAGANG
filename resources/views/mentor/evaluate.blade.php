@extends('layouts.app')

@section('title', 'Form Penilaian Mentor')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    <div class="max-w-3xl mx-auto space-y-6">
    <div class="min-w-0 space-y-1.5">
        <a href="{{ route('mentor.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Portal Mentor
        </a>
        <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">Pembimbing Lapangan (Mentor Industri)</p>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Formulir Penilaian Mentor</h1>
        <p class="text-sm text-slate-600 leading-relaxed max-w-2xl break-words">
            Mahasiswa: <span class="font-semibold text-slate-800">{{ $student->name }}</span>
            <span class="font-mono tabular-nums text-xs text-slate-500">({{ $student->nim ?? '-' }})</span>
        </p>
    </div>

    @if($isLocked)
        @include('mentor.evaluation_locked', ['evaluation' => $evaluation])
    @else
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 sm:p-8 space-y-6">
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200/80 text-xs text-amber-800 flex items-start gap-2.5 leading-relaxed">
                <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
                <span><strong>Perhatian:</strong> Setelah nilai dikirim, nilai <strong>terkunci dan tidak dapat diubah lagi</strong>. Pastikan seluruh komponen penilaian sudah sesuai.</span>
            </div>

            <form action="{{ route('mentor.evaluate.submit', [$application, $student]) }}" method="POST" class="space-y-6"
                  data-confirm="Kirim nilai? Nilai tidak dapat diubah setelah dikirim.">
                @csrf

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-sm font-semibold text-slate-800">Nilai Soft Skills (<span class="font-sans tabular-nums">0–100</span>)</label>
                        <span id="softskills-val" class="text-lg font-bold font-sans tabular-nums text-indigo-600">{{ old('mentor_softskills_score', 75) }}</span>
                    </div>
                    <input type="range" name="mentor_softskills_score" min="0" max="100" value="{{ old('mentor_softskills_score', 75) }}"
                           oninput="updateScore('softskills', this.value)"
                           class="w-full accent-indigo-600 cursor-pointer">
                    <p class="text-xs text-slate-500 mt-1">Komunikasi, kedisiplinan, inisiatif, kerja tim, dan etika profesional.</p>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-sm font-semibold text-slate-800">Nilai Hard Skills (<span class="font-sans tabular-nums">0–100</span>)</label>
                        <span id="hardskills-val" class="text-lg font-bold font-sans tabular-nums text-indigo-600">{{ old('mentor_hardskills_score', 75) }}</span>
                    </div>
                    <input type="range" name="mentor_hardskills_score" min="0" max="100" value="{{ old('mentor_hardskills_score', 75) }}"
                           oninput="updateScore('hardskills', this.value)"
                           class="w-full accent-indigo-600 cursor-pointer">
                    <p class="text-xs text-slate-500 mt-1">Kompetensi teknis, kualitas hasil kerja, dan ketuntasan tugas.</p>
                </div>

                <div class="rounded-2xl p-5 bg-indigo-50/70 border border-indigo-200/80 text-center">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-700 mb-1">Pratinjau Nilai Akhir Mentor (Bobot 50%)</p>
                    <p class="text-2xl font-bold tracking-tight font-sans tabular-nums text-indigo-900" id="avg-preview">75.00</p>
                    <p class="text-[11px] text-indigo-600 mt-1">= (Soft Skills + Hard Skills) / 2</p>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Catatan / Komentar <span class="text-slate-400 font-normal normal-case">(opsional)</span>
                    </label>
                    <textarea name="mentor_notes" rows="4" placeholder="Tuliskan catatan evaluasi kinerja mahasiswa..."
                              class="w-full bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">{{ old('mentor_notes') }}</textarea>
                </div>

                <button type="submit"
                        class="w-full h-11 rounded-xl font-semibold text-sm text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition whitespace-nowrap">
                    Kirim &amp; Kunci Penilaian
                </button>
            </form>
        </div>
    @endif
    </div>
</div>

<script>
function updateScore(type, val) {
    if (type && document.getElementById(type + '-val')) {
        document.getElementById(type + '-val').textContent = val;
    }
    const softEl = document.querySelector('[name="mentor_softskills_score"]');
    const hardEl = document.querySelector('[name="mentor_hardskills_score"]');
    if (!softEl || !hardEl) return;
    const soft = parseInt(softEl.value) || 0;
    const hard = parseInt(hardEl.value) || 0;
    const avgEl = document.getElementById('avg-preview');
    if (avgEl) avgEl.textContent = ((soft + hard) / 2).toFixed(2);
}
document.addEventListener('DOMContentLoaded', () => updateScore());
</script>
@endsection
