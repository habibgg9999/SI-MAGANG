<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Akun Akses Portal Mentor Industri — SIMAGANG</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #F8FAF6;
            color: #1e293b;
            margin: 0;
            padding: 24px;
        }
        .container {
            max-width: 580px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 20px;
            overflow: hidden;
            border: 1px solid #EAF2EC;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.04);
        }
        .header {
            background-color: #0E3D32;
            color: #ffffff;
            padding: 28px 32px;
            text-align: left;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .header p {
            margin: 4px 0 0 0;
            font-size: 11px;
            color: #D0E0D4;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .content {
            padding: 32px;
            font-size: 14px;
            line-height: 1.6;
        }
        .credential-box {
            background-color: #F8FAF6;
            border: 1px dashed #D0E0D4;
            border-radius: 14px;
            padding: 20px;
            margin: 24px 0;
        }
        .credential-row {
            margin-bottom: 8px;
            font-size: 13px;
        }
        .credential-row strong {
            display: inline-block;
            width: 130px;
            color: #475569;
        }
        .credential-row code {
            font-family: monospace;
            background-color: #EAF2EC;
            color: #0E3D32;
            padding: 3px 8px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 14px;
        }
        .button {
            display: inline-block;
            background-color: #0E3D32;
            color: #ffffff !important;
            text-decoration: none;
            padding: 12px 28px;
            border-radius: 9999px;
            font-weight: bold;
            font-size: 13px;
            margin: 16px 0;
        }
        .student-list {
            margin: 16px 0;
            padding-left: 20px;
        }
        .student-list li {
            margin-bottom: 4px;
        }
        .footer {
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 20px 32px;
            font-size: 11px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="header">
            <p>SIMAGANG — Program Studi Teknik Informatika</p>
            <h1>Penetapan Mentor Industri Magang</h1>
        </div>

        <div class="content">
            <p>Yth. Bapak/Ibu <strong>{{ $mentor->name }}</strong>,</p>

            <p>
                Terima kasih atas kesediaan Anda mendampingi mahasiswa kami dalam program magang industri di <strong>{{ $company?->name ?? 'Instansi Mitra' }}</strong>.
                Berdasarkan Surat Penerimaan (<em>Letter of Acceptance</em> / LoA) yang telah diverifikasi, Anda telah resmi ditetapkan sebagai <strong>Mentor Industri / Pembimbing Lapangan</strong>.
            </p>

            <p><strong>Mahasiswa / Kelompok Bimbingan Anda:</strong></p>
            <ul class="student-list">
                @if($group)
                    <li><strong>{{ $group->leader?->name }}</strong> (NIM: {{ $group->leader?->nim ?? '-' }}) — <em>Ketua Kelompok</em></li>
                    @foreach($group->activeMembers as $member)
                        @if($member->user_id !== $group->leader_id)
                            <li><strong>{{ $member->user?->name }}</strong> (NIM: {{ $member->user?->nim ?? '-' }})</li>
                        @endif
                    @endforeach
                @else
                    <li>Mahasiswa Magang Terkait</li>
                @endif
            </ul>

            <p>
                Berikut adalah kredensial akses Anda untuk masuk ke <strong>Portal Mentor SIMAGANG</strong> guna memantau <em>E-Logbook</em> harian dan mengisi evaluasi penilaian magang (bobot 50%):
            </p>

            <div class="credential-box">
                <div class="credential-row">
                    <strong>URL Login:</strong> <a href="{{ $loginUrl }}" style="color:#0E3D32; font-weight:bold;">{{ $loginUrl }}</a>
                </div>
                <div class="credential-row">
                    <strong>Username / Email:</strong> <code>{{ $mentor->email }}</code>
                </div>
                <div class="credential-row">
                    <strong>Kata Sandi Sementara:</strong> <code>{{ $rawPassword }}</code>
                </div>
            </div>

            <div style="text-align: center;">
                <a href="{{ $loginUrl }}" class="button">Masuk ke Portal Mentor →</a>
            </div>

            <p style="font-size: 12px; color: #64748b; margin-top: 24px;">
                <em>*Demi keamanan data, kami sarankan Anda segera mengubah kata sandi setelah berhasil login pertama kali melalui menu Profil Pengguna.</em>
            </p>
        </div>

        <div class="footer">
            <p>&copy; {{ date('Y') }} Tim Pengelola Magang Program Studi Teknik Informatika.</p>
            <p>Email ini dikirim otomatis oleh sistem SIMAGANG. Jangan membalas email ini.</p>
        </div>
    </div>

</body>
</html>
