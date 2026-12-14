<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>{{ $title }}</title>
<style>
  @page {
    margin: 20mm 20mm 20mm 25mm;
  }
  @page :first {
    margin: 18mm 22mm 18mm 22mm;
  }
  body {
    font-family: "Times New Roman", DejaVu Serif, Georgia, serif;
    font-size: 10.5pt;
    color: #0f172a;
    line-height: 1.45;
    margin: 0;
    padding: 0;
  }
  .page-break {
    page-break-after: always;
  }

  /* ── PAGE 1: COVER RESMI (MENGIKUTI COVER LAPORAN PRAKTIKUM TI PNL) ── */
  .cover-wrap {
    text-align: center;
    padding-top: 3mm;
  }
  .cover-top-title {
    font-size: 13.5pt;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    line-height: 1.4;
    color: #000000;
    margin: 0;
  }
  .cover-subtitle {
    font-size: 11.8pt;
    font-weight: bold;
    text-transform: uppercase;
    line-height: 1.4;
    color: #111827;
    margin: 5pt auto 0 auto;
    max-width: 94%;
  }
  .cover-logo-box {
    margin: 15mm auto 14mm auto;
    text-align: center;
  }
  .cover-logo-box img {
    width: 48mm;
    height: 48mm;
    object-fit: contain;
  }
  .cover-oleh {
    font-size: 11pt;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    margin: 0 0 7pt 0;
    color: #000000;
  }
  table.cover-meta {
    margin: 0 auto;
    border-collapse: collapse;
    text-align: left;
    font-size: 10.2pt;
    width: 88%;
  }
  table.cover-meta td {
    padding: 2.2pt 4pt;
    vertical-align: top;
    color: #000000;
    line-height: 1.38;
  }
  table.cover-meta td.lbl {
    width: 34%;
    font-weight: bold;
    text-transform: uppercase;
    white-space: nowrap;
  }
  table.cover-meta td.sep {
    width: 4%;
    text-align: center;
    font-weight: bold;
  }
  table.cover-meta td.val {
    width: 62%;
  }
  .cover-footer {
    margin-top: 18mm;
    font-size: 11.5pt;
    font-weight: bold;
    text-transform: uppercase;
    line-height: 1.5;
    letter-spacing: 0.3px;
    color: #000000;
  }

  /* ── PAGE 2: LEMBARAN PENGESAHAN ── */
  .section-center-title {
    text-align: center;
    font-size: 12.5pt;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin: 0 0 10pt 0;
    padding-bottom: 5pt;
    border-bottom: 2px solid #0f172a;
    color: #000000;
  }
  table.info-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 6pt;
    margin-bottom: 12pt;
    font-size: 9.5pt;
  }
  table.info-table td {
    padding: 3.5pt 5pt;
    border-bottom: 1px solid #e2e8f0;
    vertical-align: top;
    line-height: 1.35;
  }
  table.info-table td.lbl {
    width: 30%;
    font-weight: bold;
    color: #1e293b;
  }
  table.info-table td.sep {
    width: 3%;
    text-align: center;
  }
  table.sig-grid {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10pt;
    font-size: 9.5pt;
  }
  table.sig-grid td {
    width: 50%;
    vertical-align: top;
    text-align: center;
    padding: 4pt 8pt;
  }
  .sig-space {
    height: 16mm;
  }
  .sig-name {
    font-weight: bold;
    text-decoration: underline;
  }
  .sig-center-block {
    margin-top: 10pt;
    text-align: center;
    font-size: 9.5pt;
  }

  /* ── BAB & KONTEN AKADEMIK ── */
  .bab-header {
    text-align: center;
    font-size: 11.8pt;
    font-weight: bold;
    text-transform: uppercase;
    margin: 0 0 10pt 0;
    color: #000000;
  }
  h2.sub-bab {
    font-size: 10.5pt;
    font-weight: bold;
    margin: 10pt 0 4pt 0;
    color: #0f172a;
  }
  p.body-p {
    text-align: justify;
    margin: 0 0 6pt 0;
    text-indent: 9mm;
  }
  p.body-plain {
    text-align: justify;
    margin: 0 0 6pt 0;
    font-size: 9.8pt;
  }
  table.toc-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 9.5pt;
    margin-bottom: 14pt;
  }
  table.toc-table td {
    padding: 3pt 2pt;
    border-bottom: 1px dotted #94a3b8;
  }
  table.toc-table td.pg {
    width: 10%;
    text-align: right;
    font-weight: bold;
  }
  table.data-table {
    width: 100%;
    border-collapse: collapse;
    margin: 8pt 0 10pt 0;
    font-size: 9pt;
  }
  table.data-table th {
    background: #1e293b;
    color: #ffffff;
    text-align: left;
    padding: 5pt 6pt;
    border: 1px solid #1e293b;
  }
  table.data-table td {
    padding: 4.5pt 6pt;
    border: 1px solid #cbd5e1;
    vertical-align: top;
    line-height: 1.35;
  }
  table.data-table tr:nth-child(even) td {
    background: #f8fafc;
  }
  .callout-box {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-left: 4px solid #4338ca;
    padding: 8pt 10pt;
    margin: 8pt 0 10pt 0;
    font-size: 9.2pt;
    line-height: 1.4;
  }
  .fig-box {
    text-align: center;
    margin: 7pt 0 10pt 0;
    page-break-inside: avoid;
  }
  .fig-box img {
    width: 58%;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
  }
  .fig-caption {
    font-size: 8.8pt;
    font-style: italic;
    color: #334155;
    margin-top: 3pt;
  }
  .link-mono {
    font-family: DejaVu Sans Mono, Courier New, monospace;
    font-size: 8.6pt;
    color: #312e81;
    word-break: break-all;
  }
  .doc-footer-note {
    margin-top: 12pt;
    padding-top: 6pt;
    border-top: 1px solid #cbd5e1;
    font-size: 8pt;
    color: #64748b;
    text-align: center;
  }
