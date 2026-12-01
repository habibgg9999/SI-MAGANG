@extends('layouts.app')

@section('title', 'Form Penilaian Mentor — SIMAGANG')

@section('content')
<div class="px-6 sm:px-8 pt-6 pb-12 space-y-6 max-w-3xl">

    <div>
        <a href="{{ route('mentor.dashboard') }}" class="text-xs font-semibold text-indigo-600 hover:underline">&larr; Kembali ke Portal Mentor</a>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-2">Formulir Penilaian Mentor</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Mahasiswa: <strong class="text-slate-800">{{ $student->name }}</strong> ({{ $student->nim ?? '-' }})
        </p>
    </div>

    @if($isLocked)
        @include('mentor.evaluation_locked', ['evaluation' => $evaluation])
    @else
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-6">
            <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800 leading-relaxed">
                <strong>Perhatian:</strong> Setelah nilai dikirim, nilai <strong>terkunci dan tidak dapat diubah lagi</strong>. Pastikan seluruh komponen penilaian sudah sesuai.
            </div>

            <form action="{{ route('mentor.evaluate.submit', [$application, $student]) }}" method="POST" class="space-y-6">
                @csrf

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Nilai Soft Skills (0–100)
                    </label>
                    <div class="flex items-center gap-4">
                        <input type="range" name="mentor_softskills_score" min="0" max="100" value="{{ old('mentor_softskills_score', 75) }}"
                               oninput="updateScore('softskills', this.value)"
                               class="flex-1 accent-indigo-600">
                        <span id="softskills-val" class="w-12 text-center text-lg font-black text-indigo-700">{{ old('mentor_softskills_score', 75) }}</span>
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Komunikasi, kedisiplinan, inisiatif, kerja tim, dan etika profesional.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Nilai Hard Skills (0–100)
                    </label>
                    <div class="flex items-center gap-4">
                        <input type="range" name="mentor_hardskills_score" min="0" max="100" value="{{ old('mentor_hardskills_score', 75) }}"
                               oninput="updateScore('hardskills', this.value)"
                               class="flex-1 accent-indigo-600">
                        <span id="hardskills-val" class="w-12 text-center text-lg font-black text-indigo-700">{{ old('mentor_hardskills_score', 75) }}</span>
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Kompetensi teknis, kualitas hasil kerja, dan ketuntasan tugas.</p>
                </div>

                <div class="rounded-xl p-4 bg-indigo-50/70 border border-indigo-200/80 text-center">
                    <div class="text-xs font-semibold text-indigo-700 mb-1">Preview Nilai Akhir Mentor (Bobot 50%)</div>
                    <div class="text-3xl font-black text-indigo-900" id="avg-preview">75.00</div>
                    <div class="text-[11px] text-indigo-600 mt-1">= (Soft Skills + Hard Skills) / 2</div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Catatan / Komentar <span class="text-slate-400 font-normal normal-case">(opsional)</span>
                    </label>
                    <textarea name="mentor_notes" rows="4" placeholder="Tuliskan catatan evaluasi kinerja mahasiswa..."
                              class="w-full border border-slate-300 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">{{ old('mentor_notes') }}</textarea>
                </div>

                <button type="submit" onclick="return confirm('Kirim nilai? Nilai tidak dapat diubah setelah dikirim.')"
                        class="w-full py-3 rounded-xl font-bold text-white text-sm shadow-sm bg-[#4338ca] hover:bg-[#3730a3] transition-colors">
                    Kirim & Kunci Penilaian
                </button>
            </form>
        </div>
    @endif

</div>

<script>
function updateScore(type, val) {
    document.getElementById(type + '-val').textContent = val;
    const soft = parseInt(document.querySelector('[name="mentor_softskills_score"]').value) || 0;
    const hard = parseInt(document.querySelector('[name="mentor_hardskills_score"]').value) || 0;
    document.getElementById('avg-preview').textContent = ((soft + hard) / 2).toFixed(2);
}
</script>
@endsection
