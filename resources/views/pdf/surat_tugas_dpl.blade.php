<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<title>Surat Tugas Dosen Pembimbing Lapangan</title>
<style>
  @page { margin: 16mm 20mm; }
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: "Times New Roman", DejaVu Serif, Times, serif; font-size: 10.5pt; color: #111; line-height: 1.45; }

  /* ── KOP ── */
  table.kop { width: 100%; border-bottom: 3px solid #000; padding-bottom: 6px; margin-bottom: 4px; }
  table.kop td.logo { width: 76px; text-align: center; vertical-align: middle; }
  table.kop td.instansi { text-align: center; vertical-align: middle; }
  table.kop td.instansi .nama-kampus { font-size: 14pt; font-weight: bold; text-transform: uppercase; }
  table.kop td.instansi .alamat { font-size: 8.5pt; color: #333; margin-top: 2px; }
  .garis-tipis { border-top: 1px solid #000; margin-top: 2px; }

  /* ── JUDUL ── */
  .judul-surat { text-align: center; margin: 12px 0 4px; }
  .judul-surat p { font-size: 12pt; font-weight: bold; text-decoration: underline; text-transform: uppercase; letter-spacing: 0.5px; }
  .nomor-surat { text-align: center; font-size: 10pt; margin-bottom: 12px; }

  /* ── ISI ── */
  .pembuka  { margin-bottom: 8px; font-size: 10.5pt; }
  table.identitas { width: auto; margin: 6px 0 10px 26px; border-collapse: collapse; }
  table.identitas td { padding: 2px 0; font-size: 10.5pt; vertical-align: top; }
  table.identitas td.label { width: 175px; }
  table.identitas td.titik  { width: 14px; }

  /* ── MAHASISWA BIMBINGAN ── */
  table.mhs { width: 100%; border-collapse: collapse; margin: 8px 0; font-size: 9.8pt; }
  table.mhs th { background: #1e293b; color: #fff; padding: 5px 8px; text-align: left; }
  table.mhs td { padding: 4px 8px; border-bottom: 1px solid #cbd5e1; }
  table.mhs tr:nth-child(even) td { background: #f8fafc; }

  /* ── TTD ── */
  table.ttd { width: 100%; margin-top: 18px; }
  table.ttd td { text-align: center; vertical-align: top; width: 50%; padding: 0 10px; font-size: 10pt; }
  .nama-ttd { font-weight: bold; margin-top: 46px; border-top: 1px solid #000; padding-top: 4px; display: inline-block; min-width: 195px; }
  .nip-label { font-size: 9.5pt; color: #333; }

  /* ── QR ── */
  .qr-section { text-align: center; }
  .qr-section img { width: 82px; height: 82px; }
  .qr-section p { font-size: 7.8pt; color: #666; margin-top: 2px; }
  .verify-code { font-family: monospace; font-size: 8.5pt; color: #444; letter-spacing: 0.8px; }
</style>
</head>
<body>

{{-- KOP SURAT --}}
@php
  $pdfLogoPath = public_path('images/logo-si-magang.svg');
  $pdfLogoB64 = file_exists($pdfLogoPath) ? base64_encode(file_get_contents($pdfLogoPath)) : null;
@endphp
<table class="kop">
  <tr>
    <td class="logo">
      @if($pdfLogoB64)
        <img src="data:image/svg+xml;base64,{{ $pdfLogoB64 }}" alt="SI-MAGANG" style="width:68px;height:49px;">
      @endif
    </td>
    <td class="instansi">
      <div class="nama-kampus">{{ config('app.institution_name', 'Politeknik Negeri Lhokseumawe') }}</div>
      <div class="alamat">{{ config('app.institution_department', 'Jurusan Teknologi Informasi dan Komputer') }} &bull; {{ config('app.institution_address') }} &bull; Telp. {{ config('app.institution_phone') }}</div>
      <div class="alamat">Email: {{ config('app.institution_email') }} &bull; Website: {{ config('app.institution_website') }}</div>
    </td>
  </tr>
</table>
<div class="garis-tipis"></div>

{{-- JUDUL --}}
<div class="judul-surat">
  <p>Surat Tugas Dosen Pembimbing Lapangan</p>
</div>
<div class="nomor-surat">Nomor: {{ $documentNumber ?? $nomor ?? ('ST-DPL/' . now()->format('Y') . '/' . str_pad($application->id, 4, '0', STR_PAD_LEFT)) }}</div>

{{-- ISI --}}
<div class="pembuka">
  Yang bertanda tangan di bawah ini, Ketua Jurusan Teknologi Informasi, menugaskan dosen berikut:
</div>

<table class="identitas">
  <tr><td class="label">Nama DPL</td><td class="titik">:</td><td><strong>{{ $dpl?->name ?? '-' }}</strong></td></tr>
  <tr><td class="label">NIDN</td><td class="titik">:</td><td>{{ $dpl?->nip ?? '-' }}</td></tr>
  <tr><td class="label">Jabatan Fungsional</td><td class="titik">:</td><td>{{ $dpl?->jabatan ?? 'Dosen Tetap' }}</td></tr>
  <tr><td class="label">Email</td><td class="titik">:</td><td>{{ $dpl?->email ?? '-' }}</td></tr>
</table>

<div class="pembuka">
  sebagai <strong>Dosen Pembimbing Lapangan (DPL)</strong> untuk mahasiswa yang melaksanakan
  Praktik Kerja Lapangan / Magang MBKM di <strong>{{ $company?->name ?? '-' }}</strong>,
  terhitung mulai tanggal {{ $issuedAt }}.
</div>

{{-- Daftar Mahasiswa Bimbingan --}}
<div class="pembuka"><strong>Mahasiswa yang dibimbing:</strong></div>
<table class="mhs">
  <thead>
    <tr>
      <th>No</th><th>Nama</th><th>NIM</th><th>Program Studi</th>
    </tr>
  </thead>
  <tbody>
    @php
      $pdfGroupUsers = ($group?->activeUsers?->isNotEmpty() ?? false)
          ? $group->activeUsers
          : ($group?->members?->map->user?->filter()->values() ?? collect());
    @endphp
    @forelse($pdfGroupUsers as $i => $member)
    <tr>
      <td style="text-align:center;">{{ $i + 1 }}</td>
      <td>{{ $member?->name ?? '-' }}</td>
      <td style="font-family:monospace;">{{ $member?->nim ?? '-' }}</td>
      <td>{{ $member?->prodi ?? 'Teknologi Informasi' }}</td>
    </tr>
    @empty
    <tr><td colspan="4" style="text-align:center;color:#888;padding:10px;">Data mahasiswa tidak tersedia.</td></tr>
    @endforelse
  </tbody>
</table>

<div class="pembuka" style="margin-top:12px;">
  DPL bertanggung jawab memantau perkembangan dan memberikan penilaian akhir mahasiswa selama pelaksanaan magang.
  Surat tugas ini berlaku sejak tanggal diterbitkan hingga berakhirnya masa magang.
</div>

{{-- TANDA TANGAN --}}
<table class="ttd">
  <tr>
    <td>
      <div class="qr-section">
        <img src="data:image/svg+xml;base64,{{ $qrCode }}" width="90" height="90" alt="QR">
        <p>Scan untuk verifikasi surat tugas ini</p>
        <p class="verify-code">Kode: {{ $verifyCode }}</p>
      </div>
    </td>
    <td>
      <div>{{ $kota ?? config('app.kota_kampus', 'Lhokseumawe') }}, {{ $issuedAt }}</div>
      <div>Ketua Jurusan / Koordinator Magang,</div>
      <div class="nama-ttd">{{ $issuedBy }}</div>
      <div class="nip-label">NIP. {{ $nipCoordinator ?? '.....................' }}</div>
    </td>
  </tr>
</table>

</body>
</html>