</style>
</head>
<body>

{{-- ═══════════════════════════════════════════════════════════════════════ --}}
{{-- HALAMAN 1: COVER RESMI (SESUAI COVER LAPORAN PRAKTIKUM TI PNL)          --}}
{{-- ═══════════════════════════════════════════════════════════════════════ --}}
<div class="cover-wrap page-break">
  <p class="cover-top-title">LAPORAN AKHIR MAGANG INDUSTRI</p>
  <p class="cover-subtitle">{{ \Illuminate\Support\Str::upper($title) }}</p>

  <div class="cover-logo-box">
    @if(!empty($logoDataUri))
      <img src="{{ $logoDataUri }}" alt="Logo Teknik Informatika PNL">
    @endif
  </div>

  <p class="cover-oleh">OLEH :</p>

  <table class="cover-meta">
    <tr>
      <td class="lbl">Nama</td>
      <td class="sep">:</td>
      <td class="val"><strong>{{ $authorName ?? ($members[0]['name'] ?? 'Mahasiswa Magang') }}</strong></td>
    </tr>
    <tr>
      <td class="lbl">NIM</td>
      <td class="sep">:</td>
      <td class="val">{{ $authorNim ?? ($members[0]['nim'] ?? '-') }}</td>
    </tr>
    <tr>
      <td class="lbl">Kelompok</td>
      <td class="sep">:</td>
      <td class="val">{{ $groupName }}</td>
    </tr>
    <tr>
      <td class="lbl">Instansi Mitra</td>
      <td class="sep">:</td>
      <td class="val">{{ $companyName }}</td>
    </tr>
    <tr>
      <td class="lbl">Dosen Pembimbing</td>
      <td class="sep">:</td>
      <td class="val">{{ $dplName }}</td>
    </tr>
  </table>

  <div class="cover-footer">
    PROGRAM STUDI TEKNIK INFORMATIKA<br>
    JURUSAN TEKNOLOGI INFORMASI DAN KOMPUTER<br>
    POLITEKNIK NEGERI LHOKSEUMAWE<br>
    TAHUN {{ $year }}
  </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════════════ --}}
{{-- HALAMAN 2: LEMBARAN PENGESAHAN                                          --}}
{{-- ═══════════════════════════════════════════════════════════════════════ --}}
<div class="page-break">
  <h1 class="section-center-title">LEMBARAN PENGESAHAN</h1>

  <p class="body-plain">
    Laporan Akhir Program Magang Industri berikut ini telah diperiksa, direview, dan disetujui sebagai salah satu syarat penyelesaian kegiatan Praktik Kerja Lapangan / Magang Industri pada Program Studi Teknik Informatika, Jurusan Teknologi Informasi dan Komputer, Politeknik Negeri Lhokseumawe.
  </p>

  <table class="info-table">
    <tr>
      <td class="lbl">Judul Laporan Akhir</td>
      <td class="sep">:</td>
      <td><strong>{{ $title }}</strong></td>
    </tr>
    <tr>
      <td class="lbl">Nama Mahasiswa</td>
      <td class="sep">:</td>
      <td><strong>{{ $authorName ?? ($members[0]['name'] ?? 'Mahasiswa Magang') }}</strong></td>
    </tr>
    <tr>
      <td class="lbl">NIM / Program Studi</td>
      <td class="sep">:</td>
      <td>{{ $authorNim ?? ($members[0]['nim'] ?? '-') }} / {{ $authorProdi ?? ($members[0]['prodi'] ?? 'Teknik Informatika') }}</td>
    </tr>
    <tr>
      <td class="lbl">Kelompok Magang</td>
      <td class="sep">:</td>
      <td>{{ $groupName }}</td>
    </tr>
    <tr>
      <td class="lbl">Instansi Mitra</td>
      <td class="sep">:</td>
      <td>{{ $companyName }} ({{ $companyCity }})</td>
    </tr>
    <tr>
      <td class="lbl">Jurusan / Program Studi</td>
      <td class="sep">:</td>
      <td>Teknologi Informasi dan Komputer / Teknik Informatika</td>
    </tr>
    <tr>
      <td class="lbl">Tanggal Penyerahan</td>
      <td class="sep">:</td>
      <td>{{ $submittedDate }}</td>
    </tr>
    <tr>
      <td class="lbl">Tautan Repositori Kode</td>
      <td class="sep">:</td>
      <td><span class="link-mono">{{ $repoUrl }}</span></td>
    </tr>
  </table>

  <table class="sig-grid">
    <tr>
      <td>
        <div>Menyetujui,</div>
        <div><strong>Pembimbing Lapangan (Mentor Industri)</strong></div>
        <div class="sig-space"></div>
        <div class="sig-name">{{ $mentorName }}</div>
        <div>{{ $companyName }}</div>
      </td>
      <td>
        <div>Lhokseumawe, {{ $submittedDate }}</div>
        <div><strong>Dosen Pembimbing Lapangan (DPL)</strong></div>
        <div class="sig-space"></div>
        <div class="sig-name">{{ $dplName }}</div>
        <div>NIP. {{ $dplNip }}</div>
      </td>
    </tr>
  </table>

  <div class="sig-center-block">
    <div>Mengetahui,</div>
    <div><strong>Koordinator Program Magang — Jurusan TIK</strong></div>
    <div class="sig-space"></div>
    <div class="sig-name">{{ $coordinatorName }}</div>
    <div>Politeknik Negeri Lhokseumawe</div>
  </div>
