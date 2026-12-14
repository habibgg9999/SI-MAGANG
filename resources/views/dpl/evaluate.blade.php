@extends('layouts.app')

@section('title', 'Penilaian Sidang DPL')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    <div class="max-w-4xl mx-auto space-y-6">
    {{-- Header --}}
    <div class="min-w-0 space-y-1.5">
        <a href="{{ route('dpl.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition-colors">
            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Dashboard DPL
        </a>
        <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">Dosen Pembimbing Lapangan (DPL)</p>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Formulir Penilaian Sidang DPL</h1>
        <p class="text-sm text-slate-600 leading-relaxed max-w-2xl break-words">
            Mahasiswa: <span class="font-semibold text-slate-800">{{ $student->name }}</span>
            <span class="font-mono tabular-nums text-xs text-slate-500">({{ $student->nim ?? '-' }})</span>
            <span class="mx-1.5 text-slate-300">&bull;</span>
            <span>{{ $application->company?->name ?? '-' }}</span>
        </p>
    </div>

    @if($isLocked)
        @include('dpl.evaluation_locked', ['evaluation' => $evaluation])
    @else
        {{-- Referensi Nilai Mentor --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-4">
            @if($evaluation?->mentor_evaluated_at)
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nilai Mentor Industri (50%)</p>
                    <p class="text-xs text-slate-500 mt-0.5">Nilai DPL (50%) akan otomatis digabungkan saat disimpan.</p>
                </div>
                <span class="text-2xl font-bold tracking-tight font-sans tabular-nums text-emerald-600 shrink-0">
                    {{ number_format((float) $evaluation->mentor_final_score, 2) }}
                </span>
            @else
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-slate-800">Pembimbing Lapangan (Mentor Industri) Belum Mengirim Nilai</p>
                    <p class="text-xs text-slate-500 mt-0.5">Anda tetap dapat mengisi dan mengunci nilai DPL secara independen.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 whitespace-nowrap shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    Independen
                </span>
            @endif
        </div>

        {{-- Ringkasan Logbook --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-base font-semibold tracking-normal text-slate-900">Riwayat Logbook Harian</h2>
                    <p class="text-xs text-slate-600">Tinjauan aktivitas dan dokumentasi lapangan mahasiswa</p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-semibold font-sans tabular-nums bg-indigo-50 text-indigo-700 whitespace-nowrap shrink-0">
                    {{ $logbooks->count() }} entri
                </span>
            </div>

            @if($logbooks->isEmpty())
                <div class="py-8 px-6 text-center text-xs text-slate-500">Belum ada catatan logbook harian yang diunggah mahasiswa.</div>
            @else
                <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                    @foreach($logbooks as $log)
                        <div class="px-6 py-3.5 flex items-start justify-between gap-4">
                            <div class="space-y-1 flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-semibold font-sans tabular-nums text-slate-800">{{ \Carbon\Carbon::parse($log->date)->translatedFormat('d M Y') }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold uppercase bg-slate-100 text-slate-600 whitespace-nowrap shrink-0">{{ $log->attendance_status }}</span>
                                    @if($log->is_acknowledged)
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 whitespace-nowrap shrink-0">Diakui Mentor</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-600 leading-relaxed break-words">{{ $log->activity_description }}</p>
                            </div>
                            @if($log->photo_proof && \Illuminate\Support\Facades\Storage::disk('public')->exists($log->photo_proof))
                                <a href="{{ asset('storage/' . $log->photo_proof) }}" target="_blank" rel="noopener noreferrer"
                                   data-lightbox-src="{{ asset('storage/' . $log->photo_proof) }}"
                                   data-lightbox-title="Bukti Logbook — {{ $student->name }} ({{ \Carbon\Carbon::parse($log->date)->translatedFormat('d M Y') }})"
                                   title="Klik untuk memperbesar foto bukti"
                                   class="shrink-0 group block">
                                    <img src="{{ asset('storage/' . $log->photo_proof) }}" alt="Bukti Logbook {{ $student->name }}"
                                         class="h-14 w-20 object-cover rounded-xl border border-slate-200 group-hover:border-indigo-400 hover:opacity-95 transition">
                                </a>
                            @elseif($log->photo_proof)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-500 text-[11px] font-medium border border-slate-200/80 shrink-0 whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                    </svg>
                                    Foto tidak tersedia
                                </span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Form Penilaian DPL --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 sm:p-8 space-y-6">
            <div class="rounded-xl bg-amber-50 border border-amber-200/80 p-4 text-xs text-amber-800 flex items-start gap-2.5">
                <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
                <span><strong>Perhatian:</strong> Setelah dikirim, nilai DPL akan langsung <strong>dikunci secara permanen</strong> dan tidak dapat diubah kembali.</span>
            </div>

            <form action="{{ route('dpl.evaluate.submit', [$application, $student]) }}" method="POST" class="space-y-6"
                  data-confirm="Kirim dan kunci nilai DPL sekarang? Nilai tidak dapat diubah setelah dikirim.">
                @csrf

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="logbook-score" class="text-sm font-semibold text-slate-800">1. Nilai Kelengkapan Logbook</label>
                        <span id="logbook-val" class="text-lg font-bold font-sans tabular-nums text-indigo-600">75</span>
                    </div>
                    <input type="range" name="dpl_logbook_score" min="0" max="100" value="{{ old('dpl_logbook_score', 75) }}"
                           oninput="recalc()" id="logbook-score" class="w-full accent-indigo-600 cursor-pointer">
                    <p class="text-xs text-slate-500 mt-1">Kelengkapan &amp; konsistensi logbook harian</p>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="report-score" class="text-sm font-semibold text-slate-800">2. Nilai Laporan Akhir</label>
                        <span id="report-val" class="text-lg font-bold font-sans tabular-nums text-indigo-600">75</span>
                    </div>
                    <input type="range" name="dpl_report_score" min="0" max="100" value="{{ old('dpl_report_score', 75) }}"
                           oninput="recalc()" id="report-score" class="w-full accent-indigo-600 cursor-pointer">
                    <p class="text-xs text-slate-500 mt-1">Kualitas, sistematika, dan isi laporan akhir</p>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="defense-score" class="text-sm font-semibold text-slate-800">3. Nilai Presentasi &amp; Sidang</label>
                        <span id="defense-val" class="text-lg font-bold font-sans tabular-nums text-indigo-600">75</span>
                    </div>
                    <input type="range" name="dpl_defense_score" min="0" max="100" value="{{ old('dpl_defense_score', 75) }}"
                           oninput="recalc()" id="defense-score" class="w-full accent-indigo-600 cursor-pointer">
                    <p class="text-xs text-slate-500 mt-1">Presentasi &amp; kemampuan menjawab pertanyaan sidang</p>
                </div>

                {{-- Live Preview --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-indigo-50/70 border border-indigo-200/80 rounded-2xl p-5 text-center">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-700">Rata-rata Nilai DPL (50%)</p>
                        <p id="dpl-preview" class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-indigo-900">75.00</p>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-700">Estimasi Nilai Gabungan</p>
                        <p id="final-preview" class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-indigo-900">
                            {{ $evaluation?->mentor_evaluated_at ? number_format(($evaluation->mentor_final_score * 0.5) + (75 * 0.5), 2) : '-' }}
                        </p>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-700">Prediksi Huruf Mutu</p>
                        <p id="grade-preview" class="mt-1.5 text-2xl font-bold tracking-tight font-sans text-emerald-700">
                            {{ $evaluation?->mentor_evaluated_at ? \App\Models\InternshipEvaluation::resolveGrade(($evaluation->mentor_final_score * 0.5) + (75 * 0.5)) : '-' }}
                        </p>
                    </div>
                </div>

                <button type="submit"
                        class="w-full h-11 rounded-xl font-semibold text-sm text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition whitespace-nowrap">
                    Simpan &amp; Kunci Nilai DPL
                </button>
            </form>
        </div>

        <script>
        const mentorDone  = {{ $evaluation?->mentor_evaluated_at ? 'true' : 'false' }};
        const mentorScore = {{ (float) ($evaluation?->mentor_final_score ?? 0) }};

        function resolveGrade(score) {
            if (score >= 85) return 'A';
            if (score >= 80) return 'AB';
            if (score >= 70) return 'B';
            if (score >= 65) return 'BC';
            if (score >= 55) return 'C';
            if (score >= 40) return 'D';
            return 'E';
        }

        function recalc() {
            const logbook = parseInt(document.getElementById('logbook-score').value) || 0;
            const report  = parseInt(document.getElementById('report-score').value) || 0;
            const defense = parseInt(document.getElementById('defense-score').value) || 0;

            document.getElementById('logbook-val').textContent = logbook;
            document.getElementById('report-val').textContent  = report;
            document.getElementById('defense-val').textContent = defense;

            const dplAvg = (logbook + report + defense) / 3;
            document.getElementById('dpl-preview').textContent = dplAvg.toFixed(2);

            if (mentorDone) {
                const combined = (mentorScore * 0.5) + (dplAvg * 0.5);
                document.getElementById('final-preview').textContent = combined.toFixed(2);
                document.getElementById('grade-preview').textContent = resolveGrade(combined);
            }
        }
        recalc();
        </script>
    @endif
    </div>
</div>
@endsection
