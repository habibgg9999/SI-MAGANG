@extends('layouts.app')

@section('title', 'Detail Mitra - ' . $company->name)
@section('suppress_global_errors', true)

@section('content')
@php
    $status = $company->quota_status;
    $level = $status['level'] ?? 'green';
    $pct = $company->quota > 0 ? min(100, round(($company->accepted_members_count / $company->quota) * 100)) : 100;
    $remaining = $company->remaining_quota;
    $accepted = $company->accepted_members_count;
    $pendingMembersCount = $pendingApplications->sum(fn($a) => $a->group?->activeMembers->count() ?? 0);
    $activePeriodDetail = \App\Models\InternshipPeriod::currentActive();
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <!-- 1. HEADER SECTION -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-indigo-600">
                Eksplorasi Mitra
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">
                Kenali mitra magangmu.
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">
                Pelajari bidang, persyaratan, antrean pendaftar, dan ketersediaan kuota sebelum mengajukan.
            </p>
        </div>

        <div class="shrink-0">
            <a href="{{ route('companies.index') }}"
               class="inline-flex items-center gap-2 px-4 h-10 rounded-xl bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold border border-slate-200/80 shadow-2xs transition-all whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Radar Kuota</span>
            </a>
        </div>
    </div>

    <!-- 2. INSTANSI BANNER CARD -->
    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4 min-w-0">
            <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-600/20 flex items-center justify-center shrink-0">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </div>
            <div class="min-w-0">
                <h2 class="font-bold text-lg sm:text-xl text-slate-900 tracking-tight leading-snug break-words">
                    {{ $company->name }}
                </h2>
                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 mt-1">
                    <span class="inline-flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>{{ $company->city }}</span>
                    </span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold text-[11px] ring-1 ring-inset ring-slate-200">{{ ucfirst($company->type) }}</span>
                    <span class="text-slate-300">&bull;</span>
                    <span class="text-slate-500">Mitra magang terverifikasi</span>
                </div>
            </div>
        </div>

        <div class="shrink-0">
            @if($level === 'green')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 whitespace-nowrap shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>Tersedia</span>
                </span>
            @elseif($level === 'yellow')
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 whitespace-nowrap shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    <span>Terbatas</span>
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 whitespace-nowrap shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                    <span>Penuh</span>
                </span>
            @endif
        </div>
    </div>

    <!-- 3. TWO COLUMNS LAYOUT -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Kiri: Detail, Prasyarat & Daftar Kelompok Pelamar (8 cols) -->
        <div class="lg:col-span-8 min-w-0 space-y-6">

            <!-- Tentang Instansi -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
                <h3 class="font-semibold text-slate-900 text-base tracking-normal">Tentang instansi</h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    {{ $company->description ?? "Instansi mitra magang pada bidang {$company->field} di wilayah {$company->city}. Mahasiswa akan terlibat dalam proyek pengembangan sistem dan kolaborasi tim sesuai kompetensi program studi." }}
                </p>

                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <span class="px-3 py-1 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                        {{ $company->field ?? 'Teknologi Informasi' }}
                    </span>
                    <span class="px-3 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200">
                        {{ ucfirst($company->type) }}
                    </span>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center gap-2 text-xs text-slate-500">
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>{{ $company->address ?? $company->city }} &bull; Penempatan Terverifikasi</span>
                </div>
            </div>

            <!-- Prasyarat Pengajuan -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
                <h3 class="font-semibold text-slate-900 text-base tracking-normal">Prasyarat pengajuan</h3>

                <div class="space-y-3">
                    <div class="flex items-center gap-3 text-xs sm:text-sm text-slate-700">
                        <div class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-600/20 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <span>Mahasiswa aktif program studi Informatika atau bidang terkait.</span>
                    </div>
                    <div class="flex items-center gap-3 text-xs sm:text-sm text-slate-700">
                        <div class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-600/20 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <span>Mendukung jalur Kelompok maupun Individu (Solo / MBKM).</span>
                    </div>
                    <div class="flex items-center gap-3 text-xs sm:text-sm text-slate-700">
                        <div class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-600/20 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <span>Surat Permohonan Magang (CDC) dan proposal magang yang relevan.</span>
                    </div>
                    <div class="flex items-center gap-3 text-xs sm:text-sm text-slate-700">
                        <div class="w-5 h-5 rounded-full bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-600/20 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <span>Berkas lengkap seluruh anggota dan divalidasi oleh Koordinator Magang Program Studi.</span>
                    </div>
                </div>

                <p class="text-[11px] text-slate-400 pt-2 border-t border-slate-100">
                    Format PDF/JPG/PNG/WEBP/DOC/DOCX &bull; Maksimal 5 MB per proposal &bull; Ditinjau oleh Koordinator Magang Program Studi.
                </p>
            </div>

            <!-- Kelompok Mahasiswa Terdaftar -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-slate-900 text-base tracking-normal">Kelompok Mahasiswa Terdaftar</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ $acceptedApplications->count() }} diterima &bull; {{ $pendingApplications->count() }} menunggu konfirmasi ({{ $pendingMembersCount }} mahasiswa)
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200 tabular-nums whitespace-nowrap shrink-0">
                        {{ $company->applications->count() }} kelompok
                    </span>
                </div>

                @if($company->applications->isNotEmpty())
                    <div class="divide-y divide-slate-100">
                        @foreach($company->applications as $app)
                            <div class="py-3 flex items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <h4 class="font-semibold text-sm text-slate-900 break-words">{{ $app->group?->name ?? 'Kelompok' }}</h4>
                                    <p class="text-xs text-slate-500 mt-0.5 tabular-nums break-words">
                                        Ketua: {{ $app->group?->leader?->name ?? '-' }} &bull; {{ $app->group?->activeMembers?->count() ?? 0 }} Anggota
                                    </p>
                                </div>
                                <div class="shrink-0">
                                    @if($app->status === 'diterima')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>DITERIMA</span>
                                        </span>
                                    @elseif($app->status === 'menunggu')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            <span>MENUNGGU</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-300/70">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                            <span>{{ strtoupper($app->status) }}</span>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-500 py-2">Belum ada kelompok yang mengajukan magang ke instansi ini.</p>
                @endif
            </div>

        </div>

        <!-- Kanan: Kuota, Antrean & Panel Pengajuan (4 cols) -->
        <div class="lg:col-span-4 min-w-0 space-y-6">

            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] space-y-5">
                <h3 class="font-semibold text-slate-900 text-base tracking-normal">Kuota &amp; periode</h3>

                <div>
                    <div class="flex items-baseline gap-2 font-sans tabular-nums tracking-tight">
                        <span class="text-2xl font-bold text-indigo-600">{{ $remaining }}</span>
                        <span class="text-xs font-sans text-slate-600 font-medium">kuota tersisa dari <span class="font-semibold tabular-nums">{{ $company->quota }}</span></span>
                    </div>

                    <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden mt-3">
                        <div class="h-full rounded-full transition-all duration-500 {{ $level === 'green' ? 'bg-indigo-600' : ($level === 'yellow' ? 'bg-amber-500' : 'bg-rose-500') }}"
                             style="width: {{ $pct }}%;"></div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-3 text-center font-sans tabular-nums">
                        <div class="p-2 rounded-xl bg-slate-50/70 border border-slate-200/70 min-w-0">
                            <span class="block text-[11px] font-semibold uppercase text-slate-500">Terisi</span>
                            <span class="text-sm font-bold text-slate-800">{{ $accepted }}</span>
                        </div>
                        <div class="p-2 rounded-xl bg-amber-50/60 border border-amber-200/70 min-w-0">
                            <span class="block text-[11px] font-semibold uppercase text-amber-700">Menunggu</span>
                            <span class="text-sm font-bold text-amber-800">{{ $pendingMembersCount }}</span>
                        </div>
                        <div class="p-2 rounded-xl bg-emerald-50/60 border border-emerald-200/70 min-w-0">
                            <span class="block text-[11px] font-semibold uppercase text-emerald-700">Tersedia</span>
                            <span class="text-sm font-bold text-emerald-800">{{ $remaining }}</span>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 space-y-3 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px] font-medium">Periode penempatan</span>
                        <span class="font-semibold text-slate-800 mt-0.5 block tabular-nums">{{ $activePeriodDetail?->name ?? 'Januari - Maret 2027' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px] font-medium">Lokasi &amp; kategori</span>
                        <span class="font-semibold text-slate-800 mt-0.5 block">{{ $company->city }} &bull; {{ ucfirst($company->type) }}</span>
                    </div>
                </div>

                <!-- Form Submit Ajukan Magang -->
                <div class="pt-3 border-t border-slate-100 space-y-3">
                    @if($errors->any())
                        <div class="p-3 rounded-xl bg-rose-50 ring-1 ring-inset ring-rose-600/20 text-rose-800 text-xs space-y-1">
                            @foreach($errors->all() as $err)
                                <p>&bull; {{ $err }}</p>
                            @endforeach
                        </div>
                    @endif

                    @php
                        $myDoc = auth()->user()?->initialDocument;
                        $hasBasicDocs = (bool) ($myDoc?->hasBasicDocuments());
                        $hasFreshDraftProposal = (bool) (
                            $myDoc
                            && $myDoc->proposal_file
                            && $myDoc->status === \App\Models\InitialStudentDocument::STATUS_DRAFT
                            && $myDoc->application_id === null
                        );
                    @endphp

                    @if($ledGroups->isNotEmpty())
                        @php
                            $ledGroup = $ledGroups->first();
                            $hasActiveApp = \App\Models\InternshipApplication::where('group_id', $ledGroup->id)
                                ->whereIn('status', ['menunggu', 'diterima'])
                                ->exists();
                            $defaultApplyType = ($ledGroup->max_members === 1 && $ledGroup->activeMembers->count() <= 1) ? 'individu' : 'kelompok';
                            $neededSlots = max(1, $ledGroup->activeMembers->count());
                            $quotaInsufficient = $remaining < $neededSlots;
                        @endphp

                        @if($hasActiveApp)
                            <div class="p-3.5 rounded-xl bg-amber-50 ring-1 ring-inset ring-amber-600/20 text-amber-900 text-xs space-y-1">
                                <div class="font-bold">Pengajuan Aktif Sudah Ada</div>
                                <p class="text-[11px] leading-relaxed text-amber-800">Kelompok Anda sudah memiliki pengajuan aktif. Satu kelompok hanya dapat mendaftar ke satu instansi pada satu waktu.</p>
                            </div>
                        @elseif($quotaInsufficient)
                            <div class="p-3.5 rounded-xl bg-rose-50 ring-1 ring-inset ring-rose-600/20 text-rose-900 text-xs space-y-1">
                                <div class="font-bold">Kuota Tidak Mencukupi</div>
                                <p class="text-[11px] leading-relaxed text-rose-800">Sisa kuota instansi ({{ $remaining }} slot) tidak cukup untuk kelompok Anda ({{ $neededSlots }} mahasiswa). Silakan pilih instansi lain.</p>
                            </div>
                        @elseif(!$hasBasicDocs)
                            <div class="p-3.5 rounded-xl bg-amber-50 ring-1 ring-inset ring-amber-600/20 text-amber-900 text-xs space-y-2.5">
                                <div class="font-bold">Lengkapi Berkas Dasar Terlebih Dahulu</div>
                                <p class="text-[11px] leading-relaxed text-amber-800">Unggah <strong>KRS, CV, dan Bukti UKT</strong> di menu Berkas Magang sebelum mengajukan ke instansi ini.</p>
                                <a href="{{ route('documents.upload') }}"
                                   class="w-full py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold text-center block shadow-xs transition-all">
                                    Lengkapi Berkas Magang &rarr;
                                </a>
                            </div>
                        @else
                            <form action="{{ route('companies.apply', $company) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                                @csrf
                                <input type="hidden" name="group_id" value="{{ $ledGroup->id }}">
                                <input type="hidden" name="apply_type" value="{{ $defaultApplyType }}">
                                <input type="hidden" name="require_proposal" value="1">
                                <div class="px-3 py-2.5 rounded-xl bg-slate-50/70 border border-slate-200/80 text-[11px] text-slate-600">
                                    Mengajukan sebagai: <strong class="text-slate-900">{{ $ledGroup->name }}</strong>
                                    <span class="block text-slate-500 mt-0.5">{{ $defaultApplyType === 'individu' ? 'Jalur Individu / Solo' : 'Jalur Kelompok' }}</span>
                                </div>
                                <div class="space-y-1">
                                    <label class="block text-[11px] font-semibold text-slate-700">
                                        Proposal Magang untuk {{ $company->name }}
                                        @if($hasFreshDraftProposal)
                                            <span class="font-normal text-emerald-600">(draft siap, unggah jika ingin mengganti)</span>
                                        @else
                                            <span class="font-normal text-rose-500">(wajib, PDF/DOC/Gambar, maks. 5 MB)</span>
                                        @endif
                                    </label>
                                    <input type="file" name="proposal_file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" {{ $hasFreshDraftProposal ? '' : 'required' }}
                                           class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer border border-slate-200 rounded-xl p-1">
                                </div>
                                <button type="submit"
                                        class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all text-center block">
                                    Ajukan magang
                                </button>
                            </form>
                        @endif
                    @elseif($currentUser && $currentUser->isMahasiswa() && $currentUser->hasActiveGroup())
                        <div class="p-3.5 rounded-xl bg-slate-50/70 border border-slate-200/80 text-slate-700 text-xs space-y-1">
                            <div class="font-bold text-slate-900">Anda Anggota Kelompok</div>
                            <p class="text-[11px] leading-relaxed text-slate-500">Pengajuan magang dilakukan oleh Ketua Kelompok Anda ({{ $currentUser->currentActiveGroup()?->name }}).</p>
                        </div>
                    @elseif($currentUser && $currentUser->isMahasiswa())
                        @if($remaining < 1)
                            <div class="p-3.5 rounded-xl bg-rose-50 ring-1 ring-inset ring-rose-600/20 text-rose-900 text-xs space-y-1">
                                <div class="font-bold">Kuota Instansi Penuh</div>
                                <p class="text-[11px] leading-relaxed text-rose-800">Instansi ini sudah tidak memiliki sisa kuota. Silakan pilih instansi lain di Radar Kuota.</p>
                            </div>
                        @elseif(!$hasBasicDocs)
                            <div class="p-3.5 rounded-xl bg-amber-50 ring-1 ring-inset ring-amber-600/20 text-amber-900 text-xs space-y-2.5">
                                <div class="font-bold">Lengkapi Berkas Dasar Terlebih Dahulu</div>
                                <p class="text-[11px] leading-relaxed text-amber-800">Unggah <strong>KRS, CV, dan Bukti UKT</strong> di menu Berkas Magang sebelum mengajukan magang jalur individu.</p>
                                <a href="{{ route('documents.upload') }}"
                                   class="w-full py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold text-center block shadow-xs transition-all">
                                    Lengkapi Berkas Magang &rarr;
                                </a>
                            </div>
                        @else
                            <form action="{{ route('companies.apply', $company) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                                @csrf
                                <input type="hidden" name="apply_type" value="individu">
                                <input type="hidden" name="require_proposal" value="1">
                                <div class="p-3 rounded-xl bg-indigo-50/70 ring-1 ring-inset ring-indigo-600/20 text-[11px] text-indigo-900 space-y-1">
                                    <span class="font-bold block">Jalur Individu (Solo / MBKM)</span>
                                    <span class="text-indigo-800/90 leading-relaxed block">Belum punya kelompok? Sistem membuatkan ruang kelompok Solo (1 orang) otomatis saat Anda mengajukan.</span>
                                </div>
                                <div class="space-y-1">
                                    <label class="block text-[11px] font-semibold text-slate-700">
                                        Proposal Magang untuk {{ $company->name }}
                                        @if($hasFreshDraftProposal)
                                            <span class="font-normal text-emerald-600">(draft siap, unggah jika ingin mengganti)</span>
                                        @else
                                            <span class="font-normal text-rose-500">(wajib, PDF/DOC/Gambar, maks. 5 MB)</span>
                                        @endif
                                    </label>
                                    <input type="file" name="proposal_file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" {{ $hasFreshDraftProposal ? '' : 'required' }}
                                           class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer border border-slate-200 rounded-xl p-1">
                                </div>
                                <div>
                                    <textarea name="notes" rows="2" placeholder="Catatan singkat pengajuan individu (opsional)..."
                                              class="w-full text-[11px] bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3 py-2 text-slate-800 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition-all">{{ old('notes') }}</textarea>
                                </div>
                                <button type="submit"
                                        class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all text-center block">
                                    Ajukan Sebagai Individu (Solo)
                                </button>
                                <div class="text-center pt-1">
                                    <a href="{{ route('groups.create') }}" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-700">
                                        Atau buat kelompok tim terlebih dahulu
                                    </a>
                                </div>
                            </form>
                        @endif
                    @elseif(!$currentUser)
                        <a href="{{ route('login') }}"
                           class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs transition-all text-center block">
                            Masuk untuk Mengajukan Magang
                        </a>
                    @else
                        <button type="button" disabled
                                class="w-full py-2.5 rounded-xl bg-slate-100 text-slate-500 border border-slate-200 text-xs font-semibold text-center block cursor-default">
                            Khusus Akun Mahasiswa
                        </button>
                    @endif
                    <p class="text-[11px] text-slate-400 text-center pt-1">
                        Mendukung pengajuan kelompok maupun jalur individu (Solo).
                    </p>
                </div>
            </div>

        </div>

    </div>

    <!-- 4. FOOTER -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-2 pt-4 border-t border-slate-200/80 text-xs text-slate-400">
        <div>SI-MAGANG &bull; Radar Kuota Mitra Magang</div>
        <div class="tabular-nums">Diperbarui: {{ now()->translatedFormat('d M Y, H.i') }} WIB</div>
    </div>

</div>
@endsection
