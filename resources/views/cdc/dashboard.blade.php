@extends('layouts.app')

@section('title', 'Dashboard CDC')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="min-w-0 space-y-1">
            <div class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-wider text-indigo-600">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                </svg>
                <span>Career Development Center (CDC)</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Portal CDC</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Verifikasi berkas masuk dari Admin TU dan penerbitan Surat Permohonan Magang (CDC) ber-QR Code.</p>
        </div>

        @if(($stats['menunggu_tu'] ?? 0) > 0)
            <div class="inline-flex items-center gap-2 px-3.5 h-10 rounded-xl bg-amber-50 border border-amber-200/80 text-xs font-semibold text-amber-800 self-start sm:self-auto whitespace-nowrap shrink-0 tabular-nums">
                <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                <span>{{ $stats['menunggu_tu'] }} Menunggu Surat TU</span>
            </div>
        @endif
    </div>

    {{-- Symmetrical KPI Cards (lg:grid-cols-3 agar teks label tidak tertumpuk ikon di layar 1280px) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 leading-snug break-words">Siap Disetujui CDC</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-indigo-600">{{ $stats['menunggu_cdc'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 leading-snug break-words">Surat Permohonan Terbit</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-emerald-600">{{ $stats['disetujui_cdc'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-5 flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 leading-snug break-words">Total Mahasiswa</p>
                <p class="mt-1.5 text-2xl font-bold tracking-tight font-sans tabular-nums text-slate-900">{{ $stats['total_mahasiswa'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                </svg>
            </div>
        </div>
    </div>

    {{-- Tabel Antrean Dokumen Siap Disetujui CDC --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base font-semibold tracking-normal text-slate-900">Antrean Berkas Masuk CDC</h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold font-sans tabular-nums bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 whitespace-nowrap shrink-0">
                        {{ $stats['menunggu_cdc'] }} siap disetujui &bull; {{ $pendingDocuments->total() }} total masuk
                    </span>
                </div>
                <p class="text-xs text-slate-600 mt-0.5">Berkas sudah diverifikasi Koordinator Magang Program Studi, menunggu Surat Pengantar TU ke CDC dan penerbitan Surat Permohonan Magang (CDC).</p>
            </div>
        </div>

        @if($pendingDocuments->isEmpty())
            <div class="py-14 px-6 text-center space-y-2.5">
                <div class="w-11 h-11 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <p class="text-sm font-semibold text-slate-900">Tidak ada dokumen yang menunggu persetujuan CDC.</p>
                <p class="text-xs text-slate-500">Semua berkas yang masuk telah diproses.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                    <thead class="bg-slate-50/80 border-b border-slate-200/80">
                        <tr>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mahasiswa</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Instansi Tujuan</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Surat TU</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Berkas</th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($pendingDocuments as $doc)
                            @php
                                $targetCompany = $doc->application?->company?->name ?? $doc->student?->currentActiveGroup()?->latestApplication?->company?->name ?? '-';
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition align-top">
                                <td class="px-4 py-3.5 min-w-0 max-w-[200px]">
                                    <p class="font-semibold text-xs sm:text-sm text-slate-900 break-words">{{ $doc->student?->name ?? 'Mahasiswa' }}</p>
                                    <p class="text-[11px] font-mono tabular-nums text-slate-500 mt-0.5">{{ $doc->student?->nim ?? '-' }}</p>
                                    <p class="text-[11px] text-slate-400 truncate">{{ $doc->student?->prodi ?? $doc->student?->email ?? '-' }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-xs font-medium text-slate-800 min-w-[140px] max-w-[220px]">
                                    <span class="line-clamp-2 break-words">{{ $targetCompany }}</span>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if($doc->tu_letter_issued_at && $doc->tu_letter_path)
                                        <a href="{{ route('tu.documents.download-cdc-letter', $doc) }}" target="_blank"
                                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 hover:bg-emerald-100/70 transition whitespace-nowrap shrink-0">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>Surat TU Terbit</span>
                                        </a>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 whitespace-nowrap shrink-0">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                            <span>Menunggu Surat TU</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex gap-1 flex-wrap max-w-[160px]">
                                        @foreach(['proposal_file'=>'Proposal','cv_file'=>'CV','krs_file'=>'KRS','ukt_proof_file'=>'UKT'] as $field=>$label)
                                            @if($doc->$field)
                                                <a href="{{ route('documents.file.download', [$doc, $field]) }}" target="_blank"
                                                   class="inline-flex items-center gap-1 text-[11px] px-2 py-0.5 rounded-lg font-medium text-indigo-700 bg-indigo-50 hover:bg-indigo-100 ring-1 ring-inset ring-indigo-600/15 transition whitespace-nowrap shrink-0">
                                                    {{ $label }}
                                                </a>
                                            @else
                                                <span class="text-[11px] px-2 py-0.5 rounded-lg text-slate-400 bg-slate-100 whitespace-nowrap shrink-0">{{ $label }}</span>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="flex flex-col items-end gap-2">
                                        <div class="inline-flex items-center gap-2">
                                            @if($doc->tu_letter_issued_at !== null)
                                                <form action="{{ route('cdc.issue-letter', $doc) }}" method="POST"
                                                      data-confirm="Luluskan proposal dan terbitkan Surat Permohonan Magang (CDC) ke {{ $targetCompany }} untuk {{ $doc->student?->name ?? 'Mahasiswa' }}?">
                                                    @csrf
                                                    <button type="submit"
                                                            class="inline-flex items-center gap-1.5 px-3 h-9 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition whitespace-nowrap shrink-0">
                                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                                        </svg>
                                                        <span>Lulus &amp; Terbitkan Surat</span>
                                                    </button>
                                                </form>
                                            @else
                                                <button type="button" disabled
                                                        title="Admin Tata Usaha (TU) belum menerbitkan Surat Pengantar TU ke CDC"
                                                        class="inline-flex items-center gap-1.5 px-3 h-9 rounded-xl text-xs font-semibold text-slate-400 bg-slate-100 border border-slate-200 cursor-not-allowed whitespace-nowrap shrink-0">
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                                                    </svg>
                                                    <span>Menunggu Surat TU</span>
                                                </button>
                                            @endif
                                        </div>

                                        @if($doc->tu_letter_issued_at !== null)
                                            {{-- Compact Tolak / Revisi toggle --}}
                                            <details class="w-full max-w-[240px] text-right">
                                                <summary class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 cursor-pointer list-none select-none transition">
                                                    Tolak / Revisi
                                                </summary>
                                                <div class="pt-2 text-left">
                                                    <form action="{{ route('cdc.reject-document', $doc) }}" method="POST"
                                                          class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/80 flex flex-col gap-2">
                                                        @csrf
                                                        <input type="text" name="rejection_note" placeholder="Alasan revisi..." required
                                                               class="w-full px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-xs text-slate-900 placeholder:text-slate-400 focus:border-rose-500 focus:ring-2 focus:ring-rose-500/15 focus:outline-none">
                                                        <button type="submit"
                                                                class="w-full px-3 py-1.5 rounded-lg text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 transition">
                                                            Kirim Permintaan Revisi
                                                        </button>
                                                    </form>
                                                </div>
                                            </details>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($pendingDocuments->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40">{{ $pendingDocuments->links() }}</div>
            @endif
        @endif
    </div>

    {{-- Tabel: Surat Pengantar Sudah Diterbitkan --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-200/80 flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-base font-semibold tracking-normal text-slate-900">Surat Permohonan Magang (CDC) Sudah Diterbitkan</h2>
                <p class="text-xs text-slate-600">Riwayat Surat Permohonan Magang (CDC) resmi yang siap diunduh mahasiswa.</p>
            </div>
        </div>

        @if($approvedDocuments->isEmpty())
            <div class="py-10 text-center text-slate-400 text-sm">Belum ada surat yang diterbitkan.</div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                    <thead class="bg-slate-50/80 border-b border-slate-200/80">
                        <tr>
                            <th class="px-6 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mahasiswa</th>
                            <th class="px-6 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">NIM</th>
                            <th class="px-6 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Tanggal Terbit</th>
                            <th class="px-6 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Unduh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($approvedDocuments as $doc)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-6 py-3.5 font-semibold text-slate-900">{{ $doc->student?->name ?? 'Mahasiswa' }}</td>
                                <td class="px-6 py-3.5 font-mono text-xs tabular-nums text-slate-600">{{ $doc->student?->nim ?? '-' }}</td>
                                <td class="px-6 py-3.5 text-xs tabular-nums text-slate-500">{{ $doc->cdc_verified_at?->format('d M Y') ?? '-' }}</td>
                                <td class="px-6 py-3.5 text-right">
                                    <a href="{{ route('cdc.download-letter', $doc) }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200/80 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                        </svg>
                                        PDF Surat
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($approvedDocuments->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/40">{{ $approvedDocuments->links() }}</div>
            @endif
        @endif
    </div>
</div>
@endsection
