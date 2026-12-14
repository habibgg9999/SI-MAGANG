@extends('layouts.app')

@section('title', 'Laporan Akhir & Sidang Magang')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                Tahap Akhir Magang &bull; Kewajiban Individu
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                Laporan Akhir &amp; Pendaftaran Sidang
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Setiap mahasiswa wajib mengunggah naskah laporan akhir magang masing-masing secara individu, memantau persetujuan Mentor Industri &amp; Dosen Pembimbing Lapangan (DPL), serta mengajukan jadwal ujian sidang.
            </p>
        </div>

        @if($application)
            <div class="min-w-0 max-w-full sm:max-w-md shrink-0 flex flex-col sm:items-end gap-1.5">
                <span class="inline-flex items-center gap-2 max-w-full px-3.5 py-2 rounded-xl text-xs font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600 shrink-0"></span>
                    <span class="truncate">Instansi: {{ $application->company?->name ?? 'Mitra Magang' }}</span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] font-medium bg-slate-100 text-slate-700">
                    <span>Mahasiswa: <strong class="font-semibold text-slate-900">{{ $user->name }}</strong></span>
                    @if($user->nim)
                        <span class="text-slate-400">&bull;</span>
                        <span class="font-mono tabular-nums">{{ $user->nim }}</span>
                    @endif
                </span>
            </div>
        @endif
    </div>

    @if(!$application)
        <div class="bg-white rounded-2xl border border-amber-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    <span>Menunggu Penempatan Aktif</span>
                </span>
                <h2 class="font-bold text-sm text-slate-900 pt-0.5">Belum Ada Pengajuan Magang Aktif</h2>
                <p class="text-xs text-slate-500">Unggah Laporan Akhir dan Pendaftaran Sidang baru dapat diakses setelah pengajuan magang kelompok Anda berstatus <strong class="text-slate-700">Diterima</strong> oleh instansi mitra.</p>
            </div>
            <a href="{{ route('companies.index') }}"
               class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs shrink-0 transition-all">
                Jelajahi Tempat Magang
            </a>
        </div>
    @else
        {{-- Tracker Persetujuan & Jadwal Sidang (3 Cards) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

            {{-- Card 1: Mentor Approval --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Persetujuan Mentor Industri</span>
                    @php
                        $mStatus = $report?->mentor_approval_status ?? 'pending';
                        $mBadge = match($mStatus) {
                            'approved' => ['cls' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'dot' => 'bg-emerald-500', 'label' => 'Disetujui'],
                            'revision' => ['cls' => 'bg-rose-50 text-rose-700 ring-rose-600/20', 'dot' => 'bg-rose-500', 'label' => 'Perlu Revisi'],
                            default    => ['cls' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'dot' => 'bg-amber-500', 'label' => 'Menunggu Review'],
                        };
                    @endphp
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold ring-1 ring-inset {{ $mBadge['cls'] }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $mBadge['dot'] }}"></span>
                        <span>{{ $mBadge['label'] }}</span>
                    </span>
                </div>
                <div>
                    <p class="font-bold text-sm text-slate-900">{{ $application->mentor?->name ?? 'Belum Ditugaskan' }}</p>
                    <p class="text-xs text-slate-500">{{ $application->mentor?->jabatan ?? 'Mentor Perusahaan' }}</p>
                </div>
                @if($report?->mentor_feedback)
                    <div class="p-3 rounded-xl text-xs bg-slate-50/70 text-slate-700 border border-slate-200/70">
                        <strong class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-0.5">Catatan Mentor:</strong>
                        {{ $report->mentor_feedback }}
                    </div>
                @endif
            </div>

            {{-- Card 2: DPL Approval --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Persetujuan DPL Kampus</span>
                    @php
                        $dStatus = $report?->dpl_approval_status ?? 'pending';
                        $dBadge = match($dStatus) {
                            'approved' => ['cls' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'dot' => 'bg-emerald-500', 'label' => 'Disetujui'],
                            'revision' => ['cls' => 'bg-rose-50 text-rose-700 ring-rose-600/20', 'dot' => 'bg-rose-500', 'label' => 'Perlu Revisi'],
                            default    => ['cls' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'dot' => 'bg-amber-500', 'label' => 'Menunggu Review'],
                        };
                    @endphp
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold ring-1 ring-inset {{ $dBadge['cls'] }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $dBadge['dot'] }}"></span>
                        <span>{{ $dBadge['label'] }}</span>
                    </span>
                </div>
                <div>
                    <p class="font-bold text-sm text-slate-900">{{ $application->dpl?->name ?? 'Menunggu Plotting' }}</p>
                    <p class="text-xs text-slate-500">Dosen Pembimbing Lapangan</p>
                </div>
                <div class="pt-0.5">
                    <a href="{{ route('consultations.index') }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-700 transition">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                        </svg>
                        <span>Buka Bimbingan &amp; Kartu Kendali DPL</span>
                    </a>
                </div>
                @if($report?->dpl_feedback)
                    <div class="p-3 rounded-xl text-xs bg-slate-50/70 text-slate-700 border border-slate-200/70">
                        <strong class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-0.5">Catatan DPL:</strong>
                        {{ $report->dpl_feedback }}
                    </div>
                @endif
            </div>

            {{-- Card 3: Defense Status --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Status Sidang Magang</span>
                    @php
                        $defStatus = $report?->defense_status ?? 'belum_daftar';
                        $defBadge = match($defStatus) {
                            'terjadwal' => ['cls' => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20', 'dot' => 'bg-indigo-500', 'label' => 'Terjadwal'],
                            'terdaftar' => ['cls' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'dot' => 'bg-amber-500', 'label' => 'Menunggu Jadwal'],
                            'selesai'   => ['cls' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'dot' => 'bg-emerald-500', 'label' => 'Selesai'],
                            default     => ['cls' => 'bg-slate-100 text-slate-600 ring-slate-200', 'dot' => 'bg-slate-400', 'label' => 'Belum Mendaftar'],
                        };
                    @endphp
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold ring-1 ring-inset {{ $defBadge['cls'] }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $defBadge['dot'] }}"></span>
                        <span>{{ $defBadge['label'] }}</span>
                    </span>
                </div>

                @if($report?->defense_date)
                    <div class="p-3 rounded-xl bg-indigo-50/60 border border-indigo-200/70 space-y-0.5">
                        <p class="font-bold text-sm text-slate-900 tabular-nums">{{ $report->defense_date->translatedFormat('d F Y, H:i') }} WIB</p>
                        <p class="text-xs text-slate-600">Ruangan / Link: <strong class="font-semibold text-slate-900">{{ $report->defense_room ?? 'TBA' }}</strong></p>
                    </div>
                @else
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Sidang dapat didaftarkan setelah naskah laporan akhir disetujui pembimbing.
                    </p>
                @endif

                @php
                    $canRegisterDefense = $report
                        && $report->isApprovedByDpl()
                        && (!$application->mentor_id || $report->isApprovedByMentor())
                        && $report->defense_status === 'belum_daftar';
                @endphp
                @if($canRegisterDefense)
                    <form action="{{ route('reports.register-defense', $report) }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="w-full mt-1 py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all">
                            Daftar Sidang Sekarang &rarr;
                        </button>
                    </form>
                @elseif($report && $report->isApprovedByDpl() && $application->mentor_id && !$report->isApprovedByMentor() && $report->defense_status === 'belum_daftar')
                    <p class="text-[11px] font-medium text-amber-700 bg-amber-50 border border-amber-200/70 rounded-xl px-3 py-2">
                        Menunggu persetujuan Mentor Industri sebelum dapat mendaftar sidang.
                    </p>
                @endif
            </div>
        </div>

        {{-- Form Unggah Laporan Akhir --}}
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-6">
            <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
                <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-600/20 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414A1 1 0 0119 9.414V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-base text-slate-900 tracking-normal">Formulir Laporan Akhir Individu — {{ $user->name }}</h3>
                    <p class="text-xs text-slate-500">Naskah ini tersimpan khusus atas nama Anda ({{ $user->nim ?? 'Mahasiswa' }}) dan tidak menimpa laporan anggota kelompok lain.</p>
                </div>
            </div>

            @php
                $isReportLocked = $report && in_array($report->defense_status, ['terdaftar', 'terjadwal', 'selesai'], true);
            @endphp
            @if($isReportLocked)
                <div class="rounded-xl p-4 bg-slate-50/80 border border-slate-200/80 space-y-2.5 text-xs">
                    <p class="font-bold text-slate-900">Naskah Laporan Terkunci ({{ $defBadge['label'] }})</p>
                    <p class="text-slate-600 leading-relaxed">
                        Laporan akhir telah masuk tahap pendaftaran/pelaksanaan sidang sehingga tidak dapat diubah lagi.
                    </p>
                    <div class="pt-1 space-y-2">
                        <p class="text-slate-800"><span class="text-slate-500">Judul:</span> <strong class="font-semibold">{{ $report->title }}</strong></p>
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            @if($report->report_file)
                                <a href="{{ route('reports.download', $report) }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold transition">
                                    Unduh Naskah Laporan Tersimpan
                                </a>
                            @endif
                            @if($report->repo_url && preg_match('#^https?://#i', (string) $report->repo_url))
                                <a href="{{ $report->repo_url }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 font-semibold transition">
                                    Repositori &nearr;
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @else
            <form action="{{ route('reports.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        Judul Laporan Akhir Magang <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="title" value="{{ old('title', $report?->title) }}" required
                           placeholder="Contoh: Rancang Bangun Sistem Monitoring Logistik Berbasis Microservices"
                           class="w-full text-sm rounded-xl px-4 py-2.5 bg-slate-50/70 focus:bg-white border border-slate-200 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    @error('title')
                        <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        Naskah Laporan Lengkap (PDF / DOC / DOCX, Maks. 20 MB) @if(!$report)<span class="text-rose-500">*</span>@endif
                    </label>
                    <input type="file" name="report_file" accept=".pdf,.doc,.docx" {{ $report ? '' : 'required' }}
                           class="w-full text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer bg-slate-50/70 border border-slate-200 rounded-xl p-1">
                    @if($report?->report_file)
                        <p class="text-xs text-slate-600 pt-1">
                            File tersimpan:
                            <a href="{{ route('reports.download', $report) }}" target="_blank" class="font-semibold text-indigo-600 hover:text-indigo-700 underline ml-1">
                                Lihat Laporan Tersimpan (PDF)
                            </a>
                        </p>
                    @endif
                    @error('report_file')
                        <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        Tautan Repository Kode <span class="text-slate-400 font-normal normal-case">(opsional)</span>
                    </label>
                    <input type="url" name="repo_url" value="{{ old('repo_url', $report?->repo_url) }}"
                           placeholder="https://github.com/username/project"
                           class="w-full text-sm rounded-xl px-4 py-2.5 bg-slate-50/70 focus:bg-white border border-slate-200 text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">
                    @error('repo_url')
                        <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end">
                    <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all">
                        {{ $report ? 'Perbarui Naskah Laporan' : 'Kirim Laporan Akhir' }}
                    </button>
                </div>
            </form>
            @endif
        </div>

        {{-- Ringkasan Status Laporan Individu Anggota Kelompok --}}
        @if(($groupMembers ?? collect())->count() > 1)
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-sm text-slate-900">Progres Laporan Akhir Anggota Kelompok ({{ $group?->name }})</h3>
                        <p class="text-xs text-slate-500">Setiap anggota wajib mengunggah dan menyelesaikan sidang laporan akhir masing-masing.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold font-sans tabular-nums bg-indigo-50 text-indigo-700">
                        {{ ($groupReports ?? collect())->count() }}/{{ $groupMembers->count() }} Mengunggah
                    </span>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($groupMembers as $member)
                        @php
                            $mRep = ($groupReports ?? collect())->get($member->id);
                            $isMe = (int) $member->id === (int) $user->id;
                        @endphp
                        <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs {{ $isMe ? 'bg-indigo-50/30' : '' }}">
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-slate-900">{{ $member->name }}</span>
                                    @if($member->nim)
                                        <span class="font-mono tabular-nums text-slate-500">({{ $member->nim }})</span>
                                    @endif
                                    @if($isMe)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-indigo-100 text-indigo-700">Anda</span>
                                    @endif
                                </div>
                                <p class="text-slate-500 truncate">
                                    {{ $mRep?->title ?? 'Belum mengunggah laporan akhir individu' }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                @if($mRep)
                                    <span class="px-2.5 py-0.5 rounded-full font-medium {{ $mRep->mentor_approval_status === 'approved' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : ($mRep->mentor_approval_status === 'revision' ? 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20' : 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20') }}">
                                        Mentor: {{ $mRep->mentor_approval_status === 'approved' ? 'Disetujui' : ($mRep->mentor_approval_status === 'revision' ? 'Revisi' : 'Menunggu') }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full font-medium {{ $mRep->dpl_approval_status === 'approved' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20' : ($mRep->dpl_approval_status === 'revision' ? 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20' : 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20') }}">
                                        DPL: {{ $mRep->dpl_approval_status === 'approved' ? 'Disetujui' : ($mRep->dpl_approval_status === 'revision' ? 'Revisi' : 'Menunggu') }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full font-medium bg-slate-100 text-slate-500">
                                        Belum Mengunggah
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif

</div>
@endsection
