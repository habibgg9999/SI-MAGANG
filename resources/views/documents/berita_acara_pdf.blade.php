<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Berita Acara Penilaian Magang</title>
<style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family:'DejaVu Sans', sans-serif; font-size:10px; color:#1a1a1a; background:#fff; }
    .kop { text-align:center; border-bottom:3px solid #0E3D32; padding-bottom:10px; margin-bottom:14px; }
    .kop h2 { font-size:13px; font-weight:bold; color:#0E3D32; }
    .kop p { font-size:9px; color:#555; margin-top:2px; }
    .doc-info { margin-bottom:12px; font-size:10px; }
    .doc-info table { width:100%; }
    .doc-info td { padding:2px 6px; }
    .doc-info td:first-child { font-weight:bold; width:200px; color:#0E3D32; }
    table.data { width:100%; border-collapse:collapse; margin-top:10px; }
    table.data th { background:#0E3D32; color:#fff; padding:6px 5px; text-align:center; font-size:9px; }
    table.data td { padding:5px; border-bottom:1px solid #ccc; vertical-align:middle; font-size:9px; }
    table.data tr:nth-child(even) td { background:#EAF2EC; }
    .grade-badge { font-weight:bold; padding:1px 6px; border-radius:999px; font-size:9px; }
    .grade-A  { background:#bbf7d0; color:#14532d; }
    .grade-AB { background:#a7f3d0; color:#065f46; }
    .grade-B  { background:#99f6e4; color:#134e4a; }
    .grade-BC { background:#a5f3fc; color:#164e63; }
    .grade-C  { background:#fde68a; color:#78350f; }
    .grade-D  { background:#fed7aa; color:#7c2d12; }
    .grade-E  { background:#fecaca; color:#7f1d1d; }
    .sign-section { margin-top:30px; display:table; width:100%; }
    .sign-box { display:table-cell; width:33%; text-align:center; padding:10px; }
    .sign-box p { font-size:9px; margin-bottom:50px; }
    .sign-box .name { font-weight:bold; border-top:1px solid #333; padding-top:4px; font-size:9px; }
    .qr-section { text-align:center; margin-top:16px; }
    .qr-section img { width:80px; }
    .qr-section p { font-size:8px; color:#888; margin-top:3px; }
    .summary-row td { font-weight:bold; background:#0E3D32 !important; color:#fff; }
</style>
</head>
<body>

<div class="kop">
    <h2>BERITA ACARA PENILAIAN MAGANG MAHASISWA</h2>
    <p>Program Studi Teknologi Informasi — Politeknik/Universitas</p>
    <p>Tahun Akademik {{ now()->year }}/{{ now()->year + 1 }}</p>
</div>

<div class="doc-info">
    <table>
        <tr><td>Nomor Dokumen</td><td>: BA-NILAI/{{ now()->format('Y') }}/{{ now()->format('m') }}/{{ str_pad(1, 3, '0', STR_PAD_LEFT) }}</td></tr>
        <tr><td>Tanggal Cetak</td><td>: {{ now()->translatedFormat('d F Y') }}</td></tr>
        <tr><td>Jumlah Mahasiswa</td><td>: {{ $evaluations->count() }} mahasiswa</td></tr>
        <tr><td>Status Dokumen</td><td>: Rekap Internal Prodi (Tidak Terhubung SIAKAD)</td></tr>
    </table>
</div>

<table class="data">
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Mahasiswa</th>
            <th>NIM</th>
            <th>Program Studi</th>
            <th>Instansi</th>
            <th>Nilai Mentor (50%)</th>
            <th>Nilai DPL (50%)</th>
            <th>Nilai Akhir</th>
            <th>Mutu</th>
            <th>SKS MBKM</th>
        </tr>
    </thead>
    <tbody>
        @php $totalScore = 0; $count = 0; @endphp
        @forelse($evaluations as $i => $eval)
        @php
            $gradeClass = 'grade-' . str_replace('', '', $eval->grade_letter ?? 'E');
            if ($eval->final_combined_score) { $totalScore += $eval->final_combined_score; $count++; }
        @endphp
        <tr>
            <td style="text-align:center;">{{ $i + 1 }}</td>
            <td>{{ $eval->student?->name ?? '-' }}</td>
            <td style="font-family:monospace;">{{ $eval->student?->nim ?? '-' }}</td>
            <td>{{ $eval->student?->prodi ?? '-' }}</td>
            <td>{{ $eval->application?->company?->name ?? '-' }}</td>
            <td style="text-align:center;">{{ $eval->mentor_final_score !== null ? number_format($eval->mentor_final_score, 2) : '–' }}</td>
            <td style="text-align:center;">{{ $eval->dpl_final_score !== null ? number_format($eval->dpl_final_score, 2) : '–' }}</td>
            <td style="text-align:center;font-weight:bold;">{{ $eval->final_combined_score !== null ? number_format($eval->final_combined_score, 2) : '–' }}</td>
            <td style="text-align:center;">
                @if($eval->grade_letter)
                <span class="grade-badge {{ $gradeClass }}">{{ $eval->grade_letter }}</span>
                @else –
                @endif
            </td>
            <td style="text-align:center;">{{ $eval->mbkm_credits_converted ?? 20 }}</td>
        </tr>
        @empty
        <tr><td colspan="10" style="text-align:center;padding:16px;color:#888;">Belum ada data evaluasi.</td></tr>
        @endforelse
        @if($count > 0)
        <tr class="summary-row">
            <td colspan="7" style="text-align:right;padding-right:10px;">Rata-rata Nilai Akhir:</td>
            <td style="text-align:center;">{{ number_format($totalScore / $count, 2) }}</td>
            <td colspan="2"></td>
        </tr>
        @endif
    </tbody>
</table>

<div class="sign-section">
    <div class="sign-box">
        <p>Koordinator Magang,</p>
        <div class="name">________________________________</div>
        <p>NIDN. ___________________</p>
    </div>
    <div class="sign-box">
        <p>Ketua Program Studi,</p>
        <div class="name">________________________________</div>
        <p>NIDN. ___________________</p>
    </div>
    <div class="sign-box">
        <p style="margin-bottom:5px;">QR Verifikasi Dokumen:</p>
        <div class="qr-section">
            <img src="{{ $qrCode }}" alt="QR">
            <p>Scan untuk verifikasi</p>
        </div>
    </div>
</div>

</body>
</html>
