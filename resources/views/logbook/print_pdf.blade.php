<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap E-Logbook – {{ $student->name ?? 'Mahasiswa' }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.45; }
        .kop { border-bottom: 3px double #0f172a; padding-bottom: 12px; margin-bottom: 16px; text-align: center; }
        .kop-org { font-size: 10px; font-weight: bold; letter-spacing: 1.2px; color: #4338ca; text-transform: uppercase; }
        .kop-title { font-size: 15px; font-weight: bold; color: #0f172a; margin-top: 3px; text-transform: uppercase; }
        .kop-sub { font-size: 10px; color: #475569; margin-top: 2px; }

        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta-table td { padding: 3.5px 5px; vertical-align: top; font-size: 10px; }
        .meta-label { width: 18%; font-weight: bold; color: #475569; }
        .meta-sep { width: 2%; color: #64748b; }
        .meta-val { width: 30%; color: #0f172a; }

        .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .summary-table td { width: 25%; border: 1px solid #cbd5e1; background: #f8fafc; padding: 8px 6px; text-align: center; }
        .sum-num { font-size: 15px; font-weight: bold; color: #0f172a; }
        .sum-lbl { font-size: 9px; color: #64748b; text-transform: uppercase; margin-top: 2px; }

        .data-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        .data-table th { background: #1e293b; color: #ffffff; font-size: 9px; text-transform: uppercase; letter-spacing: 0.4px; padding: 8px 6px; border: 1px solid #1e293b; }
        .data-table td { border: 1px solid #cbd5e1; padding: 6px; font-size: 9.5px; vertical-align: top; }
        .row-even { background: #f8fafc; }
        .text-center { text-align: center; }
        .badge-hadir { color: #047857; font-weight: bold; }
        .badge-izin  { color: #b45309; font-weight: bold; }
        .badge-sakit { color: #b91c1c; font-weight: bold; }

        .sign-table { width: 100%; border-collapse: collapse; margin-top: 28px; }
        .sign-table td { width: 33.33%; text-align: center; vertical-align: top; font-size: 9.5px; padding: 0 8px; }
        .sign-space { height: 54px; }
        .sign-name { font-weight: bold; text-decoration: underline; color: #0f172a; }
        .sign-sub { font-size: 8.5px; color: #475569; margin-top: 2px; }

        .qr-wrap { margin-top: 20px; padding-top: 10px; border-top: 1px solid #e2e8f0; text-align: left; }
        .qr-table { width: 100%; border-collapse: collapse; }
        .qr-table td { vertical-align: middle; font-size: 8.5px; color: #64748b; }
    </style>
</head>
<body>

    <div class="kop">
        <div class="kop-org">Sistem Informasi Manajemen Magang (SI-MAGANG)</div>
        <div class="kop-title">Rekapitulasi E-Logbook Harian Mahasiswa</div>
        <div class="kop-sub">
            Nomor Dokumen: LOG/{{ now()->format('Ymd') }}/{{ $application->id }} &bull;
            Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB
        </div>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Nama Mahasiswa</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><strong>{{ $student->name ?? '-' }}</strong></td>
            <td class="meta-label">Instansi Mitra</td>
            <td class="meta-sep">:</td>
            <td class="meta-val"><strong>{{ $application->company?->name ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="meta-label">NIM</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $student->nim ?? '-' }}</td>
            <td class="meta-label">Mentor Lapangan</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $application->mentor?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Program Studi</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $student->prodi ?? '-' }}</td>
            <td class="meta-label">Dosen Pembimbing</td>
            <td class="meta-sep">:</td>
            <td class="meta-val">{{ $application->dpl?->name ?? '-' }}</td>
        </tr>
    </table>

    @php
        $hadir = $logbooks->where('attendance_status', 'hadir')->count();
        $izin  = $logbooks->where('attendance_status', 'izin')->count();
        $sakit = $logbooks->where('attendance_status', 'sakit')->count();
    @endphp
    <table class="summary-table">
        <tr>
            <td>
                <div class="sum-num" style="color:#047857;">{{ $hadir }}</div>
                <div class="sum-lbl">Total Hadir</div>
            </td>
            <td>
                <div class="sum-num" style="color:#b45309;">{{ $izin }}</div>
                <div class="sum-lbl">Total Izin</div>
            </td>
            <td>
                <div class="sum-num" style="color:#b91c1c;">{{ $sakit }}</div>
                <div class="sum-lbl">Total Sakit</div>
            </td>
            <td>
                <div class="sum-num">{{ $logbooks->count() }}</div>
                <div class="sum-lbl">Total Entri</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th width="5%" class="text-center">No</th>
                <th width="11%" class="text-center">Tanggal</th>
                <th width="8%" class="text-center">Masuk</th>
                <th width="8%" class="text-center">Pulang</th>
                <th width="9%" class="text-center">Status</th>
                <th width="36%">Deskripsi Kegiatan</th>
                <th width="13%" class="text-center">Foto Bukti</th>
                <th width="10%" class="text-center">Validasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logbooks as $i => $log)
                @php
                    $cls = match($log->attendance_status) {
                        'hadir' => 'badge-hadir',
                        'izin'  => 'badge-izin',
                        'sakit' => 'badge-sakit',
                        default => '',
                    };
                @endphp
                <tr class="{{ $i % 2 === 1 ? 'row-even' : '' }}">
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="text-center">{{ \Carbon\Carbon::parse($log->date)->format('d/m/Y') }}</td>
                    <td class="text-center">{{ $log->time_in ? \Illuminate\Support\Str::substr($log->time_in, 0, 5) : '-' }}</td>
                    <td class="text-center">{{ $log->time_out ? \Illuminate\Support\Str::substr($log->time_out, 0, 5) : '-' }}</td>
                    <td class="text-center {{ $cls }}">{{ ucfirst($log->attendance_status) }}</td>
                    <td>{{ $log->activity_description }}</td>
                    <td class="text-center">
                        @if(!empty($log->photo_data_uri))
                            <img src="{{ $log->photo_data_uri }}" alt="Bukti" style="max-width:56px; max-height:44px; border-radius:4px; border:1px solid #cbd5e1;">
                        @elseif(!empty($log->photo_proof))
                            <span style="font-size:8px; color:#475569;">Terlampir di Web</span>
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-center">{{ $log->is_acknowledged ? 'Diakui' : 'Menunggu' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 18px; color: #64748b;">Belum ada entri logbook yang tercatat.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                <div>Mahasiswa Peserta Magang,</div>
                <div class="sign-space"></div>
                <div class="sign-name">{{ $student->name ?? '______________________' }}</div>
                <div class="sign-sub">NIM. {{ $student->nim ?? '-' }}</div>
            </td>
            <td>
                <div>Mentor Industri / Lapangan,</div>
                <div class="sign-space"></div>
                <div class="sign-name">{{ $application->mentor?->name ?? '______________________' }}</div>
                <div class="sign-sub">{{ $application->mentor?->jabatan ?? 'Pembimbing Lapangan' }}</div>
            </td>
            <td>
                <div>Dosen Pembimbing Lapangan,</div>
                <div class="sign-space"></div>
                <div class="sign-name">{{ $application->dpl?->name ?? '______________________' }}</div>
                <div class="sign-sub">NIP. {{ $application->dpl?->nip ?? '-' }}</div>
            </td>
        </tr>
    </table>

    <div class="qr-wrap">
        <table class="qr-table">
            <tr>
                <td width="72">
                    <img src="{{ $qrCode }}" width="64" height="64" alt="QR Verifikasi">
                </td>
                <td>
                    <strong>Verifikasi Keaslian Dokumen</strong><br>
                    Pindai QR Code di samping atau kunjungi portal verifikasi SI-MAGANG.<br>
                    Kode Verifikasi: <span style="font-family: monospace; color: #0f172a;">{{ $verifyCode ?? '-' }}</span>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>
