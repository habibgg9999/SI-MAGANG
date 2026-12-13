<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi Akademik & Nilai Magang Mahasiswa</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 1.5cm 1.5cm 1.5cm 1.5cm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 9pt;
            line-height: 1.3;
            color: #111;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.5px double #000;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .campus-title {
            text-align: center;
        }
        .campus-title h2 {
            margin: 0;
            font-size: 13pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .campus-title h3 {
            margin: 2px 0;
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .campus-title p {
            margin: 2px 0 0 0;
            font-size: 8pt;
            font-style: italic;
        }
        .doc-title {
            text-align: center;
            margin: 12px 0 14px 0;
        }
        .doc-title h4 {
            margin: 0;
            font-size: 11pt;
            font-weight: bold;
            text-decoration: underline;
            text-transform: uppercase;
        }
        .doc-title p {
            margin: 3px 0 0 0;
            font-size: 8.5pt;
        }
        .content-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            font-size: 8pt;
        }
        .content-table th, .content-table td {
            border: 0.8px solid #333;
            padding: 5px 6px;
            vertical-align: middle;
        }
        .content-table th {
            background-color: #f2f2f2;
            text-align: center;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 7.5pt;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .footer-table td {
            vertical-align: top;
            padding: 0;
        }
        .qr-box {
            font-size: 7.5pt;
            color: #555;
        }
        .signature-box {
            text-align: center;
            font-size: 8.5pt;
        }
    </style>
</head>
<body>

    {{-- KOP SURAT KAMPUS --}}
    @php
        $pdfLogoPath = public_path('images/logo-si-magang.svg');
        $pdfLogoB64 = file_exists($pdfLogoPath) ? base64_encode(file_get_contents($pdfLogoPath)) : null;
    @endphp
    <table class="header-table">
        <tr>
            <td style="width: 12%; text-align: center;">
                @if($pdfLogoB64)
                    <img src="data:image/svg+xml;base64,{{ $pdfLogoB64 }}" alt="SI-MAGANG" style="width:58px;height:42px;">
                @else
                    <table style="width: 50px; height: 50px; border: 2px solid #0E3D32; margin: 0 auto; border-collapse: collapse;">
                        <tr>
                            <td style="text-align: center; vertical-align: middle; font-size: 9pt; font-weight: bold; color: #0E3D32;">PNL</td>
                        </tr>
                    </table>
                @endif
            </td>
            <td style="width: 88%;" class="campus-title">
                <h2>{{ config('app.institution_name', 'Politeknik Negeri Lhokseumawe') }}</h2>
                <h3>{{ config('app.institution_department', 'Jurusan Teknologi Informasi dan Komputer') }}</h3>
                <p>{{ config('app.institution_address') }} &bull; Telp. {{ config('app.institution_phone') }} &bull; Email: {{ config('app.institution_email') }} &bull; Web: {{ config('app.institution_website') }}</p>
            </td>
        </tr>
    </table>

    {{-- JUDUL LAPORAN --}}
    <div class="doc-title">
        <h4>BERITA ACARA REKAPITULASI EVALUASI &amp; AKADEMIK MAGANG INDUSTRI</h4>
        <p>
            Nomor: <strong>{{ $documentNumber ?? ('REKAP-KAPRODI/' . now()->format('Ymd') . '/' . ($angkatan ?: 'ALL')) }}</strong>
            &bull; Tahun Akademik {{ $academicYear ?? (now()->year . '/' . (now()->year + 1)) }}
            @if(!empty($prodi))
                &bull; Prodi: <strong>{{ $prodi }}</strong>
            @endif
            &bull; Angkatan: <strong>{{ $angkatan ? $angkatan : 'Semua Angkatan' }}</strong>
            &bull; Tanggal Cetak: {{ now()->translatedFormat('d F Y') }}
        </p>
    </div>

    {{-- TABEL DATA NILAI MAHASISWA --}}
    <table class="content-table">
        <thead>
            <tr>
                <th style="width: 25px;">No</th>
                <th style="width: 75px;">NIM</th>
                <th>Nama Mahasiswa</th>
                <th style="width: 50px;">Angkatan</th>
                <th>Instansi Magang</th>
                <th>Dosen Pembimbing (DPL)</th>
                <th>Mentor Mitra</th>
                <th style="width: 45px;">Mitra<br>(50%)</th>
                <th style="width: 45px;">DPL<br>(50%)</th>
                <th style="width: 50px;">Nilai<br>Akhir</th>
                <th style="width: 35px;">Huruf<br>Mutu</th>
                <th style="width: 35px;">SKS<br>MBKM</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @forelse($students as $mhs)
                @php
                    $app = $mhs->groupMembers
                        ->map->group
                        ->filter()
                        ->flatMap->applications
                        ->whereIn('status', ['diterima', 'selesai'])
                        ->first();
                    $eval = $app?->evaluations?->where('student_id', $mhs->id)->first();
                @endphp
                <tr>
                    <td class="text-center">{{ $no++ }}</td>
                    <td class="text-center">{{ $mhs->nim ?? '-' }}</td>
                    <td><strong>{{ $mhs->name }}</strong></td>
                    <td class="text-center">{{ $mhs->angkatan ?? '-' }}</td>
                    <td>{{ $app?->company?->name ?? 'Mandiri' }}</td>
                    <td>{{ $app?->dpl?->name ?? 'Belum Ditugaskan' }}</td>
                    <td>{{ $app?->mentor?->name ?? 'Belum Ditugaskan' }}</td>
                    <td class="text-center">{{ $eval?->mentor_final_score !== null ? number_format($eval->mentor_final_score, 1) : '-' }}</td>
                    <td class="text-center">{{ $eval?->dpl_final_score !== null ? number_format($eval->dpl_final_score, 1) : '-' }}</td>
                    <td class="text-center" style="font-weight: bold;">{{ $eval?->final_combined_score !== null ? number_format($eval->final_combined_score, 2) : '-' }}</td>
                    <td class="text-center" style="font-weight: bold;">{{ $eval?->grade_letter ?? '-' }}</td>
                    <td class="text-center">{{ $eval?->mbkm_credits_converted ?? ($eval?->grade_letter ? 20 : '-') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" class="text-center" style="padding: 18px; color: #777;">
                        Tidak ada data mahasiswa magang yang memenuhi kriteria.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- FOOTER / PENGESAHAN --}}
    <table class="footer-table">
        <tr>
            <td style="width: 50%;" class="qr-box">
                @if(isset($qrCode) && $qrCode)
                    <table style="border-collapse: collapse;">
                        <tr>
                            <td style="padding-right: 10px;">
                                <img src="data:image/svg+xml;base64,{{ $qrCode }}" width="75" height="75" alt="QR Verifikasi" style="border: 0.8px solid #999; padding: 2px;">
                            </td>
                            <td style="vertical-align: middle;">
                                <strong>VERIFIKASI SISTEM SI-MAGANG</strong><br>
                                Dokumen resmi {{ config('app.institution_name', 'Politeknik Negeri Lhokseumawe') }}.<br>
                                Terverifikasi digital melalui sistem basis data.<br>
                                <span style="font-size: 6.5pt; color: #555; font-family: monospace;">Kode: {{ $verifyCode ?? '-' }}</span><br>
                                <span style="font-size: 6.5pt; color: #888;">No: {{ $documentNumber ?? '-' }}</span>
                            </td>
                        </tr>
                    </table>
                @endif
            </td>
            <td style="width: 20%;"></td>
            <td style="width: 30%;" class="signature-box">
                <p style="margin: 0;">Ditetapkan di: {{ $kota ?? config('app.kota_kampus', 'Lhokseumawe') }}<br>Pada Tanggal: {{ now()->translatedFormat('d F Y') }}</p>
                <p style="margin: 4px 0 0 0; font-weight: bold;">{{ $signatoryTitle ?? 'Ketua Program Studi' }},</p>
                <div style="height: 50px;"></div>
                <p style="margin: 0; font-weight: bold; text-decoration: underline;">{{ $signatoryName ?? 'Kepala Program Studi' }}</p>
                <p style="margin: 2px 0 0 0;">NIP. {{ ($signatoryNip ?? null) ?: '.....................' }}</p>
            </td>
        </tr>
    </table>

</body>
</html>
