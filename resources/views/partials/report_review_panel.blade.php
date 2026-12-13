@php
    $mentorStatus = $report->mentor_approval_status ?? 'pending';
    $dplStatus    = $report->dpl_approval_status ?? 'pending';

    $pillStyle = fn(string $st) => match($st) {
        'approved' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
        'revision' => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
        default    => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
    };
    $dotStyle = fn(string $st) => match($st) {
        'approved' => 'bg-emerald-500',
        'revision' => 'bg-rose-500',
        default    => 'bg-amber-500',
    };
    $statusLabel = fn(string $st) => match($st) {
        'approved' => 'Disetujui',
        'revision' => 'Perlu Revisi',
        default    => 'Menunggu Review',
    };
@endphp

<div class="bg-white rounded-2xl border border-indigo-200/70 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 sm:p-6 space-y-4">
    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
        <div class="space-y-1.5 min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 max-w-full break-words">
                    {{ $app->group?->name ?? 'Kelompok Magang' }}
                </span>
                <span class="text-xs text-slate-300 shrink-0">&bull;</span>
                <span class="text-xs font-medium text-slate-600 break-words">{{ $app->company?->name ?? 'Mitra Industri' }}</span>
            </div>
            <h3 class="text-base font-semibold tracking-normal text-slate-900 break-words">{{ $report->title }}</h3>
            @if($report->submitted_at)
                <p class="text-xs text-slate-500">
                    Diunggah <span class="font-sans tabular-nums">{{ $report->submitted_at->translatedFormat('d M Y, H:i') }}</span> WIB
                </p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium whitespace-nowrap shrink-0 {{ $pillStyle($mentorStatus) }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $dotStyle($mentorStatus) }}"></span>
                Mentor: {{ $statusLabel($mentorStatus) }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium whitespace-nowrap shrink-0 {{ $pillStyle($dplStatus) }}">
                <span class="w-1.5 h-1.5 rounded-full {{ $dotStyle($dplStatus) }}"></span>
                DPL: {{ $statusLabel($dplStatus) }}
            </span>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
        <a href="{{ route('reports.download', $report) }}"
           class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition whitespace-nowrap shrink-0">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            Unduh Laporan PDF
        </a>

        @if($report->repo_url)
            <a href="{{ $report->repo_url }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl text-xs font-medium text-slate-700 bg-slate-50 border border-slate-200 hover:bg-slate-100 transition whitespace-nowrap shrink-0">
                <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5" />
                </svg>
                Repositori
            </a>
        @endif

        @if($report->demo_url)
            <a href="{{ $report->demo_url }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl text-xs font-medium text-slate-700 bg-slate-50 border border-slate-200 hover:bg-slate-100 transition whitespace-nowrap shrink-0">
                <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                </svg>
                Tautan Demo
            </a>
        @endif
    </div>

    <form action="{{ $reviewRoute }}" method="POST"
          class="bg-slate-50/70 rounded-xl border border-slate-200/70 p-3.5 flex flex-col lg:flex-row gap-2.5 items-stretch lg:items-center">
        @csrf
        <input type="hidden" name="_report_id" value="{{ $report->id }}">
        @php
            $existingFeedback = str_contains((string) $reviewRoute, 'mentor')
                ? ($report->mentor_feedback ?? '')
                : ($report->dpl_feedback ?? '');
            $feedbackValue = (string) old('_report_id') === (string) $report->id
                ? old('feedback', $existingFeedback)
                : $existingFeedback;
        @endphp
        <input type="text" name="feedback" value="{{ $feedbackValue }}"
               placeholder="Catatan / masukan review laporan akhir (opsional untuk setuju, wajib jika revisi)..."
               class="flex-1 min-w-0 h-10 bg-white border border-slate-200 rounded-xl px-3.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="submit" name="status" value="approved"
                    class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition whitespace-nowrap shrink-0">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
                Setujui Laporan
            </button>
            <button type="submit" name="status" value="revision"
                    class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition whitespace-nowrap shrink-0">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                Minta Revisi
            </button>
        </div>
    </form>
</div>
