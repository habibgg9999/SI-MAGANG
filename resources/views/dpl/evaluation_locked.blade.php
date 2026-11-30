<div class="rounded-3xl bg-white shadow-sm p-6">
    <div class="text-center mb-6">
        <div class="text-4xl mb-2">🔒</div>
        <h2 class="text-xl font-bold" style="color:#0E3D32;">Nilai DPL Sudah Terkunci</h2>
        <p class="text-sm text-gray-500 mt-1">
            Dikirim pada {{ $evaluation->dpl_evaluated_at?->translatedFormat('d F Y, H:i') }} WIB
        </p>
    </div>

    <div class="grid grid-cols-3 gap-3 mb-4">
        <div class="rounded-2xl p-4 text-center" style="background:#EAF2EC;">
            <div class="text-xs text-gray-500 mb-1">Logbook</div>
            <div class="text-2xl font-bold" style="color:#0E3D32;">{{ $evaluation->dpl_logbook_score }}</div>
        </div>
        <div class="rounded-2xl p-4 text-center" style="background:#EAF2EC;">
            <div class="text-xs text-gray-500 mb-1">Laporan</div>
            <div class="text-2xl font-bold" style="color:#0E3D32;">{{ $evaluation->dpl_report_score }}</div>
        </div>
        <div class="rounded-2xl p-4 text-center" style="background:#EAF2EC;">
            <div class="text-xs text-gray-500 mb-1">Sidang</div>
            <div class="text-2xl font-bold" style="color:#0E3D32;">{{ $evaluation->dpl_defense_score }}</div>
        </div>
    </div>

    <div class="rounded-2xl p-4 text-center mb-4" style="background:#0E3D32; color:white;">
        <div class="text-xs opacity-70 mb-1">Nilai DPL Akhir (50%)</div>
        <div class="text-4xl font-bold">{{ number_format($evaluation->dpl_final_score, 2) }}</div>
    </div>

    @if($evaluation->final_combined_score)
    <div class="rounded-2xl p-4 flex items-center justify-between" style="background:#EAF2EC;">
        <div>
            <p class="text-xs text-gray-500">Nilai Akhir Gabungan</p>
            <p class="text-2xl font-bold" style="color:#0E3D32;">{{ number_format($evaluation->final_combined_score, 2) }}</p>
        </div>
        <div class="text-right">
            <p class="text-xs text-gray-500">Huruf Mutu</p>
            <p class="text-3xl font-bold" style="color:#0E3D32;">{{ $evaluation->grade_letter }}</p>
        </div>
    </div>
    @endif
</div>
