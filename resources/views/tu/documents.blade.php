@extends('layouts.app')

@section('title', 'Arsip Dokumen Mahasiswa — Tata Usaha')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Breadcrumb & Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 space-y-1.5">
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold uppercase tracking-wider">
                <a href="{{ route('tu.dashboard') }}" class="text-indigo-600 hover:text-indigo-700 transition-colors">Admin Tata Usaha (TU)</a>
                <span class="text-slate-300">/</span>
                <span class="text-slate-500">Arsip Dokumen Mahasiswa</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Arsip Berkas Awal Magang</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Pemantauan berkas KRS, CV, Proposal, Bukti UKT, dan penerbitan Surat Pengantar TU ke CDC.</p>
        </div>
        <a href="{{ route('tu.dashboard') }}"
           class="inline-flex items-center gap-1.5 h-10 px-4 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-xs self-start sm:self-auto whitespace-nowrap shrink-0">
            <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
            </svg>
            Kembali ke Dashboard
        </a>
    </div>

    {{-- Filter & Search --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-4">
        <form method="GET" action="{{ route('tu.documents') }}" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-end">
            <div class="flex-1 min-w-0">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Cari Mahasiswa / NIM</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Ketik nama atau NIM mahasiswa..."
                           class="w-full h-10 pl-10 pr-4 text-sm bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                </div>
            </div>

            <div class="sm:w-56">
                <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Status Dokumen</label>
                <select name="status"
                        class="w-full h-10 bg-slate-50/70 focus:bg-white border border-slate-200 rounded-xl px-3.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 focus:outline-none transition">
                    <option value="">Semua Status</option>
                    @foreach($docStatuses as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <button type="submit"
                        class="h-10 px-5 text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl shadow-xs transition whitespace-nowrap shrink-0">
                    Terapkan Filter
                </button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('tu.documents') }}"
                       class="inline-flex items-center h-10 px-4 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200/70 rounded-xl transition whitespace-nowrap shrink-0">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Documents Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-base font-semibold tracking-normal text-slate-900">Daftar Dokumen Mahasiswa</h3>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('tu.documents', ['status' => 'verified_koordinator']) }}"
                   class="px-3 py-1 rounded-full text-xs font-semibold transition whitespace-nowrap shrink-0 {{ request('status') === 'verified_koordinator' ? 'bg-indigo-600 text-white' : 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-600/20 hover:bg-amber-100' }}">
                    Siap Terbit Surat TU &rarr; CDC
                </a>
                <span class="px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 whitespace-nowrap shrink-0">
                    Total: <span class="font-semibold font-sans tabular-nums">{{ $documents->total() }}</span> berkas
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                <thead class="bg-slate-50/80 border-b border-slate-200/80">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mahasiswa</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Berkas Mahasiswa</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Status</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Surat Pengantar TU ke CDC</th>
                        <th class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($documents as $doc)
                        @php
                            $user = $doc->user;
                            $statusBadge = match($doc->status) {
                                'draft' => ['pill' => 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-300/60', 'dot' => 'bg-slate-400', 'label' => 'Draft'],
                                'submitted' => ['pill' => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20', 'dot' => 'bg-amber-500', 'label' => 'Menunggu Koordinator'],
                                'verified_koordinator' => $doc->tu_letter_issued_at
                                    ? ['pill' => 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20', 'dot' => 'bg-indigo-500', 'label' => 'Surat TU Terbit']
                                    : ['pill' => 'bg-sky-50 text-sky-700 ring-1 ring-inset ring-sky-600/20', 'dot' => 'bg-sky-500', 'label' => 'Siap Surat TU'],
                                'approved_cdc' => ['pill' => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20', 'dot' => 'bg-emerald-500', 'label' => 'Surat CDC Terbit'],
                                'rejected' => ['pill' => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20', 'dot' => 'bg-rose-500', 'label' => 'Perlu Revisi'],
                                default => ['pill' => 'bg-slate-100 text-slate-600', 'dot' => 'bg-slate-400', 'label' => $doc->status],
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition align-top">
                            <td class="px-5 py-3.5 min-w-0 max-w-xs">
                                <p class="font-semibold text-slate-900 break-words">{{ $user?->name ?? 'Mahasiswa Dihapus' }}</p>
                                <p class="text-xs text-slate-500">NIM: <span class="font-mono tabular-nums">{{ $user?->nim ?? '-' }}</span> &bull; {{ $user?->prodi ?? 'Prodi TI' }}</p>
                            </td>

                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap gap-1.5 max-w-[190px]">
                                    @if($doc->krs_file)
                                        <a href="{{ route('documents.file.download', [$doc, 'krs_file']) }}" target="_blank"
                                           class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 ring-1 ring-inset ring-emerald-600/15 transition whitespace-nowrap shrink-0">
                                            KRS
                                        </a>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs text-slate-400 bg-slate-100 whitespace-nowrap shrink-0">KRS</span>
                                    @endif

                                    @if($doc->cv_file)
                                        <a href="{{ route('documents.file.download', [$doc, 'cv_file']) }}" target="_blank"
                                           class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium text-sky-700 bg-sky-50 hover:bg-sky-100 ring-1 ring-inset ring-sky-600/15 transition whitespace-nowrap shrink-0">
                                            CV
                                        </a>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs text-slate-400 bg-slate-100 whitespace-nowrap shrink-0">CV</span>
                                    @endif

                                    @if($doc->proposal_file)
                                        <a href="{{ route('documents.file.download', [$doc, 'proposal_file']) }}" target="_blank"
                                           class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium text-violet-700 bg-violet-50 hover:bg-violet-100 ring-1 ring-inset ring-violet-600/15 transition whitespace-nowrap shrink-0">
                                            Proposal
                                        </a>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs text-slate-400 bg-slate-100 whitespace-nowrap shrink-0">Proposal</span>
                                    @endif

                                    @if($doc->ukt_proof_file)
                                        <a href="{{ route('documents.file.download', [$doc, 'ukt_proof_file']) }}" target="_blank"
                                           class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 ring-1 ring-inset ring-amber-600/15 transition whitespace-nowrap shrink-0">
                                            UKT
                                        </a>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs text-slate-400 bg-slate-100 whitespace-nowrap shrink-0">UKT</span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap shrink-0 {{ $statusBadge['pill'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                                    {{ $statusBadge['label'] }}
                                </span>
                            </td>

                            <td class="px-5 py-3.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($doc->tu_letter_issued_at && $doc->tu_letter_path)
                                        <a href="{{ route('tu.documents.download-cdc-letter', $doc) }}"
                                           target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 h-8 px-3 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 transition whitespace-nowrap shrink-0">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                            </svg>
                                            Lihat PDF Surat TU
                                        </a>
                                    @elseif($doc->status === 'verified_koordinator')
                                        <span class="text-xs font-medium text-amber-700">Siap Diterbitkan TU</span>
                                    @elseif($doc->status === 'approved_cdc')
                                        <span class="text-xs font-medium text-emerald-700">Diteruskan ke CDC</span>
                                    @elseif($doc->status === 'rejected')
                                        <span class="text-xs font-medium text-rose-700">Perlu Revisi</span>
                                    @elseif($doc->status === 'submitted')
                                        <span class="text-xs text-slate-500">Menunggu Koordinator</span>
                                    @elseif($doc->status === 'draft')
                                        <span class="text-xs text-slate-400">Draft Belum Diajukan</span>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif

                                    @if($doc->status === 'approved_cdc' && $doc->introduction_letter_path)
                                        <a href="{{ route('documents.letter.download', $doc) }}"
                                           target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1.5 h-8 px-3 rounded-xl text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/80 transition whitespace-nowrap shrink-0">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                            </svg>
                                            Lihat PDF Surat CDC
                                        </a>
                                    @elseif($doc->status === 'approved_cdc')
                                        <span class="text-[11px] font-semibold text-emerald-700">Surat Permohonan Magang (CDC) Terbit</span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-5 py-3.5 text-right">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    @if($doc->status === 'verified_koordinator' && !$doc->tu_letter_issued_at)
                                        <form action="{{ route('tu.documents.issue-cdc-letter', $doc) }}" method="POST" class="inline-block">
                                            @csrf
                                            <button type="submit"
                                                    class="inline-flex items-center gap-1.5 h-8 px-3 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs transition whitespace-nowrap shrink-0">
                                                Terbitkan Pengantar TU ke CDC
                                            </button>
                                        </form>
                                    @elseif($doc->status === 'submitted')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-100 text-slate-500 whitespace-nowrap">
                                            Menunggu Acc Koordinator
                                        </span>
                                    @elseif($doc->status === 'draft')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-medium bg-slate-100 text-slate-500 whitespace-nowrap">
                                            Draft Mahasiswa
                                        </span>
                                    @elseif($doc->status === 'rejected')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-medium bg-rose-50 text-rose-700 whitespace-nowrap">
                                            Perlu Revisi
                                        </span>
                                    @endif
                                    @if($user)
                                        <a href="{{ route('tu.students.show', $user) }}"
                                           class="inline-flex items-center h-8 px-3 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 transition whitespace-nowrap shrink-0">
                                            Lihat Profil
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-14 px-6 text-center text-slate-500">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="w-10 h-10 mx-auto rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                        </svg>
                                    </div>
                                    <p class="font-semibold text-sm text-slate-800">Tidak ada dokumen ditemukan</p>
                                    <p class="text-xs text-slate-500">Belum ada mahasiswa yang mengunggah berkas sesuai kriteria filter.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($documents->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40">
                {{ $documents->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
