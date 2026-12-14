<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Kendali Bimbingan Magang – {{ $student->name ?? 'Mahasiswa' }}</title>
    <style>
        @page {
            margin: 16mm 15mm 18mm 15mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 8.8pt;
            color: #0f172a;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        table.kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.5px solid #0f172a;
        }
        table.kop-table td {
            vertical-align: middle;
            padding-bottom: 6px;
            text-align: center;
        }
        .kop-ministry {
            font-size: 7.8pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #334155;
        }
        .kop-campus {
            font-size: 12.5pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            color: #0f172a;
            margin-top: 1px;
        }
        .kop-dept {
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #1e3a8a;
            margin-top: 1px;
        }
        .kop-addr {
            font-size: 7.4pt;
            color: #475569;
            margin-top: 2px;
        }
        .kop-double-rule {
            border-top: 1px solid #0f172a;
            margin-top: 2px;
            margin-bottom: 10px;
        }
        .doc-header {
            text-align: center;
            margin-bottom: 10px;
        }
        .doc-badge {
            display: inline-block;
            background: #eef2ff;
            color: #3730a3;
            border: 1px solid #c7d2fe;
            border-radius: 4px;
            padding: 2px 8px;
            font-size: 7pt;
            font-weight: bold;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .doc-title {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
            margin: 0;
        }
        .doc-number {
            font-size: 8pt;
            color: #475569;
            margin-top: 2px;
        }
        .meta-box {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #f8fafc;
            margin-bottom: 9px;
            overflow: hidden;
        }
        .meta-box-title {
            background: #1e293b;
            color: #ffffff;
            font-size: 7.2pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            padding: 4px 8px;
        }
        table.meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.meta-table td {
            padding: 3.5px 7px;
            vertical-align: top;
            font-size: 8.2pt;
            border-bottom: 1px solid #e2e8f0;
        }
        table.meta-table tr:last-child td {
            border-bottom: none;
        }
        .meta-lbl {
            width: 18%;
            font-weight: bold;
            color: #475569;
        }
        .meta-sep {
            width: 2%;
            text-align: center;
            color: #64748b;
        }
        .meta-val {
            width: 30%;
            color: #0f172a;
        }
        table.kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        table.kpi-table td {
            width: 25%;
            border: 1px solid #cbd5e1;
            padding: 5px;
            text-align: center;
            background: #ffffff;
        }
        .kpi-lbl {
            font-size: 6.8pt;
            text-transform: uppercase;
            font-weight: bold;
            color: #64748b;
        }
        .kpi-num {
            font-size: 11pt;
            font-weight: bold;
            margin-top: 1px;
        }
        table.log-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        table.log-table thead th {
            background: #1e293b;
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            padding: 5.5px 6px;
            border: 1px solid #1e293b;
            text-align: left;
        }
        table.log-table tbody td {
            border: 1px solid #cbd5e1;
            padding: 5.5px 6px;
            vertical-align: top;
            font-size: 8pt;
            line-height: 1.38;
        }
        table.log-table tbody tr:nth-child(even) td {
            background: #f8fafc;
        }
        .pill-acc {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            border-radius: 3px;
            padding: 1.5px 6px;
            font-size: 7pt;
            font-weight: bold;
        }
        .pill-rev {
            display: inline-block;
            background: #ffe4e6;
            color: #9f1239;
            border: 1px solid #fda4af;
            border-radius: 3px;
            padding: 1.5px 6px;
            font-size: 7pt;
            font-weight: bold;
        }
        .pill-wait {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
            border-radius: 3px;
            padding: 1.5px 6px;
            font-size: 7pt;
            font-weight: bold;
        }
        table.footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            page-break-inside: avoid;
        }
        table.footer-table td {
            vertical-align: top;
        }
        .qr-box {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #f8fafc;
            padding: 7px 9px;
            width: 92%;
        }
        .sig-space {
            height: 17mm;
        }
    </style>
