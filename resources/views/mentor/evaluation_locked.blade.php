<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 space-y-5">
    <div class="text-center">
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
            Nilai Terkunci
        </span>
        <h2 class="text-xl font-extrabold text-slate-900 mt-2">Penilaian Telah Dikirim</h2>
        <p class="text-xs text-slate-500 mt-1">
            Dikirim pada {{ $evaluation->mentor_evaluated_at?->translatedFormat('d F Y, H:i') }} WIB
        </p>
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div class="rounded-xl p-4 text-center bg-slate-50 border border-slate-200/80">
            <div class="text-xs text-slate-500 mb-1">Soft Skills</div>
            <div class="text-3xl font-black text-slate-900">{{ $evaluation->mentor_softskills_score }}</div>
        </div>
        <div class="rounded-xl p-4 text-center bg-slate-50 border border-slate-200/80">
            <div class="text-xs text-slate-500 mb-1">Hard Skills</div>
            <div class="text-3xl font-black text-slate-900">{{ $evaluation->mentor_hardskills_score }}</div>
        </div>
    </div>

    <div class="rounded-xl p-4 text-center bg-[#4338ca] text-white">
        <div class="text-xs opacity-80 mb-1">Nilai Akhir Mentor (50%)</div>
        <div class="text-4xl font-black">{{ number_format($evaluation->mentor_final_score, 2) }}</div>
    </div>

    @if($evaluation->mentor_notes)
        <div class="rounded-xl p-4 bg-slate-50 border border-slate-200/80">
            <p class="text-xs font-bold text-slate-700 mb-1">Catatan Evaluasi:</p>
            <p class="text-sm text-slate-600">{{ $evaluation->mentor_notes }}</p>
        </div>
    @endif
</div>
