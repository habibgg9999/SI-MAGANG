@extends('layouts.app')

@section('title', 'Form Penilaian DPL')

@section('content')
<div class="min-h-screen" style="background:#F8FAFC;">
<div class="max-w-2xl mx-auto px-4 py-8">

    <div class="mb-6">
        <a href="{{ route('dpl.dashboard') }}" class="text-sm font-medium" style="color:#4338ca;">← Kembali ke Dashboard</a>
        <h1 class="text-2xl font-bold mt-2" style="color:#4338ca;">📝 Penilaian DPL</h1>
        <p class="text-sm text-gray-500 mt-1">Mahasiswa: <strong>{{ $student->name }}</strong> ({{ $student->nim ?? '-' }})</p>
    </div>

    @if($isLocked)
        @include('dpl.evaluation_locked', ['evaluation' => $evaluation])
    @else

    {{-- Nilai Mentor Preview --}}
    @if($evaluation && $evaluation->mentor_final_score !== null)
    <div class="rounded-3xl mb-5 p-5 shadow-sm" style="background:#e2e8f0;">
        <p class="text-xs font-semibold text-gray-600 mb-2">📊 Nilai Mentor (50%) — Sudah Ada</p>
        <div class="text-3xl font-bold" style="color:#4338ca;">{{ number_format($evaluation->mentor_final_score, 2) }}</div>
        <p class="text-xs text-gray-500 mt-1">Soft: {{ $evaluation->mentor_softskills_score }} · Hard: {{ $evaluation->mentor_hardskills_score }}</p>
    </div>
    @endif

    <div class="rounded-3xl bg-white shadow-sm p-6">
        <div class="mb-5 p-4 rounded-2xl bg-amber-50 border border-amber-200">
            <p class="text-sm text-amber-700">
                ⚠️ <strong>Perhatian:</strong> Nilai tidak dapat diubah setelah dikirim.
            </p>
        </div>

        <form action="{{ route('dpl.evaluate.submit', [$application, $student]) }}" method="POST">
            @csrf

            <div class="mb-5">
                <label class="block text-sm font-bold mb-2" style="color:#4338ca;">Nilai Logbook (0–100)</label>
                <div class="flex items-center gap-4">
                    <input type="range" name="dpl_logbook_score" min="0" max="100" value="75"
                           oninput="recalc()" id="logbook-score" class="flex-1 accent-green-800">
                    <span id="logbook-val" class="w-12 text-center text-lg font-bold" style="color:#4338ca;">75</span>
                </div>
                <p class="text-xs text-gray-400 mt-1">Kelengkapan & konsistensi logbook harian</p>
            </div>

            <div class="mb-5">
                <label class="block text-sm font-bold mb-2" style="color:#4338ca;">Nilai Laporan Akhir (0–100)</label>
                <div class="flex items-center gap-4">
                    <input type="range" name="dpl_report_score" min="0" max="100" value="75"
                           oninput="recalc()" id="report-score" class="flex-1 accent-green-800">
                    <span id="report-val" class="w-12 text-center text-lg font-bold" style="color:#4338ca;">75</span>
                </div>
                <p class="text-xs text-gray-400 mt-1">Kualitas, sistematika, dan isi laporan akhir</p>
            </div>

            <div class="mb-6">
                <label class="block text-sm font-bold mb-2" style="color:#4338ca;">Nilai Sidang/Defense (0–100)</label>
                <div class="flex items-center gap-4">
                    <input type="range" name="dpl_defense_score" min="0" max="100" value="75"
                           oninput="recalc()" id="defense-score" class="flex-1 accent-green-800">
                    <span id="defense-val" class="w-12 text-center text-lg font-bold" style="color:#4338ca;">75</span>
                </div>
                <p class="text-xs text-gray-400 mt-1">Presentasi & kemampuan menjawab pertanyaan sidang</p>
            </div>

            {{-- Preview Nilai DPL --}}
            <div class="rounded-2xl p-4 mb-4 text-center" style="background:#e2e8f0;">
                <div class="text-xs text-gray-500 mb-1">Preview Nilai DPL (rata-rata 3 komponen)</div>
                <div class="text-3xl font-bold" style="color:#4338ca;" id="dpl-preview">75.00</div>
            </div>

            {{-- Preview Nilai Akhir Gabungan --}}
            @if($evaluation && $evaluation->mentor_final_score !== null)
            <div class="rounded-2xl p-4 mb-6 text-center" style="background:#4338ca; color:white;">
                <div class="text-xs opacity-70 mb-1">Preview Nilai Akhir = (Mentor × 50%) + (DPL × 50%)</div>
                <div class="text-3xl font-bold" id="final-preview">75.00</div>
                <div class="text-xs opacity-70 mt-1" id="grade-preview">Huruf: B</div>
            </div>
            @endif

            <button type="submit" onclick="return confirm('Kirim nilai DPL? Nilai tidak dapat diubah setelah dikirim.')"
                    class="w-full py-3 rounded-full font-bold text-white text-sm shadow" style="background:#4338ca;">
                📤 Kirim Nilai DPL
            </button>
        </form>
    </div>

    @endif

</div>
</div>

<script>
const mentorScore = {{ $evaluation?->mentor_final_score ?? 'null' }};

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
    const logbook  = parseInt(document.getElementById('logbook-score').value)  || 0;
    const report   = parseInt(document.getElementById('report-score').value)   || 0;
    const defense  = parseInt(document.getElementById('defense-score').value)  || 0;

    document.getElementById('logbook-val').textContent  = logbook;
    document.getElementById('report-val').textContent   = report;
    document.getElementById('defense-val').textContent  = defense;

    const dplAvg = (logbook + report + defense) / 3;
    document.getElementById('dpl-preview').textContent = dplAvg.toFixed(2);

    if (mentorScore !== null) {
        const final = (mentorScore * 0.5) + (dplAvg * 0.5);
        document.getElementById('final-preview').textContent = final.toFixed(2);
        document.getElementById('grade-preview').textContent = 'Huruf: ' + resolveGrade(final);
    }
}
</script>
@endsection
