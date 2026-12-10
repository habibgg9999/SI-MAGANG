<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 18px; }
        .title { font-size: 16px; font-weight: bold; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        th { background: #f1f5f9; }
        .qr { margin-top: 24px; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">Surat Keterangan & Transkrip Nilai Magang</div>
        <div>Nomor: SKM/{{ now()->format('Ymd') }}/{{ $evaluation->student?->nim ?? $evaluation->student_id }}</div>
    </div>

    <table>
        <tr><th width="30%">Nama Mahasiswa</th><td>{{ $evaluation->student?->name ?? 'Mahasiswa' }}</td></tr>
        <tr><th>NIM</th><td>{{ $evaluation->student?->nim ?? '-' }}</td></tr>
        <tr><th>Program Studi</th><td>{{ $evaluation->student?->prodi ?? '-' }}</td></tr>
        <tr><th>Instansi Mitra</th><td>{{ $evaluation->application?->company?->name ?? '-' }}</td></tr>
        <tr><th>Mentor Industri</th><td>{{ $evaluation->application?->mentor?->name ?? '-' }}</td></tr>
        <tr><th>Dosen Pembimbing (DPL)</th><td>{{ $evaluation->application?->dpl?->name ?? '-' }}</td></tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Komponen Penilaian</th>
                <th>Bobot</th>
                <th>Nilai</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Evaluasi Mentor Industri (Soft & Hard Skills)</td><td>50%</td><td>{{ $evaluation->mentor_final_score !== null ? number_format((float) $evaluation->mentor_final_score, 2) : '-' }}</td></tr>
            <tr><td>Evaluasi DPL (Logbook, Laporan, Sidang)</td><td>50%</td><td>{{ $evaluation->dpl_final_score !== null ? number_format((float) $evaluation->dpl_final_score, 2) : '-' }}</td></tr>
            <tr><th>Nilai Akhir Gabungan</th><th>100%</th><th>{{ $evaluation->final_combined_score !== null ? number_format((float) $evaluation->final_combined_score, 2) : '-' }} (Huruf Mutu: {{ $evaluation->grade_letter ?? '-' }})</th></tr>
        </tbody>
    </table>

    <div class="qr">
        <img src="data:image/svg+xml;base64,{{ $qrCode }}" width="90" height="90" alt="QR Verifikasi">
        <div style="font-size: 10px; color: #64748b;">Kode Verifikasi: {{ $verifyCode }}</div>
    </div>
</body>
</html>
