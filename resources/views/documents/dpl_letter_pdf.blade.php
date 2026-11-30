<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Times New Roman', serif; font-size: 12pt; color: #111; }
    .kop { text-align: center; border-bottom: 3px double #0E3D32; padding-bottom: 10px; margin-bottom: 18px; }
    .kop h2 { font-size: 15pt; font-weight: bold; color: #0E3D32; }
    .kop p { font-size: 10pt; color: #444; }
    .judul { text-align: center; margin: 18px 0 20px; }
    .judul h3 { font-size: 14pt; font-weight: bold; text-decoration: underline; }
    .judul p { font-size: 10pt; }
    table.info { width: 100%; border-collapse: collapse; margin: 10px 0 18px; }
    table.info td { padding: 4px 8px; font-size: 11pt; vertical-align: top; }
    table.info td:first-child { width: 200px; font-weight: bold; }
    table.info td:nth-child(2) { width: 10px; }
    .body-text { font-size: 11pt; line-height: 1.8; text-align: justify; margin-bottom: 12px; }
    .ttd { margin-top: 40px; float: right; width: 240px; text-align: center; }
    .ttd .blank { height: 70px; }
    .ttd strong { font-size: 11pt; border-bottom: 1px solid #111; display: inline-block; min-width: 180px; }
    .qr-box { float: left; text-align: center; margin-top: 30px; }
    .qr-box img { width: 100px; height: 100px; }
    .qr-box p { font-size: 8pt; color: #555; margin-top: 4px; }
    .verify-code { font-family: monospace; font-size: 8pt; color: #0E3D32; }
    .clearfix::after { content: ''; display: table; clear: both; }
    .footer { border-top: 1px solid #ccc; margin-top: 60px; padding-top: 6px; font-size: 8pt; color: #888; text-align: center; }
</style>
</head>
<body>
    <div class="kop">
        <h2>UNIVERSITAS XYZ</h2>
        <p>PROGRAM STUDI TEKNIK INFORMATIKA</p>
        <p>Jl. Kampus Raya No. 1, Kota Pendidikan &bull; Telp. (021) 1234-5678</p>
    </div>

    <div class="judul">
        <h3>SURAT TUGAS PEMBIMBINGAN MAGANG</h3>
        <p>Nomor: ST-DPL/TI/{{ date('Y') }}/{{ str_pad($application->id, 4, '0', STR_PAD_LEFT) }}</p>
    </div>

    <p class="body-text">
        Yang bertanda tangan di bawah ini menugaskan Dosen berikut sebagai Dosen Pembimbing Lapangan (DPL)
        untuk mahasiswa yang melaksanakan Kerja Praktik / Magang:
    </p>

    <p style="font-size:11pt; font-weight:bold; margin: 8px 0 4px;">Data DPL:</p>
    <table class="info">
        <tr><td>Nama DPL</td><td>:</td><td><strong>{{ $dpl->name }}</strong></td></tr>
        <tr><td>NIP</td><td>:</td><td>{{ $dpl->nip ?? '-' }}</td></tr>
        <tr><td>Jabatan</td><td>:</td><td>{{ $dpl->jabatan ?? 'Dosen' }}</td></tr>
        <tr><td>Email</td><td>:</td><td>{{ $dpl->email }}</td></tr>
    </table>

    <p style="font-size:11pt; font-weight:bold; margin: 8px 0 4px;">Data Kelompok Mahasiswa:</p>
    <table class="info">
        <tr><td>Kelompok</td><td>:</td><td><strong>{{ $group->name }}</strong></td></tr>
        <tr><td>Instansi Magang</td><td>:</td><td>{{ $company->name }}</td></tr>
        <tr><td>Kota</td><td>:</td><td>{{ $company->city ?? '-' }}</td></tr>
        @foreach($group->members as $member)
        <tr><td>Mahasiswa</td><td>:</td><td>{{ $member->name }} ({{ $member->nim ?? '-' }})</td></tr>
        @endforeach
    </table>

    <p class="body-text">
        DPL yang bersangkutan berkewajiban membimbing, memantau, dan mengevaluasi pelaksanaan magang
        mahasiswa selama periode yang telah ditetapkan sesuai panduan program magang prodi.
    </p>

    <div class="clearfix" style="margin-top: 30px;">
        <div class="qr-box">
            <img src="{{ $qrUrl }}" alt="QR Verifikasi">
            <p>Verifikasi surat tugas</p>
            <p class="verify-code">{{ $verifyCode }}</p>
        </div>
        <div class="ttd">
            <p>{{ $issuedAt }}</p>
            <p>Koordinator Magang,</p>
            <div class="blank"></div>
            <strong>{{ $issuedBy }}</strong>
            <p style="font-size:9pt; margin-top:4px;">Koordinator Program Magang</p>
        </div>
    </div>

    <div class="footer">
        Diterbitkan otomatis oleh SIMAGANG v3.0 &bull; Verifikasi: {{ url('/verify-letter/' . $verifyCode) }}
    </div>
</body>
</html>
