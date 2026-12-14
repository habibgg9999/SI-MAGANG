@php
    $mentorStatus = $report->mentor_approval_status ?? 'pending';
    $dplStatus    = $report->dpl_approval_status ?? 'pending';
    $author       = $report->user;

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
        <div class="flex items-start gap-3.5 min-w-0 flex-1">
            @if($author?->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($author->avatar))
                <a href="{{ asset('storage/' . $author->avatar) }}" target="_blank" rel="noopener noreferrer"
                   data-lightbox-src="{{ asset('storage/' . $author->avatar) }}"
                   data-lightbox-title="Foto Profil — {{ $author->name }}"
                   title="Klik untuk memperbesar foto profil"
                   class="shrink-0 block rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500/40">
                    <img src="{{ asset('storage/' . $author->avatar) }}" alt="{{ $author->name }}"
                         class="w-11 h-11 rounded-xl object-cover ring-1 ring-slate-200 hover:ring-indigo-400 transition">
                </a>
            @else
                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-700 font-bold text-sm flex items-center justify-center shrink-0 border border-indigo-100">
                    {{ strtoupper(substr($author?->name ?? 'MH', 0, 2)) }}
                </div>
            @endif

            <div class="space-y-1.5 min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    <span class="text-sm font-bold text-slate-900 break-words">{{ $author?->name ?? 'Mahasiswa Magang' }}</span>
                    @if($author?->nim)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono tabular-nums text-[11px] font-medium shrink-0">
                            NIM: {{ $author->nim }}
                        </span>
                    @endif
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
        <a href="{{ route('reports.download', $report) }}" target="_blank" rel="noopener noreferrer"
           class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition whitespace-nowrap shrink-0">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            Unduh Laporan PDF
        </a>

        @if($report->repo_url && preg_match('#^https?://#i', (string) $report->repo_url))
            <a href="{{ $report->repo_url }}" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl text-xs font-semibold text-slate-700 bg-slate-50 border border-slate-200 hover:bg-slate-100 hover:border-indigo-300 transition whitespace-nowrap shrink-0">
                <svg class="w-3.5 h-3.5 text-indigo-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5" />
                </svg>
                Repositori
            </a>
        @endif
    </div>

    {{-- Panel Tambah / Perbarui Tautan Repositori --}}
    <details class="group">
        <summary class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 hover:text-indigo-800 cursor-pointer select-none list-none">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>{{ $report->repo_url ? 'Ubah / Tambah Tautan Repositori' : 'Tambah Tautan Repositori' }}</span>
        </summary>
        <form action="{{ route('reports.links.update', $report) }}" method="POST"
              class="mt-3 p-4 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-3">
            @csrf
            <div class="space-y-1">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-600">URL Repositori (GitHub / GitLab / Pratinjau)</label>
                <input type="url" name="repo_url" value="{{ $report->repo_url }}"
                       placeholder="https://github.com/username/proyek-magang"
                       class="w-full h-9 bg-white border border-slate-200 rounded-xl px-3 text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                    <button type="button"
                            onclick="const f=this.closest('form'); f.querySelector('[name=repo_url]').value='{{ route('reports.repository', $report) }}';"
                            class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-indigo-700 hover:border-indigo-200 font-medium transition">
                        Isi Tautan Pratinjau Bawaan
                    </button>
                </div>
                <button type="submit"
                        class="inline-flex items-center gap-1.5 h-8 px-3.5 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition whitespace-nowrap">
                    Simpan Tautan
                </button>
            </div>
        </form>
    </details>

    @if(in_array($report->defense_status, ['terjadwal', 'selesai'], true))
        <div class="bg-slate-50/70 rounded-xl border border-slate-200/70 px-3.5 py-2.5 flex items-center gap-2 text-xs text-slate-600">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
            </svg>
            <span>Status review terkunci karena sidang akhir telah <strong>{{ $report->defense_status === 'selesai' ? 'selesai dilaksanakan' : 'dijadwalkan' }}</strong>.</span>
        </div>
    @else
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
    @endif
</div>
