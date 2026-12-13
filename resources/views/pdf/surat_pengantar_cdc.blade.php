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
@php
  $pdfLogoPath = public_path('images/logo-si-magang.svg');
  $pdfLogoB64 = file_exists($pdfLogoPath) ? base64_encode(file_get_contents($pdfLogoPath)) : null;
@endphp
<table class="kop">
  <tr>
    @if($pdfLogoB64)
      <td style="width: 68px; padding-right: 12px;">
        <img src="data:image/svg+xml;base64,{{ $pdfLogoB64 }}" alt="SI-MAGANG" style="width:58px;height:42px;">
      </td>
    @endif
    <td>
      <div class="nama-kampus">Tata Usaha {{ config('app.institution_department', 'Jurusan Teknologi Informasi dan Komputer') }}</div>
      <div class="alamat">{{ config('app.institution_name', 'Politeknik Negeri Lhokseumawe') }} &bull; Sistem Informasi Magang (SI-MAGANG)</div>
    </td>
  </tr>
</table>
<div class="garis-tipis"></div>

<div class="judul">Surat Pengantar Pengajuan Magang ke CDC</div>

<p>Kepada Yth. <strong>Kepala / Tim Career Development Center (CDC)</strong><br>Di Tempat</p>

<p>Dengan hormat,<br>
Berdasarkan hasil verifikasi berkas oleh Koordinator Program Magang, Tata Usaha meneruskan pengajuan dan proposal magang mahasiswa berikut untuk dilakukan pemeriksaan lebih lanjut oleh pihak CDC:</p>

<table class="identitas">
  <tr><td class="label">{{ isset($groupMembers) && $groupMembers->count() > 1 ? 'Ketua Kelompok' : 'Nama Mahasiswa' }}</td><td>: <strong>{{ $student?->name ?? 'Mahasiswa' }}</strong></td></tr>
  <tr><td class="label">NIM</td><td>: {{ $student?->nim ?? '-' }}</td></tr>
  <tr><td class="label">Program Studi</td><td>: {{ $student?->prodi ?? '-' }}</td></tr>
  <tr><td class="label">Instansi Tujuan</td><td>: <strong>{{ $companyName }}</strong></td></tr>
</table>

@if(isset($groupMembers) && $groupMembers->count() > 1)
<p style="margin: 8px 0 4px 0;"><strong>Daftar Anggota Kelompok:</strong></p>
<table class="identitas" style="border: 1px solid #CBD5E1; margin-top: 4px;">
  <thead>
    <tr style="background-color: #F1F5F9;">
      <th style="padding: 4px 6px; border: 1px solid #CBD5E1; text-align: left; width: 30px;">No</th>
      <th style="padding: 4px 6px; border: 1px solid #CBD5E1; text-align: left;">Nama Mahasiswa</th>
      <th style="padding: 4px 6px; border: 1px solid #CBD5E1; text-align: left; width: 130px;">NIM</th>
      <th style="padding: 4px 6px; border: 1px solid #CBD5E1; text-align: left;">Program Studi</th>
    </tr>
  </thead>
  <tbody>
    @foreach($groupMembers as $idx => $member)
      <tr>
        <td style="padding: 4px 6px; border: 1px solid #CBD5E1;">{{ $idx + 1 }}</td>
        <td style="padding: 4px 6px; border: 1px solid #CBD5E1;">{{ $member?->name ?? '-' }}</td>
        <td style="padding: 4px 6px; border: 1px solid #CBD5E1;">{{ $member?->nim ?? '-' }}</td>
        <td style="padding: 4px 6px; border: 1px solid #CBD5E1;">{{ $member?->prodi ?? '-' }}</td>
      </tr>
    @endforeach
  </tbody>
</table>
@endif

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