</div>

{{-- ═══════════════════════════════════════════════════════════════════════ --}}
{{-- HALAMAN 3: DAFTAR ISI & BAB I PENDAHULUAN                             --}}
{{-- ═══════════════════════════════════════════════════════════════════════ --}}
<div class="page-break">
  <h1 class="section-center-title">DAFTAR ISI</h1>

  <table class="toc-table">
    <tr><td>HALAMAN JUDUL (COVER RESMI)</td><td class="pg">i</td></tr>
    <tr><td>LEMBARAN PENGESAHAN</td><td class="pg">ii</td></tr>
    <tr><td>DAFTAR ISI</td><td class="pg">iii</td></tr>
    <tr><td><strong>BAB I PENDAHULUAN</strong> (Latar Belakang, Tujuan, Profil Mitra, Ruang Lingkup)</td><td class="pg">1</td></tr>
    <tr><td><strong>BAB II PELAKSANAAN MAGANG &amp; ARSITEKTUR SISTEM</strong> (Teknologi, Modul, Repositori)</td><td class="pg">2</td></tr>
    <tr><td><strong>BAB III HASIL IMPLEMENTASI, PENGUJIAN &amp; PENUTUP</strong> (Dokumentasi, QA, Kesimpulan)</td><td class="pg">3</td></tr>
  </table>

  <div class="bab-header">BAB I<br>PENDAHULUAN</div>

  <h2 class="sub-bab">1.1 Latar Belakang</h2>
  <p class="body-p">
    Program Magang Industri pada Program Studi Teknik Informatika Politeknik Negeri Lhokseumawe dirancang untuk menjembatani teori perkuliahan dengan praktik rekayasa perangkat lunak di dunia industri. Selama periode magang bersama <strong>{{ $companyName }}</strong>, tim <strong>{{ $groupName }}</strong> terlibat langsung dalam analisis kebutuhan, perancangan antarmuka, implementasi modul aplikasi web/mobile, serta pengujian kualitas sistem secara menyeluruh.
  </p>

  <h2 class="sub-bab">1.2 Tujuan Pelaksanaan Magang</h2>
  <p class="body-p">
    Pelaksanaan magang bertujuan menghasilkan solusi digital operasional yang terstruktur, terdokumentasi dengan baik pada repositori versi kontrol, dan dapat didemonstrasikan secara langsung kepada Pembimbing Lapangan (Mentor Industri) serta Dosen Pembimbing Lapangan (DPL) pada ujian sidang akhir.
  </p>

  <h2 class="sub-bab">1.3 Profil Instansi Mitra</h2>
  <div class="callout-box">
    <strong>Instansi Mitra:</strong> {{ $companyName }}<br>
    <strong>Bidang Industri:</strong> {{ $companyField }}<br>
    <strong>Lokasi / Sistem Kerja:</strong> {{ $companyCity }} ({{ ucfirst($companyWorkSystem) }})<br>
    <strong>Tim Pelaksana:</strong> {{ $groupName }} ({{ count($members) }} Mahasiswa Aktif)
  </div>

  <h2 class="sub-bab">1.4 Ruang Lingkup Pekerjaan</h2>
  <p class="body-p">
    Lingkup pengembangan mencakup perancangan basis data relasional, pengembangan endpoint REST API dan antarmuka responsif, mekanisme otorisasi multi-peran, pencatatan logbook kegiatan harian terverifikasi, serta pengujian otomatis untuk memastikan reliabilitas sistem sebelum rilis produksi.
  </p>
