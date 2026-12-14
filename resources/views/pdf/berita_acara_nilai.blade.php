<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
<title>Berita Acara Penilaian Magang</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: "Times New Roman", Times, serif; font-size: 10.5pt; color: #111; }

  /* ── KOP ── */
  table.kop { width: 100%; border-bottom: 3px solid #000; padding-bottom: 8px; margin-bottom: 6px; }
  table.kop td.logo { width: 75px; text-align: center; vertical-align: middle; }
  table.kop td.instansi { text-align: center; vertical-align: middle; }
  table.kop td.instansi .nama-kampus { font-size: 14pt; font-weight: bold; text-transform: uppercase; }
  table.kop td.instansi .alamat { font-size: 8.5pt; color: #333; margin-top: 2px; }
  .garis-tipis { border-top: 1px solid #000; margin-top: 2px; }

  /* ── JUDUL ── */
  .judul-surat { text-align: center; margin: 14px 0 4px; }
  .judul-surat p { font-size: 13pt; font-weight: bold; text-decoration: underline; text-transform: uppercase; }
  .nomor-surat { text-align: center; font-size: 10pt; margin-bottom: 12px; }

  /* ── DOC META ── */
  table.meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 10pt; }
  table.meta td { padding: 2px 4px; }
  table.meta td.lbl { width: 180px; font-weight: bold; }
  table.meta td.sep { width: 10px; }

  /* ── TABEL NILAI ── */
  table.nilai { width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-top: 10px; }
  table.nilai th { background: #1a3c34; color: #fff; padding: 6px 5px; text-align: center; border: 1px solid #555; }
  table.nilai td { padding: 5px; border: 1px solid #bbb; vertical-align: middle; }
  table.nilai tr:nth-child(even) td { background: #f2f8f3; }
  table.nilai td.center { text-align: center; }
  table.nilai td.right  { text-align: right; }
  table.nilai td.bold   { font-weight: bold; }
  .grade-label { font-weight: bold; display: inline-block; padding: 1px 6px; border-radius: 3px; }

  /* ── REKAPITULASI ── */
  table.rekap { width: 50%; border-collapse: collapse; margin: 10px 0; font-size: 10pt; }
  table.rekap td { padding: 4px 6px; border: 1px solid #bbb; }
  table.rekap td.lbl { font-weight: bold; background: #f0f0f0; }

  /* ── TTD ── */
  table.ttd { width: 100%; margin-top: 25px; border-collapse: collapse; }
  table.ttd td { text-align: center; vertical-align: top; width: 33.33%; padding: 0 8px; font-size: 10.5pt; }
  .nama-ttd { font-weight: bold; margin-top: 55px; border-top: 1px solid #000; padding-top: 4px; display: inline-block; min-width: 170px; font-size: 10pt; }
  .nip-label { font-size: 9pt; color: #333; }

  /* ── QR ── */
  .qr-section { text-align: center; }
  .qr-section img { width: 80px; height: 80px; }
  .qr-section p { font-size: 7.5pt; color: #666; margin-top: 2px; }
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
        <img src="data:image/svg+xml;base64,{{ $pdfLogoB64 }}" alt="SI-MAGANG" style="width:62px;height:45px;">
      @endif
    </td>
    <td class="instansi">
      <div class="nama-kampus">{{ config('app.institution_name', 'Politeknik Negeri Lhokseumawe') }}</div>
      <div class="alamat">{{ config('app.institution_department', 'Jurusan Teknologi Informasi dan Komputer') }} &bull; {{ config('app.institution_address') }} &bull; Telp. {{ config('app.institution_phone') }}</div>
    </td>
  </tr>
</table>
<div class="garis-tipis"></div>

{{-- JUDUL --}}
<div class="judul-surat">
  <p>Berita Acara Penilaian Magang</p>
</div>
<div class="nomor-surat">Nomor: {{ $documentNumber ?? $nomor ?? ('BA-NILAI/' . now()->format('Y/m') . '/' . str_pad(1, 3, '0', STR_PAD_LEFT)) }}</div>

{{-- META INFO --}}
<table class="meta">
  <tr><td class="lbl">Tanggal Cetak</td><td class="sep">:</td><td>{{ now()->translatedFormat('d F Y') }}</td>
      <td class="lbl">Total Mahasiswa</td><td class="sep">:</td><td>{{ $evaluations->count() }} orang</td></tr>
  <tr><td class="lbl">Tahun Akademik</td><td class="sep">:</td><td>{{ now()->year }}/{{ now()->year + 1 }}</td>
      <td class="lbl">Status Dokumen</td><td class="sep">:</td><td>Rekap Internal Prodi (Tidak Terhubung SIAKAD)</td></tr>
  @if(!empty($filterProdi))
  <tr><td class="lbl">Filter Prodi</td><td class="sep">:</td><td>{{ $filterProdi }}</td><td colspan="3"></td></tr>
  @endif
</table>

{{-- TABEL NILAI --}}
<table class="nilai">
  <thead>
    <tr>
      <th rowspan="2" style="width:28px;">No</th>
      <th rowspan="2">Nama Mahasiswa</th>
      <th rowspan="2">NIM</th>
      <th rowspan="2">Prodi</th>
      <th rowspan="2">Instansi</th>
      <th colspan="2">Nilai Mentor Mitra (50%)</th>
      <th colspan="3">Nilai DPL (50%)</th>
      <th rowspan="2">Nilai Akhir</th>
      <th rowspan="2">Mutu</th>
      <th rowspan="2">SKS MBKM</th>
    </tr>
    <tr>
      <th>Soft</th><th>Hard</th>
      <th>Log</th><th>Lap</th><th>Sidang</th>
    </tr>
  </thead>
  <tbody>
    @php
      $totalFinal = 0; $countFinal = 0;
      $gradeCount = [];
    @endphp
    @forelse($evaluations as $i => $eval)
    @php
      if ($eval->final_combined_score !== null) {
          $totalFinal += (float) $eval->final_combined_score;
          $countFinal++;
          $g = $eval->grade_letter ?? 'N/A';
          $gradeCount[$g] = ($gradeCount[$g] ?? 0) + 1;
      }
      $gradeColor = match($eval->grade_letter ?? '') {
          'A'  => '#d1fae5', 'AB' => '#a7f3d0',
          'B'  => '#cffafe', 'BC' => '#e0f2fe',
          'C'  => '#fef3c7', 'D'  => '#fed7aa',
          'E'  => '#fee2e2', default => '#f3f4f6',
      };
    @endphp
    <tr>
      <td class="center">{{ $i + 1 }}</td>
      <td>{{ $eval->student?->name ?? '-' }}</td>
      <td class="center" style="font-family:monospace;font-size:9pt;">{{ $eval->student?->nim ?? '-' }}</td>
      <td>{{ $eval->student?->prodi ?? '-' }}</td>
      <td>{{ $eval->application?->company?->name ?? '-' }}</td>
      <td class="center">{{ $eval->mentor_softskills_score ?? '-' }}</td>
      <td class="center">{{ $eval->mentor_hardskills_score ?? '-' }}</td>
      <td class="center">{{ $eval->dpl_logbook_score ?? '-' }}</td>
      <td class="center">{{ $eval->dpl_report_score ?? '-' }}</td>
      <td class="center">{{ $eval->dpl_defense_score ?? '-' }}</td>
      <td class="center bold" style="{{ $eval->final_combined_score !== null ? 'font-size:11pt;' : '' }}">
        {{ $eval->final_combined_score !== null ? number_format((float) $eval->final_combined_score, 2) : '—' }}
      </td>
      <td class="center" style="background:{{ $gradeColor }};">
        <span class="grade-label">{{ $eval->grade_letter ?? '—' }}</span>
      </td>
      <td class="center">{{ $eval->mbkm_credits_converted ?? 20 }}</td>
    </tr>
    @empty
    <tr><td colspan="13" style="text-align:center;padding:16px;color:#666;">Belum ada data evaluasi.</td></tr>
    @endforelse

    {{-- BARIS RATA-RATA --}}
    @if($countFinal > 0)
    <tr>
      <td colspan="10" style="background:#1a3c34;color:#fff;font-weight:bold;text-align:right;padding-right:10px;border-color:#555;">Rata-rata Nilai Akhir Prodi:</td>
      <td class="center" style="background:#1a3c34;color:#fff;font-weight:bold;border-color:#555;font-size:11pt;">{{ number_format($totalFinal / $countFinal, 2) }}</td>
      <td colspan="2" style="background:#1a3c34;color:#fff;border-color:#555;"></td>
    </tr>
    @endif
  </tbody>
</table>

{{-- REKAPITULASI DISTRIBUSI HURUF MUTU --}}
@if(!empty($gradeCount))
<div style="margin-top:12px;font-size:10pt;font-weight:bold;">Distribusi Huruf Mutu:</div>
<table class="rekap" style="margin-top:5px;">
  <tr>
    @foreach(['A','AB','B','BC','C','D','E'] as $g)
    <td class="lbl" style="text-align:center;">{{ $g }}</td>
    @endforeach
  </tr>
  <tr>
    @foreach(['A','AB','B','BC','C','D','E'] as $g)
    <td style="text-align:center;">{{ $gradeCount[$g] ?? 0 }}</td>
    @endforeach
  </tr>
</table>
@endif

{{-- TANDA TANGAN --}}
<table class="ttd">
  <tr>
    <td>
      <div>Koordinator Magang,</div>
      <div class="nama-ttd">{{ $coordinatorName ?? 'Koordinator Program Magang' }}</div>
      <div class="nip-label">NIP. {{ $coordinatorNip ?: '-' }}</div>
    </td>
    <td>
      <div>Ketua Program Studi,</div>
      <div class="nama-ttd">{{ $kaprodiName ?? 'Ketua Program Studi' }}</div>
      <div class="nip-label">NIP. {{ $kaprodiNip ?: '-' }}</div>
    </td>
    <td>
      <div class="qr-section">
        <img src="data:image/svg+xml;base64,{{ $qrCode }}" width="80" height="80" alt="QR">
        <p>Scan untuk verifikasi dokumen</p>
        <p style="font-family:monospace;font-size:8pt;letter-spacing:1px;">{{ $verifyCode }}</p>
      </div>
    </td>
  </tr>
</table>

</body>
</html>
