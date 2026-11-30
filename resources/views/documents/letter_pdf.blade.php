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
    table.info td:first-child { width: 180px; font-weight: bold; }
    table.info td:nth-child(2) { width: 10px; }
    .body-text { font-size: 11pt; line-height: 1.8; text-align: justify; margin-bottom: 12px; }
    .ttd { margin-top: 40px; float: right; width: 240px; text-align: center; }
    .ttd p { font-size: 11pt; }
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
    <!-- KOP SURAT -->
    <div class="kop">
        <h2>UNIVERSITAS XYZ</h2>
        <p>PROGRAM STUDI TEKNIK INFORMATIKA</p>
        <p>Jl. Kampus Raya No. 1, Kota Pendidikan &bull; Telp. (021) 1234-5678 &bull; www.xyz.ac.id</p>
    </div>

    <!-- JUDUL -->
    <div class="judul">
        <h3>SURAT PENGANTAR MAGANG</h3>
        <p>Nomor: SPM/TI/{{ date('Y') }}/{{ str_pad($document->id, 4, '0', STR_PAD_LEFT) }}</p>
    </div>

    <!-- PEMBUKA -->
    <p class="body-text">
        Yang bertanda tangan di bawah ini, Koordinator Program Magang Program Studi Teknik Informatika Universitas XYZ,
        menerangkan bahwa mahasiswa berikut:
    </p>

    <!-- DATA MAHASISWA -->
    <table class="info">
        <tr><td>Nama Lengkap</td><td>:</td><td><strong>{{ $student->name }}</strong></td></tr>
        <tr><td>NIM</td><td>:</td><td>{{ $student->nim ?? '-' }}</td></tr>
        <tr><td>Program Studi</td><td>:</td><td>{{ $student->prodi ?? 'Teknik Informatika' }}</td></tr>
        <tr><td>Angkatan</td><td>:</td><td>{{ $student->angkatan ?? '-' }}</td></tr>
        <tr><td>Semester</td><td>:</td><td>{{ $student->semester ?? '-' }}</td></tr>
        <tr><td>IPK</td><td>:</td><td>{{ $student->ipk ? number_format($student->ipk, 2) : '-' }}</td></tr>
    </table>

    <p class="body-text">
        benar-benar adalah mahasiswa aktif Program Studi Teknik Informatika Universitas XYZ yang
        telah memenuhi syarat kelayakan magang sesuai SOP Akademik (Minimal Semester 5, SKS ≥ 80).
        Mahasiswa yang bersangkutan diizinkan untuk melaksanakan <strong>Kerja Praktik / Magang</strong>
        di instansi atau perusahaan yang bersedia menerima.
    </p>

    <p class="body-text">
        Surat pengantar ini dibuat untuk dipergunakan sebagaimana mestinya. Atas perhatian dan kerja sama
        yang baik, kami ucapkan terima kasih.
    </p>

    <!-- TTD & QR -->
    <div class="clearfix" style="margin-top: 30px;">
        <div class="qr-box">
            <img src="{{ $qrSvg }}" alt="QR Verifikasi">
            <p>Pindai untuk verifikasi keaslian surat</p>
            <p class="verify-code">{{ $verifyCode }}</p>
        </div>
        <div class="ttd">
            <p>{{ $issuedAt }}</p>
            <p>Koordinator Magang,</p>
            <div class="blank"></div>
            <strong>{{ $issuedBy }}</strong>
            <p style="font-size:9pt; margin-top:4px;">CDC / Koordinator Prodi TI</p>
        </div>
    </div>

    <div class="footer">
        Dokumen ini diterbitkan secara digital oleh SIMAGANG &bull; Verifikasi: {{ $verifyUrl }}
    </div>
</body>
</html>
