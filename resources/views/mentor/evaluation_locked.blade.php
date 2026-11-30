<div class="rounded-3xl bg-white shadow-sm p-6">
    <div class="text-center mb-6">
        <div class="text-4xl mb-2">🔒</div>
        <h2 class="text-xl font-bold" style="color:#0E3D32;">Nilai Sudah Terkunci</h2>
        <p class="text-sm text-gray-500 mt-1">
            Dikirim pada {{ $evaluation->mentor_evaluated_at?->translatedFormat('d F Y, H:i') }} WIB
        </p>
    </div>

    <div class="grid grid-cols-2 gap-4 mb-4">
        <div class="rounded-2xl p-4 text-center" style="background:#EAF2EC;">
            <div class="text-xs text-gray-500 mb-1">Soft Skills</div>
            <div class="text-3xl font-bold" style="color:#0E3D32;">{{ $evaluation->mentor_softskills_score }}</div>
        </div>
        <div class="rounded-2xl p-4 text-center" style="background:#EAF2EC;">
            <div class="text-xs text-gray-500 mb-1">Hard Skills</div>
            <div class="text-3xl font-bold" style="color:#0E3D32;">{{ $evaluation->mentor_hardskills_score }}</div>
        </div>
    </div>

    <div class="rounded-2xl p-4 text-center mb-4" style="background:#0E3D32; color:white;">
        <div class="text-xs opacity-70 mb-1">Nilai Mentor Akhir (50%)</div>
        <div class="text-4xl font-bold">{{ number_format($evaluation->mentor_final_score, 2) }}</div>
    </div>

    @if($evaluation->mentor_notes)
    <div class="rounded-2xl p-4" style="background:#F8FAF6; border:1px solid #EAF2EC;">
        <p class="text-xs font-semibold text-gray-600 mb-1">Catatan:</p>
        <p class="text-sm text-gray-700">{{ $evaluation->mentor_notes }}</p>
    </div>
    @endif
</div>
