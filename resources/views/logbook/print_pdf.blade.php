<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Rekap E-Logbook – {{ $application->user->name ?? 'Mahasiswa' }}</title>
<style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size:11px; color:#1a1a1a; background:#fff; }
    .kop { text-align:center; border-bottom:3px solid #0E3D32; padding-bottom:12px; margin-bottom:16px; }
    .kop h2 { font-size:14px; font-weight:bold; color:#0E3D32; }
    .kop p { font-size:10px; color:#555; margin-top:2px; }
    .info-grid { display:table; width:100%; margin-bottom:14px; }
    .info-row { display:table-row; }
    .info-label { display:table-cell; width:160px; font-weight:bold; color:#0E3D32; padding:2px 0; }
    .info-val { display:table-cell; padding:2px 0; }
    table { width:100%; border-collapse:collapse; margin-top:10px; }
    th { background:#0E3D32; color:#fff; padding:7px 6px; text-align:center; font-size:10px; }
    td { padding:6px; border-bottom:1px solid #ddd; vertical-align:top; }
    tr:nth-child(even) td { background:#EAF2EC; }
    .badge-hadir { color:#166534; font-weight:bold; }
    .badge-izin  { color:#92400e; font-weight:bold; }
    .badge-sakit { color:#991b1b; font-weight:bold; }
    .footer { margin-top:30px; display:table; width:100%; }
    .sign-box { display:table-cell; width:33%; text-align:center; padding:10px; }
    .sign-box p { font-size:10px; margin-bottom:60px; }
    .sign-box .name { font-weight:bold; border-top:1px solid #333; padding-top:4px; }
    .qr-box { text-align:center; margin-top:20px; }
    .qr-box img { width:90px; }
    .qr-box p { font-size:9px; color:#888; margin-top:4px; }
    .stats-row { display:table; width:100%; margin-bottom:14px; }
    .stat-cell { display:table-cell; text-align:center; background:#EAF2EC; border-radius:8px; padding:8px; }
    .stat-cell .num { font-size:20px; font-weight:bold; color:#0E3D32; }
    .stat-cell .lbl { font-size:9px; color:#555; }
</style>
</head>
<body>

<div class="kop">
    <h2>REKAP E-LOGBOOK MAGANG MAHASISWA</h2>
    <p>Program Studi Teknologi Informasi — Politeknik/Universitas</p>
    <p>Tahun Akademik {{ now()->year }}/{{ now()->year + 1 }}</p>
</div>

<div class="info-grid">
    <div class="info-row"><div class="info-label">Nama Mahasiswa</div><div class="info-val">: {{ $application->user->name ?? '-' }}</div></div>
    <div class="info-row"><div class="info-label">NIM</div><div class="info-val">: {{ $application->user->nim ?? '-' }}</div></div>
    <div class="info-row"><div class="info-label">Program Studi</div><div class="info-val">: {{ $application->user->prodi ?? '-' }}</div></div>
    <div class="info-row"><div class="info-label">Instansi Magang</div><div class="info-val">: {{ $application->company->name ?? '-' }}</div></div>
    <div class="info-row"><div class="info-label">Mentor Lapangan</div><div class="info-val">: {{ $application->mentor->name ?? '-' }}</div></div>
    <div class="info-row"><div class="info-label">Dosen Pembimbing (DPL)</div><div class="info-val">: {{ $application->dpl->name ?? '-' }}</div></div>
    <div class="info-row"><div class="info-label">Dicetak pada</div><div class="info-val">: {{ now()->translatedFormat('d F Y, H:i') }} WIB</div></div>
</div>

@php
    $hadir = $logbooks->where('attendance_status','hadir')->count();
    $izin  = $logbooks->where('attendance_status','izin')->count();
    $sakit = $logbooks->where('attendance_status','sakit')->count();
@endphp
<table style="margin-bottom:12px;">
    <tr>
        <th>Total Hadir</th><th>Total Izin</th><th>Total Sakit</th><th>Total Hari</th>
    </tr>
    <tr>
        <td style="text-align:center;font-weight:bold;color:#166534;">{{ $hadir }}</td>
        <td style="text-align:center;font-weight:bold;color:#92400e;">{{ $izin }}</td>
        <td style="text-align:center;font-weight:bold;color:#991b1b;">{{ $sakit }}</td>
        <td style="text-align:center;font-weight:bold;">{{ $logbooks->count() }}</td>
    </tr>
</table>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Tanggal</th>
            <th>Jam Masuk</th>
            <th>Jam Pulang</th>
            <th>Status</th>
            <th>Deskripsi Kegiatan</th>
            <th>Diakui</th>
        </tr>
    </thead>
    <tbody>
        @forelse($logbooks as $i => $log)
        @php
            $cls = match($log->attendance_status) { 'hadir'=>'badge-hadir','izin'=>'badge-izin','sakit'=>'badge-sakit', default=>'' };
        @endphp
        <tr>
            <td style="text-align:center;">{{ $i+1 }}</td>
            <td>{{ \Carbon\Carbon::parse($log->date)->format('d/m/Y') }}</td>
            <td style="text-align:center;">{{ $log->time_in ?? '-' }}</td>
            <td style="text-align:center;">{{ $log->time_out ?? '-' }}</td>
            <td style="text-align:center;" class="{{ $cls }}">{{ ucfirst($log->attendance_status) }}</td>
            <td>{{ $log->activity_description }}</td>
            <td style="text-align:center;">{{ $log->is_acknowledged ? '✔' : '-' }}</td>
        </tr>
        @empty
        <tr><td colspan="7" style="text-align:center;color:#888;padding:20px;">Belum ada entri logbook.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="footer">
    <div class="sign-box">
        <p>Mahasiswa,</p>
        <div class="name">{{ $application->user->name ?? '______________________' }}</div>
        <p style="font-size:9px;color:#555;">NIM. {{ $application->user->nim ?? '___________' }}</p>
    </div>
    <div class="sign-box">
        <p>Mentor Lapangan,</p>
        <div class="name">{{ $application->mentor->name ?? '______________________' }}</div>
    </div>
    <div class="sign-box">
        <p>Dosen Pembimbing Lapangan,</p>
        <div class="name">{{ $application->dpl->name ?? '______________________' }}</div>
        <p style="font-size:9px;color:#555;">NIDN. ___________</p>
    </div>
</div>

<div class="qr-box">
    <img src="{{ $qrCode }}" alt="QR Verifikasi">
    <p>Scan untuk verifikasi keaslian dokumen ini</p>
</div>

</body>
</html>
