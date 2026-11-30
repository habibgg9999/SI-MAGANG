@extends('layouts.app')
@section('title', 'Laporan Akhir & Sidang Magang')

@section('content')
<div style="background:#F8FAF6; min-height:100vh;" class="px-4 py-8">
<div class="max-w-5xl mx-auto space-y-7">

    {{-- Breadcrumb & Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('dashboard') }}" class="hover:underline" style="color:#0E3D32;">Dashboard</a>
                <span>›</span>
                <span class="font-bold text-slate-700">Laporan Akhir & Sidang</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight" style="color:#0E3D32;">Laporan Akhir & Pendaftaran Sidang</h1>
            <p class="text-sm text-slate-500 mt-0.5">Unggah naskah laporan, pantau persetujuan pembimbing, dan ajukan jadwal ujian sidang magang</p>
        </div>
        <div>
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold text-emerald-900 bg-emerald-100/80">
                Instansi: {{ $application->company?->name ?? 'Mitra Magang' }}
            </span>
        </div>
    </div>

    {{-- Alert Messages --}}
    @if(session('success'))
        <div class="rounded-3xl px-5 py-3 text-sm font-semibold text-emerald-800 bg-emerald-100 border border-emerald-300">
            ✓ {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-3xl px-5 py-3 text-sm font-semibold text-rose-800 bg-rose-100 border border-rose-300">
            ⚠️ {{ session('error') }}
        </div>
    @endif

    {{-- Status Timeline Bento Grid (3 Cards) --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

        {{-- Card 1: Mentor Approval --}}
        <div class="bg-white rounded-3xl p-5 border shadow-sm space-y-3" style="border-color:#EAF2EC;">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Persetujuan Mentor Industri</span>
                @php
                    $mStatus = $report?->mentor_approval_status ?? 'pending';
                    $mBadge = match($mStatus) {
                        'approved' => ['bg' => 'bg-emerald-100', 'text' => 'text-emerald-800', 'label' => 'Disetujui ✓'],
                        'revision' => ['bg' => 'bg-rose-100', 'text' => 'text-rose-800', 'label' => 'Perlu Revisi ⚠️'],
                        default => ['bg' => 'bg-amber-100', 'text' => 'text-amber-800', 'label' => 'Menunggu Review'],
                    };
                @endphp
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $mBadge['bg'] }} {{ $mBadge['text'] }}">
                    {{ $mBadge['label'] }}
                </span>
            </div>
            <div>
                <p class="font-black text-sm text-slate-900">{{ $application->mentor?->name ?? 'Belum Ditugaskan' }}</p>
                <p class="text-xs text-slate-500">{{ $application->mentor?->jabatan ?? 'Mentor Perusahaan' }}</p>
            </div>
            @if($report?->mentor_feedback)
                <div class="p-3 rounded-2xl text-xs bg-slate-50 text-slate-700 border border-slate-100">
                    <strong class="block text-[10px] uppercase text-slate-400 mb-0.5">Catatan Mentor:</strong>
                    {{ $report->mentor_feedback }}
                </div>
            @endif
        </div>

        {{-- Card 2: DPL Approval --}}
        <div class="bg-white rounded-3xl p-5 border shadow-sm space-y-3" style="border-color:#EAF2EC;">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Persetujuan DPL Kampus</span>
                @php
                    $dStatus = $report?->dpl_approval_status ?? 'pending';
                    $dBadge = match($dStatus) {
                        'approved' => ['bg' => 'bg-emerald-100', 'text' => 'text-emerald-800', 'label' => 'Disetujui ✓'],
                        'revision' => ['bg' => 'bg-rose-100', 'text' => 'text-rose-800', 'label' => 'Perlu Revisi ⚠️'],
                        default => ['bg' => 'bg-amber-100', 'text' => 'text-amber-800', 'label' => 'Menunggu Review'],
                    };
                @endphp
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $dBadge['bg'] }} {{ $dBadge['text'] }}">
                    {{ $dBadge['label'] }}
                </span>
            </div>
            <div>
                <p class="font-black text-sm text-slate-900">{{ $application->dpl?->name ?? 'Menunggu Plotting' }}</p>
                <p class="text-xs text-slate-500">Dosen Pembimbing Lapangan</p>
            </div>
            @if($report?->dpl_feedback)
                <div class="p-3 rounded-2xl text-xs bg-slate-50 text-slate-700 border border-slate-100">
                    <strong class="block text-[10px] uppercase text-slate-400 mb-0.5">Catatan DPL:</strong>
                    {{ $report->dpl_feedback }}
                </div>
            @endif
        </div>

        {{-- Card 3: Defense Status --}}
        <div class="bg-white rounded-3xl p-5 border shadow-sm space-y-3" style="border-color:#EAF2EC;">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Status Sidang Magang</span>
                @php
                    $defStatus = $report?->defense_status ?? 'belum_daftar';
                    $defBadge = match($defStatus) {
                        'terjadwal' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'label' => 'Terjadwal 📅'],
                        'terdaftar' => ['bg' => 'bg-amber-100', 'text' => 'text-amber-800', 'label' => 'Menunggu Jadwal'],
                        'selesai'   => ['bg' => 'bg-emerald-100', 'text' => 'text-emerald-800', 'label' => 'Selesai ✓'],
                        default     => ['bg' => 'bg-slate-100', 'text' => 'text-slate-600', 'label' => 'Belum Mendaftar'],
                    };
                @endphp
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $defBadge['bg'] }} {{ $defBadge['text'] }}">
                    {{ $defBadge['label'] }}
                </span>
            </div>
            @if($report?->defense_date)
                <div>
                    <p class="font-black text-sm text-slate-900">{{ $report->defense_date->translatedFormat('d F Y, H:i') }} WIB</p>
                    <p class="text-xs text-slate-500">Ruangan/Link: <strong>{{ $report->defense_room ?? 'TBA' }}</strong></p>
                </div>
            @else
                <p class="text-xs text-slate-500 leading-relaxed">
                    Sidang dapat didaftarkan setelah naskah laporan akhir disetujui DPL.
                </p>
            @endif

            @if($report && $report->isApprovedByDpl() && $report->defense_status === 'belum_daftar')
                <form action="{{ route('reports.register-defense', $report) }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="w-full mt-2 py-2 px-4 rounded-full text-xs font-bold text-white transition hover:opacity-90"
                            style="background:#0E3D32;">
                        Daftar Sidang Sekarang →
                    </button>
                </form>
            @endif
        </div>

    </div>

    {{-- Form Unggah Laporan Akhir --}}
    <div class="bg-white rounded-3xl p-7 border shadow-sm space-y-6" style="border-color:#EAF2EC;">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl flex items-center justify-center text-white" style="background:#0E3D32;">
                📄
            </div>
            <div>
                <h3 class="font-extrabold text-base text-slate-900">Formulir Laporan Akhir Magang</h3>
                <p class="text-xs text-slate-500">Pastikan naskah laporan sudah sesuai format baku template program studi</p>
            </div>
        </div>

        <form action="{{ route('reports.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf

            {{-- Judul Laporan --}}
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                    Judul Laporan Akhir Magang <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="title" value="{{ old('title', $report?->title) }}" required
                       placeholder="Contoh: Rancang Bangun Sistem Monitoring Logistik Berbasis Microservices di PT Telkom"
                       class="w-full text-sm rounded-2xl px-4 py-3 border border-slate-200 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                @error('title')
                    <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            {{-- File PDF Laporan --}}
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                    Naskah Laporan Lengkap (PDF, Maks 20 MB) <span class="text-rose-500">*</span>
                </label>
                <input type="file" name="report_file" accept=".pdf" {{ $report ? '' : 'required' }}
                       class="w-full text-sm text-slate-600 file:mr-4 file:py-2.5 file:px-5 file:rounded-full file:border-0 file:text-xs file:font-bold file:text-white file:bg-[#0E3D32] hover:file:opacity-90 cursor-pointer">
                @if($report?->report_file)
                    <p class="text-xs text-emerald-700 mt-1">
                        File saat ini: <a href="{{ asset('storage/' . $report->report_file) }}" target="_blank" class="font-bold underline">Lihat Laporan Tersimpan (PDF)</a>
                    </p>
                @endif
                @error('report_file')
                    <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {{-- Link Repository --}}
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Tautan Repository Kode (Opsional)
                    </label>
                    <input type="url" name="repo_url" value="{{ old('repo_url', $report?->repo_url) }}"
                           placeholder="https://github.com/username/project"
                           class="w-full text-sm rounded-2xl px-4 py-2.5 border border-slate-200 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>

                {{-- Link Demo --}}
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Tautan Demo / Video Presentasi (Opsional)
                    </label>
                    <input type="url" name="demo_url" value="{{ old('demo_url', $report?->demo_url) }}"
                           placeholder="https://youtube.com/watch?v=... atau https://demo-app.com"
                           class="w-full text-sm rounded-2xl px-4 py-2.5 border border-slate-200 focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="submit"
                        class="px-6 py-3 rounded-full text-xs font-bold text-white transition hover:opacity-90 shadow-md"
                        style="background:#0E3D32;">
                    {{ $report ? 'Perbarui Naskah Laporan' : 'Kirim Laporan Akhir' }}
                </button>
            </div>
        </form>
    </div>

</div>
</div>
@endsection
