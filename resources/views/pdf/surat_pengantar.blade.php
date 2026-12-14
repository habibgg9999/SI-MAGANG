<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<title>Surat Pengantar Magang</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: "Times New Roman", Times, serif; font-size: 12pt; color: #111; line-height: 1.5; }

  /* ── KOP SURAT ──────────────────────────────────────────── */
  table.kop { width: 100%; border-bottom: 3px solid #000; padding-bottom: 8px; margin-bottom: 6px; }
  table.kop td.logo { width: 80px; text-align: center; vertical-align: middle; }
  table.kop td.logo img { width: 70px; height: 70px; }
  table.kop td.instansi { text-align: center; vertical-align: middle; }
  table.kop td.instansi .nama-kampus { font-size: 15pt; font-weight: bold; text-transform: uppercase; }
  table.kop td.instansi .alamat { font-size: 9pt; color: #333; margin-top: 3px; }
  .garis-tipis { border-top: 1px solid #000; margin-top: 2px; }

  /* ── JUDUL ──────────────────────────────────────────────── */
  .judul-surat { text-align: center; margin: 18px 0 6px 0; }
  .judul-surat p { font-size: 13pt; font-weight: bold; text-decoration: underline; text-transform: uppercase; letter-spacing: 0.5px; }
  .nomor-surat { text-align: center; font-size: 11pt; margin-bottom: 16px; }

  /* ── ISI SURAT ──────────────────────────────────────────── */
  .pembuka { margin-bottom: 12px; font-size: 12pt; }
  table.identitas { width: auto; margin: 10px 0 14px 32px; border-collapse: collapse; }
  table.identitas td { padding: 3px 0; font-size: 11.5pt; vertical-align: top; }
  table.identitas td.label { width: 180px; }
  table.identitas td.titik  { width: 14px; }
  .penutup { font-size: 12pt; margin-bottom: 20px; }

  /* ── TANDA TANGAN ───────────────────────────────────────── */
  table.ttd { width: 100%; margin-top: 30px; }
  table.ttd td { text-align: center; vertical-align: top; width: 50%; padding: 0 10px; font-size: 11pt; }
  table.ttd .kota-tgl { margin-bottom: 6px; }
  table.ttd .nama-ttd { font-weight: bold; margin-top: 60px; border-top: 1px solid #000; padding-top: 4px; display: inline-block; min-width: 180px; }
  table.ttd .nip { font-size: 10pt; color: #333; }

  /* ── QR & FOOTER ────────────────────────────────────────── */
  .qr-section { text-align: center; margin-top: 20px; }
  .qr-section img { width: 90px; height: 90px; }
  .qr-section p { font-size: 8pt; color: #666; margin-top: 3px; }
  .verify-code { font-family: monospace; font-size: 9pt; color: #444; letter-spacing: 1px; margin-top: 2px; }

  .kotak-info { border: 1px solid #aaa; padding: 8px 12px; margin: 14px 0; font-size: 10.5pt; background: #f9f9f9; }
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
  <p>Surat Permohonan &amp; Pengantar Magang</p>
</div>
<div class="nomor-surat">Nomor: {{ $documentNumber ?? $nomor ?? ('SP/' . now()->format('Y') . '/' . str_pad($document->id, 4, '0', STR_PAD_LEFT)) }}</div>

<div style="margin-bottom: 12px;">
  Kepada Yth. Pimpinan <strong>{{ $companyName ?? 'Instansi / Perusahaan Mitra' }}</strong><br>
  Di Tempat
</div>

{{-- ISI --}}
<div class="pembuka">
  Yang bertanda tangan di bawah ini, Career Development Center (CDC) &amp; Program Magang Jurusan Teknologi Informasi, menerangkan bahwa:
</div>

<table class="identitas">
  <tr><td class="label">Nama</td><td class="titik">:</td><td><strong>{{ $student?->name ?? 'Mahasiswa' }}</strong></td></tr>
  <tr><td class="label">NIM</td><td class="titik">:</td><td>{{ $student?->nim ?? '-' }}</td></tr>
  <tr><td class="label">Program Studi</td><td class="titik">:</td><td>{{ $student?->prodi ?? 'Teknologi Informasi' }}</td></tr>
  <tr><td class="label">Semester</td><td class="titik">:</td><td>{{ $student?->semester ?? '-' }}</td></tr>
  <tr><td class="label">No. WhatsApp</td><td class="titik">:</td><td>{{ $student?->phone ?? '-' }}</td></tr>
</table>

@php
  $pdfGroupMembers = isset($groupMembers)
      ? collect($groupMembers)->filter()->values()
      : ($student?->currentActiveGroup()?->activeMembers()->with('user')->get()->pluck('user')->filter()
          ->sortByDesc(fn ($member) => (int) ($member->id ?? 0) === (int) ($student?->id ?? 0))
          ->values() ?? collect());
@endphp

@if($pdfGroupMembers->isNotEmpty())
  <div style="font-size: 11.5pt; margin: 6px 0 6px 0; font-weight: bold;">
    Daftar Peserta Kelompok Magang ({{ $pdfGroupMembers->count() }} Mahasiswa):
  </div>
  <table style="width: 100%; border-collapse: collapse; margin: 4px 0 14px 0; font-size: 11pt;">
    <thead>
      <tr style="background: #f1f5f9;">
        <th style="border: 1px solid #333; padding: 5px 8px; width: 36px; text-align: center;">No</th>
        <th style="border: 1px solid #333; padding: 5px 8px; text-align: left;">Nama</th>
        <th style="border: 1px solid #333; padding: 5px 8px; width: 130px; text-align: left;">NIM</th>
        <th style="border: 1px solid #333; padding: 5px 8px; width: 175px; text-align: left;">Program Studi</th>
      </tr>
    </thead>
    <tbody>
      @foreach($pdfGroupMembers as $idx => $member)
        <tr>
          <td style="border: 1px solid #333; padding: 5px 8px; text-align: center;">{{ $idx + 1 }}</td>
          <td style="border: 1px solid #333; padding: 5px 8px;">{{ $member->name ?? '-' }}</td>
          <td style="border: 1px solid #333; padding: 5px 8px;">{{ $member->nim ?? '-' }}</td>
          <td style="border: 1px solid #333; padding: 5px 8px;">{{ $member->prodi ?? 'Teknologi Informasi' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
@endif

<div class="pembuka">
  adalah mahasiswa aktif pada Program Studi Teknologi Informasi dan bermaksud melaksanakan
  <strong>Praktik Kerja Lapangan / Magang MBKM</strong> di instansi/perusahaan yang bersangkutan
  dalam rangka pemenuhan kurikulum akademik semester berjalan.
</div>

<div class="kotak-info">
  {{ $pdfGroupMembers->count() > 1 ? 'Para mahasiswa tersebut di atas' : 'Mahasiswa tersebut di atas' }} telah <strong>memenuhi persyaratan akademik</strong> magang
  yang ditetapkan oleh Program Studi.
  Kami mohon kesediaan Bapak/Ibu untuk dapat menerima yang bersangkutan dalam program magang.
</div>

<div class="penutup">
  Demikian surat pengantar ini dibuat dengan sebenarnya untuk dapat digunakan sebagaimana mestinya.
  Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.
</div>

{{-- TANDA TANGAN --}}
<table class="ttd">
  <tr>
    <td>
      {{-- QR Verifikasi --}}
      <div class="qr-section">
        <img src="data:image/svg+xml;base64,{{ $qrCode }}" width="90" height="90" alt="QR">
        <p>Scan untuk verifikasi keaslian surat</p>
        <p class="verify-code">Kode: {{ $verifyCode }}</p>
      </div>
    </td>
    <td>
      <div class="kota-tgl">{{ $kota ?? config('app.kota_kampus', 'Lhokseumawe') }}, {{ $issuedAt }}</div>
      <div>{{ $signatoryTitle ?? 'Koordinator Program Magang' }},</div>
      <div class="nama-ttd">{{ $issuedBy }}</div>
      <div class="nip">NIP. {{ $nipCoordinator ?? '.....................' }}</div>
    </td>
  </tr>
</table>

</body>
</html>
