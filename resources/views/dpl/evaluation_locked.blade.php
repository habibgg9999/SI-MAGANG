<div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 sm:p-8 space-y-6">
    <div class="text-center space-y-2">
        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 whitespace-nowrap shrink-0">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
            </svg>
            Terkunci Permanen
        </span>
        <h2 class="text-base font-semibold tracking-normal text-slate-900">Nilai DPL Sudah Terkunci</h2>
        <p class="text-xs text-slate-600">
            Dikirim pada <span class="font-sans tabular-nums">{{ $evaluation->dpl_evaluated_at?->translatedFormat('d F Y, H:i') }}</span> WIB
        </p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="min-w-0 bg-slate-50/70 rounded-xl border border-slate-200/70 p-4 text-center">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Logbook</p>
            <p class="text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $evaluation->dpl_logbook_score }}</p>
        </div>
        <div class="min-w-0 bg-slate-50/70 rounded-xl border border-slate-200/70 p-4 text-center">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Laporan Akhir</p>
            <p class="text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $evaluation->dpl_report_score }}</p>
        </div>
        <div class="min-w-0 bg-slate-50/70 rounded-xl border border-slate-200/70 p-4 text-center">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Sidang</p>
            <p class="text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $evaluation->dpl_defense_score }}</p>
        </div>
    </div>

    <div class="rounded-2xl p-5 text-center bg-indigo-600 text-white shadow-xs">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-100 mb-1">Nilai DPL Akhir (Bobot 50%)</p>
        <p class="text-2xl font-bold tracking-tight font-sans tabular-nums">{{ number_format((float) $evaluation->dpl_final_score, 2) }}</p>
    </div>

    @if($evaluation->final_combined_score !== null)
        <div class="bg-slate-50/70 rounded-xl border border-slate-200/70 p-4 flex flex-wrap items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nilai Akhir Gabungan</p>
                <p class="text-2xl font-bold tracking-tight font-sans tabular-nums text-indigo-700 mt-0.5">{{ number_format($evaluation->final_combined_score, 2) }}</p>
            </div>
            <div class="text-right min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Huruf Mutu</p>
                <p class="text-2xl font-bold tracking-tight font-sans text-emerald-600 mt-0.5">{{ $evaluation->grade_letter }}</p>
            </div>
        </div>
    @endif

    <div class="pt-2 text-center">
        <a href="{{ route('dpl.dashboard') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition">
            Kembali ke Dashboard DPL
        </a>
    </div>
</div>
