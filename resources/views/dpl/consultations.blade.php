@extends('layouts.app')

@section('title', 'Bimbingan Mahasiswa — Portal DPL')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 space-y-1">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                Dosen Pembimbing Lapangan (DPL)
            </span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">
                Bimbingan &amp; Konsultasi Mahasiswa
            </h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">
                Periksa catatan progres bimbingan mahasiswa, berikan arahan akademik atau catatan perbaikan, serta sahkan (ACC) Kartu Kendali Bimbingan Magang.
            </p>
        </div>
        <a href="{{ route('dpl.dashboard') }}"
           class="inline-flex items-center gap-2 px-4 h-10 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition self-start sm:self-auto whitespace-nowrap shrink-0">
            <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Dashboard DPL
        </a>
    </div>

    {{-- KPI Summary --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total Sesi Masuk</p>
            <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $stats['total'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Menunggu Respon</p>
            <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-amber-600">{{ $stats['pending'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Sudah ACC DPL</p>
            <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-emerald-600">{{ $stats['approved'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Perlu Tindak Lanjut</p>
            <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-rose-600">{{ $stats['revision'] }}</p>
        </div>
    </div>

    {{-- Filter Status & Mahasiswa --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-3.5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @php
                $tabs = [
                    ''         => 'Semua Sesi',
                    'pending'  => 'Menunggu Respon',
                    'approved' => 'Sudah ACC',
                    'revision' => 'Perlu Tindak Lanjut',
                ];
            @endphp
            @foreach($tabs as $tKey => $tLabel)
                @php
                    $isActive = ($statusFilter ?? '') === $tKey;
                    $params = array_filter([
                        'status'     => $tKey !== '' ? $tKey : null,
                        'student_id' => $studentFilter ?: null,
                    ]);
                @endphp
                <a href="{{ route('dpl.consultations.index', $params) }}"
                   class="px-3.5 py-2 rounded-xl text-xs font-semibold transition whitespace-nowrap {{ $isActive ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    {{ $tLabel }}
                </a>
            @endforeach
        </div>

        @if($guidedStudents->isNotEmpty())
            <form action="{{ route('dpl.consultations.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                @if($statusFilter)
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif
                <select name="student_id" onchange="this.form.submit()"
                        class="h-9 rounded-xl px-3 text-xs bg-slate-50 border border-slate-200 text-slate-800 focus:border-indigo-500 focus:outline-none">
                    <option value="">Semua Mahasiswa Bimbingan ({{ $guidedStudents->count() }})</option>
                    @foreach($guidedStudents as $gs)
                        <option value="{{ $gs['student']->id }}" @selected($studentFilter === (int) $gs['student']->id)>
                            {{ $gs['student']->name }} ({{ $gs['student']->nim ?? '-' }})
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    {{-- Daftar Sesi Bimbingan --}}
    @if($consultations->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center space-y-2 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
            <p class="text-sm font-semibold text-slate-900">Belum ada sesi bimbingan pada filter ini</p>
            <p class="text-xs text-slate-500">Catatan konsultasi yang dikirim mahasiswa bimbingan Anda akan tampil di sini.</p>
        </div>
    @else
        <div class="space-y-4">
            @foreach($consultations as $item)
                @php
                    $stu = $item->student;
                    $app = $item->application;
                    $badge = match($item->status) {
                        'approved' => ['cls' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'dot' => 'bg-emerald-500', 'lbl' => 'ACC DPL'],
                        'revision' => ['cls' => 'bg-rose-50 text-rose-700 ring-rose-600/20', 'dot' => 'bg-rose-500', 'lbl' => 'Perlu Tindak Lanjut'],
                        default    => ['cls' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'dot' => 'bg-amber-500', 'lbl' => 'Menunggu Respon DPL'],
                    };
                    $attExt = strtolower((string) pathinfo((string) $item->attachment_file, PATHINFO_EXTENSION));
                    $isImageAtt = in_array($attExt, ['jpg', 'jpeg', 'png', 'webp'], true);
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 sm:p-6 space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                        <div class="flex items-start gap-3.5 min-w-0 flex-1">
                            @if($stu?->avatar && \Illuminate\Support\Facades\Storage::disk('public')->exists($stu->avatar))
                                <a href="{{ asset('storage/' . $stu->avatar) }}" target="_blank" rel="noopener noreferrer"
                                   data-lightbox-src="{{ asset('storage/' . $stu->avatar) }}"
                                   data-lightbox-title="Foto Profil — {{ $stu->name }}"
                                   class="shrink-0 block rounded-xl">
                                    <img src="{{ asset('storage/' . $stu->avatar) }}" alt="{{ $stu->name }}"
                                         class="w-11 h-11 rounded-xl object-cover ring-1 ring-slate-200 hover:ring-indigo-400 transition">
                                </a>
                            @else
                                <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-700 font-bold text-sm flex items-center justify-center shrink-0 border border-indigo-100">
                                    {{ strtoupper(substr($stu?->name ?? 'MH', 0, 2)) }}
                                </div>
                            @endif

                            <div class="space-y-1 min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-slate-900">{{ $stu?->name ?? 'Mahasiswa' }}</span>
                                    @if($stu?->nim)
                                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono tabular-nums text-[11px] font-medium">
                                            NIM: {{ $stu->nim }}
                                        </span>
                                    @endif
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20">
                                        {{ $app?->group?->name ?? 'Kelompok' }}
                                    </span>
                                    <span class="text-xs text-slate-500">{{ $app?->company?->name ?? '' }}</span>
                                </div>
                                <h3 class="text-base font-semibold text-slate-900 break-words">{{ $item->topic }}</h3>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                    <span class="font-semibold text-slate-700 font-sans tabular-nums">{{ $item->consultation_date->translatedFormat('d M Y') }}</span>
                                    <span>&bull;</span>
                                    <span>{{ $item->methodLabel() }}</span>
                                    <span>&bull;</span>
                                    <span>{{ $item->categoryLabel() }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold ring-1 ring-inset {{ $badge['cls'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $badge['dot'] }}"></span>
                                <span>{{ $badge['lbl'] }}</span>
                            </span>
                            @if($app && $stu)
                                <a href="{{ route('dpl.student.consultations', [$app, $stu]) }}"
                                   class="inline-flex items-center gap-1 px-3 py-1 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200/70 transition whitespace-nowrap">
                                    Riwayat Mahasiswa
                                </a>
                                <a href="{{ route('consultations.export-pdf', [$app, $stu]) }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1 px-3 py-1 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 ring-1 ring-inset ring-indigo-600/20 transition whitespace-nowrap">
                                    Kartu Kendali PDF
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/70 text-xs text-slate-700 leading-relaxed whitespace-pre-line">{{ $item->student_notes }}</div>

                    @if($item->attachment_file)
                        <div>
                            <a href="{{ route('consultations.attachment', $item) }}" target="_blank" rel="noopener noreferrer"
                               @if($isImageAtt)
                                   data-lightbox-src="{{ route('consultations.attachment', $item) }}"
                                   data-lightbox-title="Lampiran Bimbingan — {{ $stu?->name }} ({{ $item->topic }})"
                               @endif
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-indigo-700 transition">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13" />
                                </svg>
                                <span>Lihat Lampiran Mahasiswa ({{ strtoupper($attExt ?: 'PDF') }})</span>
                            </a>
                        </div>
                    @endif

                    {{-- Form Respon & ACC DPL --}}
                    @php
                        $consultFeedbackValue = (string) old('_consultation_id') === (string) $item->id
                            ? old('dpl_feedback', $item->dpl_feedback)
                            : $item->dpl_feedback;
                    @endphp
                    <form action="{{ route('dpl.consultations.respond', $item) }}" method="POST"
                          class="bg-slate-50/70 rounded-xl border border-slate-200/70 p-3.5 flex flex-col lg:flex-row gap-2.5 items-stretch lg:items-center">
                        @csrf
                        <input type="hidden" name="_consultation_id" value="{{ $item->id }}">
                        <input type="text" name="dpl_feedback" value="{{ $consultFeedbackValue }}"
                               placeholder="Tuliskan arahan bimbingan / masukan DPL untuk mahasiswa ini (wajib diisi bila meminta tindak lanjut)..."
                               class="flex-1 min-w-0 h-10 bg-white border border-slate-200 rounded-xl px-3.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none">
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="submit" name="status" value="approved"
                                    class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition whitespace-nowrap">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                                ACC Bimbingan
                            </button>
                            <button type="submit" name="status" value="revision"
                                    class="inline-flex items-center gap-1.5 h-10 px-4 rounded-xl text-xs font-semibold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition whitespace-nowrap">
                                Minta Tindak Lanjut
                            </button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>

        @if($consultations->hasPages())
            <div class="pt-2">
                {{ $consultations->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
