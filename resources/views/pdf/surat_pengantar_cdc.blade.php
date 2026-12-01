<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Surat Pengantar ke CDC</title>
<style>
  @page { margin: 20mm 22mm; }
  body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 10.5pt; color: #1E293B; line-height: 1.55; }
  .kop { width: 100%; border-bottom: 3px solid #0E3D32; padding-bottom: 10px; margin-bottom: 4px; }
  .kop td { vertical-align: middle; }
  .nama-kampus { font-size: 13pt; font-weight: bold; color: #0E3D32; text-transform: uppercase; letter-spacing: .5px; }
  .alamat { font-size: 8.5pt; color: #475569; margin-top: 2px; }
  .garis-tipis { border-top: 1px solid #0E3D32; margin-bottom: 18px; }
  .judul { text-align: center; margin-bottom: 16px; font-size: 12pt; font-weight: bold; text-transform: uppercase; text-decoration: underline; }
  .identitas { width: 100%; margin: 12px 0; border-collapse: collapse; }
  .identitas td { padding: 3px 6px; vertical-align: top; }
  .identitas td.label { width: 160px; font-weight: bold; }
  .ttd { width: 100%; margin-top: 28px; }
  .ttd td { text-align: right; }
</style>
</head>
<body>
<table class="kop">
  <tr>
    <td>
      <div class="nama-kampus">Tata Usaha Jurusan Teknologi Informasi</div>
      <div class="alamat">Politeknik Negeri Lhokseumawe &bull; Sistem Informasi Magang (SI-MAGANG)</div>
    </td>
  </tr>
</table>
<div class="garis-tipis"></div>

<div class="judul">Surat Pengantar Pengajuan Magang ke CDC</div>

<p>Kepada Yth. <strong>Kepala / Tim Career Development Center (CDC)</strong><br>Di Tempat</p>

<p>Dengan hormat,<br>
Berdasarkan hasil verifikasi berkas oleh Koordinator Program Magang, Tata Usaha meneruskan pengajuan dan proposal magang mahasiswa berikut untuk dilakukan pemeriksaan lebih lanjut oleh pihak CDC:</p>

<table class="identitas">
  <tr><td class="label">Nama Mahasiswa</td><td>: <strong>{{ $student->name }}</strong></td></tr>
  <tr><td class="label">NIM</td><td>: {{ $student->nim ?? '-' }}</td></tr>
  <tr><td class="label">Program Studi</td><td>: {{ $student->prodi ?? '-' }}</td></tr>
  <tr><td class="label">Instansi Tujuan</td><td>: <strong>{{ $companyName }}</strong></td></tr>
</table>

<p>Demikian surat pengantar ini dibuat agar berkas dan proposal magang yang bersangkutan dapat diproses ke tahap penerbitan Surat Permohonan Magang ke instansi tujuan.</p>

<table class="ttd">
  <tr>
    <td>
      <div>{{ $issuedAt }}</div>
      <div>Admin Tata Usaha,</div>
      <br><br><br>
      <div><strong>{{ $issuedBy }}</strong></div>
    </td>
  </tr>
</table>
</body>
</html>
