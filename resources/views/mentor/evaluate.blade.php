@extends('layouts.app')

@section('title', 'Form Penilaian Mentor')

@section('content')
<div class="min-h-screen" style="background:#F8FAF6;">
<div class="max-w-2xl mx-auto px-4 py-8">

    <div class="mb-6">
        <a href="{{ route('mentor.dashboard') }}" class="text-sm font-medium" style="color:#0E3D32;">← Kembali ke Dashboard</a>
        <h1 class="text-2xl font-bold mt-2" style="color:#0E3D32;">📊 Formulir Penilaian</h1>
        <p class="text-sm text-gray-500 mt-1">Mahasiswa: <strong>{{ $student->name }}</strong> ({{ $student->nim ?? '-' }})</p>
    </div>

    @if($isLocked)
        @include('mentor.evaluation_locked', ['evaluation' => $evaluation])
    @else

    <div class="rounded-3xl bg-white shadow-sm p-6">
        <div class="mb-5 p-4 rounded-2xl bg-amber-50 border border-amber-200">
            <p class="text-sm text-amber-700">
                ⚠️ <strong>Perhatian:</strong> Setelah nilai dikirim, nilai <strong>tidak dapat diubah lagi</strong>.
                Pastikan nilai sudah benar sebelum menekan tombol kirim.
            </p>
        </div>

        <form action="{{ route('mentor.evaluate.submit', [$application, $student]) }}" method="POST">
            @csrf

            <div class="mb-6">
                <label class="block text-sm font-bold mb-2" style="color:#0E3D32;">
                    Nilai Soft Skills (0–100)
                </label>
                <div class="flex items-center gap-4">
                    <input type="range" name="mentor_softskills_score" min="0" max="100" value="75"
                           oninput="updateScore('softskills', this.value)"
                           class="flex-1 accent-green-800">
                    <span id="softskills-val" class="w-12 text-center text-lg font-bold" style="color:#0E3D32;">75</span>
                </div>
                <p class="text-xs text-gray-400 mt-1">Komunikasi, kedisiplinan, inisiatif, kerja tim, dll.</p>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-bold mb-2" style="color:#0E3D32;">
                    Nilai Hard Skills (0–100)
                </label>
                <div class="flex items-center gap-4">
                    <input type="range" name="mentor_hardskills_score" min="0" max="100" value="75"
                           oninput="updateScore('hardskills', this.value)"
                           class="flex-1 accent-green-800">
                    <span id="hardskills-val" class="w-12 text-center text-lg font-bold" style="color:#0E3D32;">75</span>
                </div>
                <p class="text-xs text-gray-400 mt-1">Kompetensi teknis, kualitas kerja, penyelesaian tugas, dll.</p>
            </div>

            {{-- Preview Nilai Mentor --}}
            <div class="rounded-2xl p-4 mb-6 text-center" style="background:#EAF2EC;">
                <div class="text-xs text-gray-500 mb-1">Preview Nilai Mentor (rata-rata)</div>
                <div class="text-3xl font-bold" style="color:#0E3D32;" id="avg-preview">75.00</div>
                <div class="text-xs text-gray-400 mt-1">= (Soft Skills + Hard Skills) / 2</div>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-bold mb-2" style="color:#0E3D32;">
                    Catatan / Komentar <span class="text-gray-400 font-normal">(opsional)</span>
                </label>
                <textarea name="mentor_notes" rows="4" placeholder="Tuliskan catatan evaluasi untuk mahasiswa..."
                          class="w-full border rounded-2xl px-4 py-3 text-sm resize-none focus:outline-none" style="border-color:#EAF2EC;"></textarea>
            </div>

            <button type="submit" onclick="return confirm('Kirim nilai? Nilai tidak dapat diubah setelah dikirim.')"
                    class="w-full py-3 rounded-full font-bold text-white text-sm shadow" style="background:#0E3D32;">
                📤 Kirim Penilaian
            </button>
        </form>
    </div>

    @endif

</div>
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
