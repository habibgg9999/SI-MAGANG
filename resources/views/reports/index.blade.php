@extends('layouts.app')

@section('title', 'Laporan Akhir & Sidang Magang')

@section('content')
<div class="px-6 sm:px-8 pt-6 pb-12 space-y-6 max-w-7xl">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600">
                Tahap Akhir Magang
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">
                Laporan Akhir & Pendaftaran Sidang
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 font-medium mt-1">
                Unggah naskah laporan, pantau persetujuan pembimbing, dan ajukan jadwal ujian sidang magang.
            </p>
        </div>

        @if($application)
            <div class="shrink-0">
                <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                    Instansi: {{ $application->company?->name ?? 'Mitra Magang' }}
                </span>
            </div>
        @endif
    </div>

    @if(!$application)
        <div class="bg-white rounded-2xl border border-amber-200 p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                    Menunggu Penempatan Aktif
                </span>
                <h2 class="font-bold text-sm text-slate-900 pt-1">Belum Ada Pengajuan Magang Aktif</h2>
                <p class="text-xs text-slate-500">Unggah Laporan Akhir dan Pendaftaran Sidang baru dapat diakses setelah pengajuan magang kelompok Anda berstatus <strong>Diterima</strong> oleh instansi mitra.</p>
            </div>
            <a href="{{ route('companies.index') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-white text-xs font-bold shrink-0 transition-all">
                Jelajahi Tempat Magang
            </a>
        </div>
    @else
        {{-- Status Timeline Bento Grid (3 Cards) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

            {{-- Card 1: Mentor Approval --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Persetujuan Mentor Industri</span>
                    @php
                        $mStatus = $report?->mentor_approval_status ?? 'pending';
                        $mBadge = match($mStatus) {
                            'approved' => ['bg' => 'bg-emerald-50 border-emerald-200', 'text' => 'text-emerald-700', 'label' => 'Disetujui'],
                            'revision' => ['bg' => 'bg-rose-50 border-rose-200', 'text' => 'text-rose-700', 'label' => 'Perlu Revisi'],
                            default    => ['bg' => 'bg-amber-50 border-amber-200', 'text' => 'text-amber-700', 'label' => 'Menunggu Review'],
                        };
                    @endphp
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $mBadge['bg'] }} {{ $mBadge['text'] }}">
                        {{ $mBadge['label'] }}
                    </span>
                </div>
                <div>
                    <p class="font-bold text-sm text-slate-900">{{ $application->mentor?->name ?? 'Belum Ditugaskan' }}</p>
                    <p class="text-xs text-slate-500">{{ $application->mentor?->jabatan ?? 'Mentor Perusahaan' }}</p>
                </div>
                @if($report?->mentor_feedback)
                    <div class="p-3 rounded-xl text-xs bg-slate-50 text-slate-700 border border-slate-200/80">
                        <strong class="block text-[10px] uppercase text-slate-400 mb-0.5">Catatan Mentor:</strong>
                        {{ $report->mentor_feedback }}
                    </div>
                @endif
            </div>

            {{-- Card 2: DPL Approval --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Persetujuan DPL Kampus</span>
                    @php
                        $dStatus = $report?->dpl_approval_status ?? 'pending';
                        $dBadge = match($dStatus) {
                            'approved' => ['bg' => 'bg-emerald-50 border-emerald-200', 'text' => 'text-emerald-700', 'label' => 'Disetujui'],
                            'revision' => ['bg' => 'bg-rose-50 border-rose-200', 'text' => 'text-rose-700', 'label' => 'Perlu Revisi'],
                            default    => ['bg' => 'bg-amber-50 border-amber-200', 'text' => 'text-amber-700', 'label' => 'Menunggu Review'],
                        };
                    @endphp
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $dBadge['bg'] }} {{ $dBadge['text'] }}">
                        {{ $dBadge['label'] }}
                    </span>
                </div>
                <div>
                    <p class="font-bold text-sm text-slate-900">{{ $application->dpl?->name ?? 'Menunggu Plotting' }}</p>
                    <p class="text-xs text-slate-500">Dosen Pembimbing Lapangan</p>
                </div>
                @if($report?->dpl_feedback)
                    <div class="p-3 rounded-xl text-xs bg-slate-50 text-slate-700 border border-slate-200/80">
                        <strong class="block text-[10px] uppercase text-slate-400 mb-0.5">Catatan DPL:</strong>
                        {{ $report->dpl_feedback }}
                    </div>
                @endif
            </div>

            {{-- Card 3: Defense Status --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Status Sidang Magang</span>
                    @php
                        $defStatus = $report?->defense_status ?? 'belum_daftar';
                        $defBadge = match($defStatus) {
                            'terjadwal' => ['bg' => 'bg-blue-50 border-blue-200', 'text' => 'text-blue-700', 'label' => 'Terjadwal'],
                            'terdaftar' => ['bg' => 'bg-amber-50 border-amber-200', 'text' => 'text-amber-700', 'label' => 'Menunggu Jadwal'],
                            'selesai'   => ['bg' => 'bg-emerald-50 border-emerald-200', 'text' => 'text-emerald-700', 'label' => 'Selesai'],
                            default     => ['bg' => 'bg-slate-100 border-slate-200', 'text' => 'text-slate-600', 'label' => 'Belum Mendaftar'],
                        };
                    @endphp
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $defBadge['bg'] }} {{ $defBadge['text'] }}">
                        {{ $defBadge['label'] }}
                    </span>
                </div>

                @if($report?->defense_date)
                    <div>
                        <p class="font-bold text-sm text-slate-900">{{ $report->defense_date->translatedFormat('d F Y, H:i') }} WIB</p>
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
                                class="w-full mt-2 py-2.5 px-4 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-xs font-bold text-white transition-all shadow-sm">
                            Daftar Sidang Sekarang &rarr;
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Form Unggah Laporan Akhir --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-6">
            <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center border border-indigo-100 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-bold text-base text-slate-900">Formulir Laporan Akhir Magang</h3>
                    <p class="text-xs text-slate-500">Pastikan naskah laporan sudah sesuai format baku template program studi.</p>
                </div>
            </div>

            <form action="{{ route('reports.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Judul Laporan Akhir Magang <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="title" value="{{ old('title', $report?->title) }}" required
                           placeholder="Contoh: Rancang Bangun Sistem Monitoring Logistik Berbasis Microservices"
                           class="w-full text-sm rounded-xl px-4 py-2.5 border border-slate-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                    @error('title')
                        <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                        Naskah Laporan Lengkap (PDF, Maks 20 MB) <span class="text-rose-500">*</span>
                    </label>
                    <input type="file" name="report_file" accept=".pdf" {{ $report ? '' : 'required' }}
                           class="w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                    @if($report?->report_file)
                        <p class="text-xs text-indigo-600 mt-1">
                            File saat ini: <a href="{{ route('reports.download', $report) }}" target="_blank" class="font-bold underline">Lihat Laporan Tersimpan (PDF)</a>
                        </p>
                    @endif
                    @error('report_file')
                        <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Tautan Repository Kode <span class="text-slate-400 font-normal normal-case">(opsional)</span>
                        </label>
                        <input type="url" name="repo_url" value="{{ old('repo_url', $report?->repo_url) }}"
                               placeholder="https://github.com/username/project"
                               class="w-full text-sm rounded-xl px-4 py-2.5 border border-slate-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                            Tautan Demo / Video Presentasi <span class="text-slate-400 font-normal normal-case">(opsional)</span>
                        </label>
                        <input type="url" name="demo_url" value="{{ old('demo_url', $report?->demo_url) }}"
                               placeholder="https://youtube.com/watch?v=... atau https://demo-app.com"
                               class="w-full text-sm rounded-xl px-4 py-2.5 border border-slate-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-[#4338ca] hover:bg-[#3730a3] text-xs font-bold text-white transition-all shadow-sm">
                        {{ $report ? 'Perbarui Naskah Laporan' : 'Kirim Laporan Akhir' }}
                    </button>
                </div>
            </form>
        </div>
    @endif

</div>
@endsection