</head>
<body>
    @php
        $totalCount    = $consultations->count();
        $approvedCount = $consultations->where('status', 'approved')->count();
        $revisionCount = $consultations->where('status', 'revision')->count();
        $pendingCount  = $consultations->where('status', 'pending')->count();
    @endphp

    {{-- KOP SURAT RESMI PNL --}}
    <table class="kop-table">
        <tr>
            <td>
                <div class="kop-ministry">Kementerian Pendidikan Tinggi, Sains, dan Teknologi</div>
                <div class="kop-campus">{{ config('app.institution_name', 'Politeknik Negeri Lhokseumawe') }}</div>
                <div class="kop-dept">{{ config('app.institution_department', 'Jurusan Teknologi Informasi dan Komputer — Program Studi Teknik Informatika') }}</div>
                <div class="kop-addr">{{ config('app.institution_address', 'Jl. Banda Aceh – Medan Km. 280,3 Buketrata, Lhokseumawe 24301') }}</div>
            </td>
        </tr>
    </table>
    <div class="kop-double-rule"></div>

    {{-- JUDUL DOKUMEN --}}
    <div class="doc-header">
        <div class="doc-badge">Dokumen Kendali Akademik SI-MAGANG</div>
        <h1 class="doc-title">Kartu Kendali Bimbingan Magang Industri</h1>
        <div class="doc-number">Nomor: <strong>{{ $docNumber }}</strong></div>
    </div>

    {{-- IDENTITAS MAHASISWA & DPL --}}
    <div class="meta-box">
        <div class="meta-box-title">Identitas Mahasiswa &amp; Dosen Pembimbing Lapangan</div>
        <table class="meta-table">
            <tr>
                <td class="meta-lbl">Nama Mahasiswa</td>
                <td class="meta-sep">:</td>
                <td class="meta-val"><strong>{{ $student->name }}</strong></td>
                <td class="meta-lbl">Instansi Mitra</td>
                <td class="meta-sep">:</td>
                <td class="meta-val"><strong>{{ $application->company?->name ?? '-' }}</strong></td>
            </tr>
            <tr>
                <td class="meta-lbl">NIM / Prodi</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">{{ $student->nim ?? '-' }} / {{ $student->prodi ?? 'Teknik Informatika' }}</td>
                <td class="meta-lbl">Dosen Pembimbing</td>
                <td class="meta-sep">:</td>
                <td class="meta-val"><strong>{{ $application->dpl?->name ?? 'Belum Ditetapkan' }}</strong></td>
            </tr>
            <tr>
                <td class="meta-lbl">Kelompok Magang</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">{{ $application->group?->name ?? '-' }}</td>
                <td class="meta-lbl">NIP DPL</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">{{ $application->dpl?->nip ?? '-' }}</td>
            </tr>
        </table>
    </div>

    {{-- RINGKASAN PERTEMUAN --}}
    <table class="kpi-table">
        <tr>
            <td>
                <div class="kpi-lbl">Total Pertemuan</div>
                <div class="kpi-num" style="color: #0f172a;">{{ $totalCount }}</div>
            </td>
            <td>
                <div class="kpi-lbl">Disetujui (ACC DPL)</div>
                <div class="kpi-num" style="color: #15803d;">{{ $approvedCount }}</div>
            </td>
            <td>
                <div class="kpi-lbl">Perlu Tindak Lanjut</div>
                <div class="kpi-num" style="color: #be123c;">{{ $revisionCount }}</div>
            </td>
            <td>
                <div class="kpi-lbl">Menunggu Respon</div>
                <div class="kpi-num" style="color: #b45309;">{{ $pendingCount }}</div>
            </td>
        </tr>
    </table>

    {{-- TABEL CATATAN BIMBINGAN --}}
    <table class="log-table">
        <thead>
            <tr>
                <th style="width: 6%; text-align: center;">No</th>
                <th style="width: 17%;">Tanggal &amp; Metode</th>
                <th style="width: 36%;">Topik &amp; Uraian Konsultasi Mahasiswa</th>
                <th style="width: 28%;">Arahan / Masukan DPL</th>
                <th style="width: 13%; text-align: center;">Status / Paraf</th>
            </tr>
        </thead>
        <tbody>
            @forelse($consultations as $idx => $c)
                <tr>
                    <td style="text-align: center; font-weight: bold;">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $c->consultation_date->translatedFormat('d M Y') }}</strong><br>
                        <span style="font-size: 7.3pt; color: #475569;">{{ $c->methodLabel() }}</span><br>
                        <span style="font-size: 7pt; color: #3730a3;">{{ $c->categoryLabel() }}</span>
                    </td>
                    <td>
                        <strong>{{ $c->topic }}</strong>
                        <div style="margin-top: 2px; color: #334155;">{{ $c->student_notes }}</div>
                    </td>
                    <td>
                        @if($c->dpl_feedback)
                            {{ $c->dpl_feedback }}
                        @else
                            <span style="color: #94a3b8; font-style: italic;">Menunggu tanggapan DPL</span>
                        @endif
                    </td>
                    <td style="text-align: center;">
                        @if($c->status === 'approved')
                            <span class="pill-acc">ACC DPL</span>
                            @if($c->reviewed_at)
                                <div style="font-size: 6.8pt; color: #64748b; margin-top: 2px;">{{ $c->reviewed_at->format('d/m/Y') }}</div>
                            @endif
                        @elseif($c->status === 'revision')
                            <span class="pill-rev">REVISI</span>
                        @else
                            <span class="pill-wait">MENUNGGU</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 16px; color: #64748b;">
                        Belum terdapat catatan pertemuan bimbingan pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- PENGESAHAN & QR CODE VERIFIKASI --}}
    <table class="footer-table">
        <tr>
            <td style="width: 55%;">
                <div class="qr-box">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 72px; vertical-align: middle;">
                                <img src="{{ $qrCode }}" alt="QR Verifikasi" style="width: 64px; height: 64px;">
                            </td>
                            <td style="vertical-align: middle; font-size: 7.4pt; color: #334155; line-height: 1.4;">
                                <strong style="color: #0f172a; text-transform: uppercase;">Verifikasi Keaslian Digital</strong><br>
                                Kode: <strong>{{ $verifyCode }}</strong><br>
                                Pindai QR Code untuk memverifikasi status Kartu Kendali Bimbingan mahasiswa pada portal resmi SI-MAGANG.
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
            <td style="width: 45%; text-align: center; font-size: 8.5pt;">
                <div>{{ $kota ?? 'Lhokseumawe' }}, {{ now()->translatedFormat('d F Y') }}</div>
                <div><strong>Dosen Pembimbing Lapangan (DPL)</strong></div>
                <div class="sig-space"></div>
                <div style="font-weight: bold; text-decoration: underline;">{{ $application->dpl?->name ?? '........................................' }}</div>
                <div style="font-size: 7.8pt; color: #475569;">NIP. {{ $application->dpl?->nip ?? '-' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