</div>

{{-- ═══════════════════════════════════════════════════════════════════════ --}}
{{-- HALAMAN 4: BAB II PELAKSANAAN MAGANG & ARSITEKTUR SISTEM                --}}
{{-- ═══════════════════════════════════════════════════════════════════════ --}}
<div class="page-break">
  <div class="bab-header">BAB II<br>PELAKSANAAN MAGANG &amp; ARSITEKTUR SISTEM</div>

  <h2 class="sub-bab">2.1 Arsitektur &amp; Tumpukan Teknologi</h2>
  <p class="body-p">
    Sistem dikembangkan mengikuti arsitektur MVC modular dengan pemisahan tegas antara lapisan presentasi (Blade &amp; Tailwind CSS), lapisan layanan bisnis (Service Layer &amp; Form Request Validation), serta lapisan persistensi data relasional yang dilengkapi proteksi privasi berkas dan verifikasi dokumen berbasis QR Code.
  </p>

  <h2 class="sub-bab">2.2 Realisasi Modul &amp; Deliverables Proyek</h2>
  <table class="data-table">
    <thead>
      <tr>
        <th style="width: 7%;">No</th>
        <th style="width: 28%;">Modul / Fitur</th>
        <th style="width: 47%;">Ringkasan Implementasi Teknis</th>
        <th style="width: 18%;">Status</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>1</td>
        <td><strong>Autentikasi &amp; RBAC</strong></td>
        <td>Kontrol akses 7 peran (Mahasiswa, Koordinator, TU, CDC, DPL, Mentor, Kaprodi) beserta middleware isolasi sesi.</td>
        <td>Selesai (100%)</td>
      </tr>
      <tr>
        <td>2</td>
        <td><strong>Alur Pengajuan &amp; Surat</strong></td>
        <td>Verifikasi berkas berjenjang (KRS, CV, UKT, Proposal), penerbitan Surat Pengantar TU &amp; Surat Permohonan CDC ber-QR.</td>
        <td>Selesai (100%)</td>
      </tr>
      <tr>
        <td>3</td>
        <td><strong>E-Logbook &amp; Pratinjau Media</strong></td>
        <td>Pencatatan kehadiran harian dengan foto bukti dokumentasi, validasi mentor, lightbox interaktif, dan ekspor PDF.</td>
        <td>Selesai (100%)</td>
      </tr>
      <tr>
        <td>4</td>
        <td><strong>Evaluasi, Sidang &amp; Transkrip</strong></td>
        <td>Penilaian independen 50% Mentor + 50% DPL, konversi 20 SKS MBKM, penjadwalan sidang, serta transkrip PDF terverifikasi.</td>
        <td>Selesai (100%)</td>
      </tr>
    </tbody>
  </table>

  <h2 class="sub-bab">2.3 Repositori Kode Sumber</h2>
  <div class="callout-box">
    <strong>Repositori Kode Sumber:</strong><br>
    <span class="link-mono">{{ $repoUrl }}</span><br><br>
    <strong>Repositori Referensi GitHub Publik:</strong><br>
    <span class="link-mono">https://github.com/habibgg9999/SI-MAGANG</span>
  </div>

  <p class="body-p">
    Seluruh kode sumber dikelola menggunakan alur kerja Git dengan histori commit terstruktur serta dilengkapi rangkaian pengujian fitur otomatis (PHPUnit Feature Tests) guna menjaga stabilitas setiap fitur yang dibangun selama masa magang.
  </p>
