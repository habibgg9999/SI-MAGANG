<div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 sm:p-8 space-y-6">
    <div class="text-center space-y-2">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 whitespace-nowrap shrink-0">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
            </svg>
            Nilai Terkunci
        </span>
        <h2 class="text-base font-semibold tracking-normal text-slate-900">Penilaian Telah Dikirim</h2>
        <p class="text-xs text-slate-600">
            Dikirim pada <span class="font-sans tabular-nums">{{ $evaluation->mentor_evaluated_at?->translatedFormat('d F Y, H:i') }}</span> WIB
        </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="min-w-0 rounded-xl p-4 text-center bg-slate-50/70 border border-slate-200/70">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Soft Skills</p>
            <p class="text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $evaluation->mentor_softskills_score }}</p>
        </div>
        <div class="min-w-0 rounded-xl p-4 text-center bg-slate-50/70 border border-slate-200/70">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Hard Skills</p>
            <p class="text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $evaluation->mentor_hardskills_score }}</p>
        </div>
    </div>

    <div class="rounded-2xl p-5 text-center bg-indigo-600 text-white shadow-xs">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-100 mb-1">Nilai Akhir Mentor (Bobot 50%)</p>
        <p class="text-2xl font-bold tracking-tight font-sans tabular-nums">{{ number_format((float) $evaluation->mentor_final_score, 2) }}</p>
    </div>

    @if($evaluation->mentor_notes)
        <div class="rounded-xl p-4 bg-slate-50/70 border border-slate-200/70 space-y-1">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Catatan Evaluasi</p>
            <p class="text-sm text-slate-600 leading-relaxed">{{ $evaluation->mentor_notes }}</p>
        </div>
    @endif
</div>
