<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.45; }
        .kop { border-bottom: 3px double #0f172a; padding-bottom: 12px; margin-bottom: 16px; text-align: center; }
        .kop-org { font-size: 10px; font-weight: bold; letter-spacing: 1.2px; color: #4338ca; text-transform: uppercase; }
        .kop-title { font-size: 15px; font-weight: bold; color: #0f172a; margin-top: 3px; text-transform: uppercase; }
        .kop-sub { font-size: 10px; color: #475569; margin-top: 2px; }

        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta-table td { padding: 4px 6px; vertical-align: top; font-size: 10px; }
        .meta-label { width: 18%; font-weight: bold; color: #475569; }
        .meta-sep { width: 2%; color: #64748b; }
        .meta-val { width: 30%; color: #0f172a; }

        .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .summary-table td { width: 33.33%; border: 1px solid #cbd5e1; background: #f8fafc; padding: 8px 10px; text-align: center; }
        .sum-num { font-size: 15px; font-weight: bold; color: #0f172a; }
        .sum-lbl { font-size: 9px; color: #64748b; text-transform: uppercase; margin-top: 2px; }

        .data-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .data-table th { background: #1e293b; color: #ffffff; font-size: 9.5px; text-transform: uppercase; letter-spacing: 0.4px; padding: 8px 7px; border: 1px solid #1e293b; }
        .data-table td { border: 1px solid #cbd5e1; padding: 7px; font-size: 10px; }
        .row-even { background: #f8fafc; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .badge-done { color: #047857; font-weight: bold; }
        .badge-wait { color: #b45309; font-weight: bold; }

        .note-box { margin-top: 12px; padding: 8px 10px; background: #f1f5f9; border-left: 3px solid #4338ca; font-size: 9.5px; color: #334155; }

        .footer-table { width: 100%; border-collapse: collapse; margin-top: 28px; }
        .footer-table td { vertical-align: top; }
        .qr-cell { width: 45%; font-size: 9px; color: #475569; }
        .sign-cell { width: 55%; text-align: center; font-size: 10px; }
        .sign-space { height: 58px; }
        .sign-name { font-weight: bold; text-decoration: underline; color: #0f172a; }
    </style>
</head>
<body>

    <div class="kop">
        <div class="kop-org">Sistem Informasi Manajemen Magang (SI-MAGANG)</div>
        <div class="kop-title">Berita Acara & Rekapitulasi Penilaian Mentor Industri</div>
        <div class="kop-sub">Nomor Dokumen: {{ $docNumber }} &bull; Diterbitkan: {{ now()->translatedFormat('d F Y') }}</div>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Nama Mentor</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><strong>{{ $mentor->name }}</strong></td>
            <td class="meta-label">Instansi Mitra</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><strong>{{ $companyName }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">Jabatan</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $mentor->jabatan ?? 'Mentor Industri' }}</td>
            <td class="meta-label">Email Resmi</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $mentor->email }}</td>
        </tr>
    </table>

    @php
        $totalCount  = $records->count();
        $scoredCount = $records->filter(fn($r) => $r['evaluation']?->mentor_evaluated_at !== null)->count();
        $waitCount   = $totalCount - $scoredCount;
    @endphp
    <table class="summary-table">
        <tr>
            <td>
                <div class="sum-num">{{ $totalCount }}</div>
                <div class="sum-lbl">Total Mahasiswa Bimbingan</div>
            </td>
            <td>
                <div class="sum-num" style="color:#047857;">{{ $scoredCount }}</div>
                <div class="sum-lbl">Sudah Dinilai & Terkunci</div>
            </td>
            <td>
                <div class="sum-num" style="color:#b45309;">{{ $waitCount }}</div>
                <div class="sum-lbl">Menunggu Penilaian</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th width="5%" class="text-center">No</th>
                <th width="27%">Nama Mahasiswa</th>
                <th width="14%" class="text-center">NIM</th>
                <th width="18%">Program Studi</th>
                <th width="10%" class="text-center">Soft Skills</th>
                <th width="10%" class="text-center">Hard Skills</th>
                <th width="8%" class="text-center">Rata-rata</th>
                <th width="12%" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $i => $rec)
                @php $eval = $rec['evaluation']; @endphp
                <tr class="{{ $i % 2 === 1 ? 'row-even' : '' }}">
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td><strong>{{ $rec['student']->name }}</strong></td>
                    <td class="text-center">{{ $rec['student']->nim ?? '-' }}</td>
                    <td>{{ $rec['student']->prodi ?? '-' }}</td>
                    <td class="text-center">{{ $eval?->mentor_softskills_score ?? '-' }}</td>
                    <td class="text-center">{{ $eval?->mentor_hardskills_score ?? '-' }}</td>
                    <td class="text-center"><strong>{{ $eval?->mentor_final_score !== null ? number_format($eval->mentor_final_score, 2) : '-' }}</strong></td>
                    <td class="text-center">
                        @if($eval?->mentor_evaluated_at)
                            <span class="badge-done">Terkunci</span>
                        @else
                            <span class="badge-wait">Belum Dinilai</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding:16px; color:#64748b;">Belum ada data mahasiswa bimbingan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="note-box">
        <strong>Keterangan Perhitungan:</strong> Nilai Akhir Mentor dihitung dari rata-rata <em>Soft Skills</em> dan <em>Hard Skills</em> (skala 0–100) dengan bobot <strong>50%</strong> terhadap Nilai Akhir Magang mahasiswa (digabungkan dengan 50% evaluasi Dosen Pembimbing Lapangan).
    </div>

    <table class="footer-table">
        <tr>
            <td class="qr-cell">
                <img src="data:image/svg+xml;base64,{{ $qrCode }}" width="78" height="78" alt="QR Verifikasi"><br>
                <div style="margin-top:4px;">
                    <strong>Verifikasi Keaslian Dokumen</strong><br>
                    Kode: <span style="font-family:monospace;">{{ $verifyCode }}</span>
                </div>
            </td>
            <td class="sign-cell">
                <div>{{ $companyName }}, {{ now()->translatedFormat('d F Y') }}</div>
                <div>Mentor Industri / Pembimbing Lapangan,</div>
                <div class="sign-space"></div>
                <div class="sign-name">{{ $mentor->name }}</div>
                <div style="color:#475569; font-size:9.5px;">{{ $mentor->jabatan ?? 'Mentor Industri' }}</div>
            </td>
        </tr>
    </table>

</body>
</html>