</div>

{{-- ═══════════════════════════════════════════════════════════════════════ --}}
{{-- HALAMAN 5: BAB III HASIL PENGUJIAN, DOKUMENTASI & PENUTUP               --}}
{{-- ═══════════════════════════════════════════════════════════════════════ --}}
<div>
  <div class="bab-header">BAB III<br>HASIL PENGUJIAN, DOKUMENTASI &amp; PENUTUP</div>

  <h2 class="sub-bab">3.1 Dokumentasi Kegiatan &amp; Verifikasi Sistem</h2>
  <p class="body-p">
    Berikut merupakan bukti dokumentasi pelaksanaan pengembangan modul backend, koordinasi sprint harian bersama pembimbing lapangan, serta hasil pengujian antarmuka pengguna (UI/UX QA) yang telah divalidasi melalui E-Logbook SI-MAGANG.
  </p>

  @if(!empty($screenshots))
    @foreach($screenshots as $sIdx => $shot)
      <div class="fig-box">
        <img src="{{ $shot['data_uri'] }}" alt="{{ $shot['caption'] }}">
        <div class="fig-caption">Gambar 3.{{ $sIdx + 1 }} &mdash; {{ $shot['caption'] }}</div>
      </div>
    @endforeach
  @endif

  <h2 class="sub-bab">3.2 Kesimpulan &amp; Saran</h2>
  <p class="body-p">
    Kegiatan magang industri bersama <strong>{{ $companyName }}</strong> telah diselesaikan sesuai target waktu dan standar kualitas yang ditetapkan. Aplikasi yang dikembangkan berhasil melewati seluruh skenario uji fungsional, keamanan privasi dokumen, dan verifikasi lintas perangkat tanpa ditemukan galat kritikal.
  </p>
  <p class="body-p">
    Untuk pengembangan tahap selanjutnya, disarankan integrasi notifikasi otomatis berbasis webhook/WhatsApp resmi instansi serta sinkronisasi langsung nilai akhir MBKM ke sistem akademik kampus (SIAKAD) guna mempercepat pelaporan administratif.
  </p>

  <div class="doc-footer-note">
    Dokumen Laporan Akhir Magang &bull; {{ $groupName }} &bull; Program Studi Teknik Informatika &mdash; Politeknik Negeri Lhokseumawe ({{ $year }})
  </div>
</div>

</body>
</html>
