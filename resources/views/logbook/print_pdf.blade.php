<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi E-Logbook Magang – {{ $student->name ?? 'Mahasiswa' }}</title>
    <style>
        @page {
            margin: 18mm 16mm 20mm 16mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9.2pt;
            color: #0f172a;
            line-height: 1.42;
            margin: 0;
            padding: 0;
        }

        /* ── KOP SURAT RESMI PNL ── */
        table.kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 6px;
        }
        table.kop-table td {
            vertical-align: middle;
            padding-bottom: 7px;
        }
        table.kop-table td.kop-logo {
            width: 68px;
            text-align: center;
        }
        table.kop-table td.kop-text {
            text-align: center;
            padding-right: 24px;
        }
        .kop-ministry {
            font-size: 8pt;
            font-weight: bold;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: #334155;
        }
        .kop-campus {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            color: #0f172a;
            margin-top: 1px;
        }
        .kop-dept {
            font-size: 9.8pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #1e3a8a;
            margin-top: 1px;
        }
        .kop-addr {
            font-size: 7.5pt;
            color: #475569;
            margin-top: 2px;
        }
        .kop-double-rule {
            border-top: 1px solid #0f172a;
            margin-top: 2px;
            margin-bottom: 11px;
        }

        /* ── JUDUL DOKUMEN ── */
        .doc-header {
            text-align: center;
            margin-bottom: 11px;
        }
        .doc-badge {
            display: inline-block;
            background: #eef2ff;
            color: #3730a3;
            border: 1px solid #c7d2fe;
            border-radius: 4px;
            padding: 2px 9px;
            font-size: 7.3pt;
            font-weight: bold;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .doc-title {
            font-size: 11.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            color: #0f172a;
            margin: 0;
        }
        .doc-number {
            font-size: 8.2pt;
            color: #475569;
            margin-top: 2px;
        }

        /* ── KARTU IDENTITAS PESERTA & MITRA ── */
        .meta-box {
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            background: #f8fafc;
            margin-bottom: 10px;
            overflow: hidden;
        }
        .meta-box-title {
            background: #1e293b;
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: bold;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            padding: 4.5px 10px;
        }
        table.meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.meta-table td {
            padding: 3.5px 8px;
            vertical-align: top;
            font-size: 8.4pt;
            border-bottom: 1px solid #e2e8f0;
        }
        table.meta-table tr:last-child td {
            border-bottom: none;
        }
        .meta-label {
            width: 17%;
            font-weight: bold;
            color: #475569;
        }
        .meta-sep {
            width: 2%;
            color: #64748b;
            text-align: center;
        }
        .meta-val {
            width: 31%;
            color: #0f172a;
        }

        /* ── RINGKASAN STATISTIK KEHADIRAN ── */
        table.summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        table.summary-table td {
            width: 20%;
            border: 1px solid #cbd5e1;
            padding: 6px 5px;
            text-align: center;
            background: #ffffff;
        }
        .sum-num {
            font-size: 12.5pt;
            font-weight: bold;
            color: #0f172a;
            line-height: 1.15;
        }
        .sum-lbl {
            font-size: 7pt;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-top: 2px;
        }
        .sum-sub {
            font-size: 6.8pt;
            color: #94a3b8;
            margin-top: 1px;
        }

        /* ── TABEL LOGBOOK HARIAN ── */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: auto;
        }
        table.data-table thead {
            display: table-header-group;
        }
        table.data-table tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }
        table.data-table th {
            background: #0f172a;
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 6.5px 5px;
            border: 1px solid #0f172a;
        }
        table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 5.5px 5px;
            font-size: 8.1pt;
            vertical-align: middle;
        }
        table.data-table td.desc-cell {
            vertical-align: top;
            text-align: left;
            line-height: 1.4;
            color: #1e293b;
        }
        .row-even td {
            background: #f8fafc;
        }
        .month-group-row td {
            background: #eef2ff !important;
            color: #1e1b4b;
            font-size: 7.8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 5px 8px;
            border: 1px solid #c7d2fe;
        }
        .text-center {
            text-align: center;
        }
        .date-main {
            font-weight: bold;
            color: #0f172a;
            font-size: 8.1pt;
        }
        .date-day {
            font-size: 7.1pt;
            color: #64748b;
        }
        .time-range {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 7.6pt;
            color: #1e293b;
            font-weight: bold;
        }
        .time-dur {
            font-size: 6.9pt;
            color: #64748b;
            margin-top: 1px;
        }

        /* ── PILL STATUS ── */
        .pill {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 7pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .badge-hadir {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        .badge-izin {
            background: #fffbeb;
            color: #b45309;
            border: 1px solid #fde68a;
        }
        .badge-sakit {
            background: #fff1f2;
            color: #be123c;
            border: 1px solid #fecdd3;
        }
        .ack-ok {
            display: inline-block;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 6.9pt;
            font-weight: bold;
            background: #f0fdf4;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }
        .ack-wait {
            display: inline-block;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 6.9pt;
            font-weight: bold;
            background: #fefce8;
            color: #a16207;
            border: 1px solid #fef08a;
        }

        /* ── PENGESAHAN & QR VERIFIKASI ── */
        .footer-approval-block {
            page-break-inside: avoid;
            margin-top: 18px;
        }
        .sign-date-line {
            text-align: right;
            font-size: 8.3pt;
            color: #334155;
            margin-bottom: 8px;
            padding-right: 12px;
        }
        table.sign-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.sign-table td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            font-size: 8.2pt;
            padding: 4px 8px;
        }
        .sign-role {
            font-weight: bold;
            color: #1e293b;
        }
        .sign-space {
            height: 48px;
        }
        .sign-name {
            font-weight: bold;
            text-decoration: underline;
            color: #0f172a;
        }
        .sign-sub {
            font-size: 7.4pt;
            color: #475569;
            margin-top: 1px;
        }

        .qr-seal-box {
            margin-top: 14px;
            border: 1px solid #cbd5e1;
            border-left: 3.5px solid #4338ca;
            border-radius: 4px;
            background: #f8fafc;
            padding: 7px 10px;
        }
        table.qr-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.qr-table td {
            vertical-align: middle;
            font-size: 7.5pt;
            color: #475569;
            line-height: 1.4;
        }
        .qr-code-badge {
            font-family: DejaVu Sans Mono, monospace;
            font-weight: bold;
            color: #1e1b4b;
            background: #eef2ff;
            border: 1px solid #c7d2fe;
            padding: 1px 5px;
            border-radius: 3px;
        }
    </style>
</head>
<body>
@php
    $logoDataUri = null;
    $jpgLogoPath = public_path('images/logo_ti_pnl.jpg');
    $svgLogoPath = public_path('images/logo-si-magang.svg');
    if (is_file($jpgLogoPath) && filesize($jpgLogoPath) > 0) {
        $logoDataUri = 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents($jpgLogoPath));
    } elseif (is_file($svgLogoPath) && filesize($svgLogoPath) > 0) {
        $logoDataUri = 'data:image/svg+xml;base64,' . base64_encode((string) file_get_contents($svgLogoPath));
    }

    $totalEntries = $logbooks->count();
    $hadirCount   = $logbooks->where('attendance_status', 'hadir')->count();
    $izinCount    = $logbooks->where('attendance_status', 'izin')->count();
    $sakitCount   = $logbooks->where('attendance_status', 'sakit')->count();
    $ackCount     = $logbooks->where('is_acknowledged', true)->count();
    $hadirPct     = $totalEntries > 0 ? round(($hadirCount / $totalEntries) * 100) : 0;

    $totalMinutes = 0;
    foreach ($logbooks as $entry) {
        if (!empty($entry->time_in) && !empty($entry->time_out)) {
            try {
                $inC  = \Carbon\Carbon::parse($entry->time_in);
                $outC = \Carbon\Carbon::parse($entry->time_out);
                $diff = $inC->diffInMinutes($outC, false);
                if ($diff > 0) {
                    $totalMinutes += $diff;
                }
            } catch (\Throwable $e) {
                // Abaikan format jam tidak standar
            }
        }
    }
    $totalHoursFormatted = floor($totalMinutes / 60) . ' jam';

    $firstDate = $totalEntries > 0 ? \Carbon\Carbon::parse($logbooks->first()->date)->translatedFormat('d M Y') : null;
    $lastDate  = $totalEntries > 0 ? \Carbon\Carbon::parse($logbooks->last()->date)->translatedFormat('d M Y') : null;
    $periodText = !empty($selectedMonthLabel)
        ? $selectedMonthLabel
        : ($firstDate && $lastDate ? "{$firstDate} s.d. {$lastDate}" : 'Belum Ada Rekaman');

    $groupedByMonth = $logbooks->groupBy(fn ($item) => \Carbon\Carbon::parse($item->date)->format('Y-m'));
    $showMonthHeaders = $groupedByMonth->count() > 1;
    $kotaKampus = config('app.kota_kampus', 'Lhokseumawe');
@endphp

    {{-- 1. KOP SURAT RESMI POLITEKNIK NEGERI LHOKSEUMAWE --}}
    <table class="kop-table">
        <tr>
            <td class="kop-logo">
                @if($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="Logo PNL" style="width: 54px; height: 54px; object-fit: contain;">
                @endif
            </td>
            <td class="kop-text">
                <div class="kop-ministry">Kementerian Pendidikan Tinggi, Sains, dan Teknologi</div>
                <div class="kop-campus">{{ config('app.institution_name', 'Politeknik Negeri Lhokseumawe') }}</div>
                <div class="kop-dept">{{ config('app.institution_department', 'Jurusan Teknologi Informasi dan Komputer') }}</div>
                <div class="kop-addr">
                    {{ config('app.institution_address', 'Jl. Banda Aceh - Medan Km. 280, Buketrata, Lhokseumawe') }}
                    @if(config('app.institution_phone')) &bull; Telp. {{ config('app.institution_phone') }} @endif
                    @if(config('app.institution_website')) &bull; {{ config('app.institution_website') }} @endif
                </div>
            </td>
        </tr>
    </table>
    <div class="kop-double-rule"></div>

    {{-- 2. JUDUL DOKUMEN --}}
    <div class="doc-header">
        <div class="doc-badge">Dokumen Resmi Akademik &amp; Industri &bull; SI-MAGANG</div>
        <h1 class="doc-title">Rekapitulasi Jurnal Kegiatan Harian (E-Logbook) Magang</h1>
        <div class="doc-number">
            Nomor: <strong>LOG/{{ now()->format('Ymd') }}/{{ str_pad((string) ($application->id ?? 1), 3, '0', STR_PAD_LEFT) }}</strong>
            &nbsp;&bull;&nbsp; Periode: <strong>{{ $periodText }}</strong>
            &nbsp;&bull;&nbsp; Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB
        </div>
    </div>

    {{-- 3. IDENTITAS MAHASISWA & INSTANSI MITRA --}}
    <div class="meta-box">
        <div class="meta-box-title">Identitas Mahasiswa Pelaksana &amp; Instansi Penempatan</div>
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
                <td class="meta-val" style="font-family: DejaVu Sans Mono, monospace;">{{ $student->nim ?? '-' }}</td>
                <td class="meta-label">Kota / Sistem Kerja</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">
                    {{ $application->company?->city ?? '-' }}
                    @if(!empty($application->company?->work_system))
                        ({{ ucfirst($application->company->work_system) }})
                    @endif
                </td>
            </tr>
            <tr>
                <td class="meta-label">Program Studi</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">
                    {{ $student->prodi ?? 'Teknik Informatika' }}
                    @if(!empty($student->semester)) (Sem. {{ $student->semester }}) @endif
                </td>
                <td class="meta-label">Mentor Industri</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">{{ $application->mentor?->name ?? 'Pembimbing Lapangan Mitra' }}</td>
            </tr>
            <tr>
                <td class="meta-label">Kelompok Magang</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">{{ $application->group?->name ?? 'Individu / Mandiri' }}</td>
                <td class="meta-label">Dosen Pembimbing</td>
                <td class="meta-sep">:</td>
                <td class="meta-val">{{ $application->dpl?->name ?? '-' }}</td>
            </tr>
        </table>
    </div>

    {{-- 4. RINGKASAN STATISTIK KEHADIRAN --}}
    <table class="summary-table">
        <tr>
            <td>
                <div class="sum-num">{{ $totalEntries }}</div>
                <div class="sum-lbl">Total Hari Tercatat</div>
                <div class="sum-sub">{{ $totalHoursFormatted }} kerja efektif</div>
            </td>
            <td style="background: #f0fdf4;">
                <div class="sum-num" style="color: #047857;">{{ $hadirCount }}</div>
                <div class="sum-lbl" style="color: #065f46;">Total Hadir</div>
                <div class="sum-sub" style="color: #047857;">{{ $hadirPct }}% kehadiran</div>
            </td>
            <td style="background: #fffbeb;">
                <div class="sum-num" style="color: #b45309;">{{ $izinCount }}</div>
                <div class="sum-lbl" style="color: #92400e;">Total Izin</div>
                <div class="sum-sub">Izin resmi tercatat</div>
            </td>
            <td style="background: #fff1f2;">
                <div class="sum-num" style="color: #be123c;">{{ $sakitCount }}</div>
                <div class="sum-lbl" style="color: #9f1239;">Total Sakit</div>
                <div class="sum-sub">Keterangan sakit</div>
            </td>
            <td style="background: #eef2ff;">
                <div class="sum-num" style="color: #3730a3;">{{ $ackCount }}/{{ $totalEntries }}</div>
                <div class="sum-lbl" style="color: #312e81;">Disetujui Mentor</div>
                <div class="sum-sub">{{ max(0, $totalEntries - $ackCount) }} menunggu paraf</div>
            </td>
        </tr>
    </table>

    {{-- 5. TABEL RINCIAN KEGIATAN HARIAN --}}
    <table class="data-table">
        <thead>
            <tr>
                <th width="4%" class="text-center">No</th>
                <th width="13%" class="text-center">Hari &amp; Tanggal</th>
                <th width="12%" class="text-center">Jam Kerja</th>
                <th width="9%" class="text-center">Status</th>
                <th width="39%">Uraian Kegiatan &amp; Output Harian</th>
                <th width="12%" class="text-center">Foto Bukti</th>
                <th width="11%" class="text-center">Paraf Mentor</th>
            </tr>
        </thead>
        <tbody>
            @if($logbooks->isEmpty())
                <tr>
                    <td colspan="7" class="text-center" style="padding: 20px; color: #64748b;">
                        Belum ada catatan kegiatan harian (E-Logbook) pada periode ini.
                    </td>
                </tr>
            @else
                @php $globalNo = 0; @endphp
                @foreach($groupedByMonth as $ym => $monthItems)
                    @if($showMonthHeaders)
                        @php
                            $mDate  = \Carbon\Carbon::createFromFormat('Y-m', $ym)->startOfMonth();
                            $mHadir = $monthItems->where('attendance_status', 'hadir')->count();
                            $mIzin  = $monthItems->where('attendance_status', 'izin')->count();
                            $mSakit = $monthItems->where('attendance_status', 'sakit')->count();
                        @endphp
                        <tr class="month-group-row">
                            <td colspan="7">
                                Periode {{ $mDate->translatedFormat('F Y') }}
                                &nbsp;&mdash;&nbsp; {{ $monthItems->count() }} Hari Tercatat
                                (Hadir: {{ $mHadir }}, Izin: {{ $mIzin }}, Sakit: {{ $mSakit }})
                            </td>
                        </tr>
                    @endif

                    @foreach($monthItems as $log)
                        @php
                            $globalNo++;
                            $dtObj = \Carbon\Carbon::parse($log->date);
                            $pillCls = match($log->attendance_status) {
                                'hadir' => 'badge-hadir',
                                'izin'  => 'badge-izin',
                                'sakit' => 'badge-sakit',
                                default => '',
                            };

                            $durLabel = null;
                            if (!empty($log->time_in) && !empty($log->time_out)) {
                                try {
                                    $mins = \Carbon\Carbon::parse($log->time_in)->diffInMinutes(\Carbon\Carbon::parse($log->time_out), false);
                                    if ($mins > 0) {
                                        $h = intdiv($mins, 60);
                                        $m = $mins % 60;
                                        $durLabel = $m > 0 ? "{$h}j {$m}m" : "{$h} jam";
                                    }
                                } catch (\Throwable $e) {
                                    $durLabel = null;
                                }
                            }
                        @endphp
                        <tr class="{{ $globalNo % 2 === 0 ? 'row-even' : '' }}">
                            <td class="text-center" style="font-weight: bold; color: #475569;">{{ $globalNo }}</td>
                            <td class="text-center">
                                <div class="date-main">{{ $dtObj->translatedFormat('d M Y') }}</div>
                                <div class="date-day">{{ $dtObj->translatedFormat('l') }}</div>
                            </td>
                            <td class="text-center">
                                @if($log->time_in)
                                    <div class="time-range">
                                        {{ \Illuminate\Support\Str::substr($log->time_in, 0, 5) }}&ndash;{{ $log->time_out ? \Illuminate\Support\Str::substr($log->time_out, 0, 5) : '...' }}
                                    </div>
                                    @if($durLabel)
                                        <div class="time-dur">({{ $durLabel }})</div>
                                    @endif
                                @else
                                    <span style="color: #94a3b8;">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="pill {{ $pillCls }}">{{ ucfirst($log->attendance_status) }}</span>
                            </td>
                            <td class="desc-cell">{{ $log->activity_description }}</td>
                            <td class="text-center">
                                @if(!empty($log->photo_data_uri))
                                    <img src="{{ $log->photo_data_uri }}" alt="Bukti"
                                         style="width: 60px; height: 38px; border-radius: 3px; border: 1px solid #cbd5e1;">
                                @elseif(!empty($log->photo_proof))
                                    <span style="font-size: 7.2pt; color: #475569;">Terlampir di Web</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-center">
                                @if($log->is_acknowledged)
                                    <span class="ack-ok">Diakui</span>
                                @else
                                    <span class="ack-wait">Menunggu</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            @endif
        </tbody>
    </table>

    {{-- 6. BLOK TANDA TANGAN PENGESAHAN & SEGEL QR VERIFIKASI --}}
    <div class="footer-approval-block">
        <div class="sign-date-line">{{ $kotaKampus }}, {{ now()->translatedFormat('d F Y') }}</div>

        <table class="sign-table">
            <tr>
                <td>
                    <div class="sign-role">Mahasiswa Pelaksana,</div>
                    <div class="sign-space"></div>
                    <div class="sign-name">{{ $student->name ?? '______________________' }}</div>
                    <div class="sign-sub">NIM. {{ $student->nim ?? '-' }}</div>
                </td>
                <td>
                    <div class="sign-role">Pembimbing Lapangan (Mentor),</div>
                    <div class="sign-space"></div>
                    <div class="sign-name">{{ $application->mentor?->name ?? '______________________' }}</div>
                    <div class="sign-sub">{{ $application->mentor?->jabatan ?? ($application->company?->name ?? 'Instansi Mitra') }}</div>
                </td>
                <td>
                    <div class="sign-role">Dosen Pembimbing Lapangan,</div>
                    <div class="sign-space"></div>
                    <div class="sign-name">{{ $application->dpl?->name ?? '______________________' }}</div>
                    <div class="sign-sub">NIP. {{ $application->dpl?->nip ?? '-' }}</div>
                </td>
            </tr>
        </table>

        <div class="qr-seal-box">
            <table class="qr-table">
                <tr>
                    @if(!empty($qrCode))
                        <td width="66" style="padding-right: 8px;">
                            <img src="{{ $qrCode }}" width="58" height="58" alt="QR Verifikasi">
                        </td>
                    @endif
                    <td>
                        <strong style="color: #0f172a; font-size: 8pt;">Segel Verifikasi Elektronik Resmi — SI-MAGANG</strong><br>
                        Dokumen rekapitulasi E-Logbook ini diterbitkan secara otomatis dari basis data kehadiran terverifikasi.<br>
                        Kode Verifikasi: <span class="qr-code-badge">{{ $verifyCode ?? '-' }}</span>
                        &nbsp;&bull;&nbsp; Cek keaslian: <span style="font-family: DejaVu Sans Mono, monospace; color: #312e81;">{{ url('/verify-letter/' . ($verifyCode ?? '')) }}</span>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
