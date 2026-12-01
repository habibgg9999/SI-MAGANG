@extends('layouts.app')
@section('title', 'Dashboard CDC — SIMAGANG')

@section('content')
<div style="background:#F8FAFC; min-height:100vh;" class="px-4 py-8">
<div class="max-w-6xl mx-auto space-y-7">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight" style="color:#4338ca;">Portal CDC</h1>
            <p class="text-sm text-slate-500">Career Development Center — Verifikasi & Penerbitan Surat Pengantar Magang</p>
        </div>
        <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs sm:text-sm font-bold text-white whitespace-nowrap shrink-0"
             style="background:#4338ca;">
            {{ Auth::user()?->name ?? 'Admin CDC' }}
        </div>
    </div>

    {{-- Bento Stats --}}
    <div class="grid grid-cols-3 gap-4">
        <div class="rounded-3xl p-5 shadow-sm text-center" style="background:white; border:1px solid #e2e8f0;">
            <p class="text-3xl font-black" style="color:#4338ca;">{{ $stats['menunggu_cdc'] }}</p>
            <p class="text-xs text-slate-500 mt-1 font-semibold">Menunggu Persetujuan CDC</p>
        </div>
        <div class="rounded-3xl p-5 shadow-sm text-center" style="background:white; border:1px solid #e2e8f0;">
            <p class="text-3xl font-black text-emerald-600">{{ $stats['disetujui_cdc'] }}</p>
            <p class="text-xs text-slate-500 mt-1 font-semibold">Surat Pengantar Diterbitkan</p>
        </div>
        <div class="rounded-3xl p-5 shadow-sm text-center" style="background:white; border:1px solid #e2e8f0;">
            <p class="text-3xl font-black text-blue-600">{{ $stats['total_mahasiswa'] }}</p>
            <p class="text-xs text-slate-500 mt-1 font-semibold">Total Mahasiswa Terdaftar</p>
        </div>
    </div>

    {{-- Tabel: Menunggu Persetujuan CDC --}}
    <div class="rounded-3xl shadow-sm overflow-hidden" style="background:white; border:1px solid #e2e8f0;">
        <div class="px-6 py-5 border-b" style="border-color:#e2e8f0; background:#e2e8f0;">
            <h2 class="font-black text-base" style="color:#4338ca;">
                📋 Dokumen Siap Disetujui CDC
                <span class="ml-2 px-2.5 py-0.5 rounded-full text-xs font-bold text-white"
                      style="background:#4338ca;">{{ $pendingDocuments->total() }}</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">Sudah diverifikasi koordinator, menunggu penerbitan surat pengantar.</p>
        </div>

        @if($pendingDocuments->isEmpty())
            <div class="py-12 text-center text-slate-400">
                <p class="text-3xl mb-2">✅</p>
                <p class="font-semibold">Tidak ada dokumen yang menunggu persetujuan CDC.</p>
            </div>
        @else
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead style="background:#F8FAFC;">
                <tr>
                    @foreach(['Mahasiswa', 'NIM', 'Instansi Tujuan', 'Surat TU → CDC', 'Berkas', 'Aksi'] as $h)
                    <th class="px-5 py-3 text-left text-xs font-extrabold uppercase tracking-widest text-slate-500">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y" style="divide-color:#e2e8f0;">
                @foreach($pendingDocuments as $doc)
                @php
                    $targetCompany = $doc->student->currentActiveGroup()?->latestApplication?->company?->name ?? '-';
                @endphp
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-5 py-4">
                        <p class="font-bold text-slate-900">{{ $doc->student->name }}</p>
                        <p class="text-xs text-slate-400">{{ $doc->student->prodi ?? $doc->student->email }}</p>
                    </td>
                    <td class="px-5 py-4 font-mono text-xs text-slate-700">{{ $doc->student->nim ?? '-' }}</td>
                    <td class="px-5 py-4 text-xs font-semibold text-slate-700">{{ $targetCompany }}</td>
                    <td class="px-5 py-4 whitespace-nowrap">
                        @if($doc->tu_letter_issued_at && $doc->tu_letter_path)
                            <a href="{{ route('tu.documents.download-cdc-letter', $doc) }}" target="_blank"
                               class="px-2.5 py-1 rounded-full text-xs font-bold text-emerald-700 hover:underline inline-block whitespace-nowrap" style="background:#D1FAE5;">
                                Surat TU Terbit
                            </a>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold text-amber-700 inline-block whitespace-nowrap" style="background:#FEF3C7;">
                                Menunggu Surat TU
                            </span>
                        @endif
                    </td>
                    <td class="px-5 py-4">
                        <div class="flex gap-1.5 flex-wrap min-w-[140px]">
                            @foreach(['proposal_file'=>'Proposal','cv_file'=>'CV','krs_file'=>'KRS','ukt_proof_file'=>'UKT'] as $field=>$label)
                                @if($doc->$field)
                                    <a href="{{ route('documents.file.download', [$doc, $field]) }}" target="_blank"
                                       class="text-xs px-2.5 py-0.5 rounded-full font-semibold underline bg-indigo-50 whitespace-nowrap"
                                       style="color:#4338ca;">{{ $label }}</a>
                                @else
                                    <span class="text-xs px-2 py-0.5 rounded-full text-slate-400 bg-slate-100 whitespace-nowrap">{{ $label }}</span>
                                @endif
                            @endforeach
                        </div>
                    </td>
                    <td class="px-5 py-4 space-y-2 whitespace-nowrap">
                        <form action="{{ route('cdc.issue-letter', $doc) }}" method="POST"
                              onsubmit="return confirm('Luluskan proposal dan terbitkan Surat Permohonan Magang ke {{ $targetCompany }} untuk {{ $doc->student->name }}?')">
                            @csrf
                            <button type="submit"
                                    class="px-4 py-1.5 rounded-full text-xs font-extrabold text-white shadow whitespace-nowrap"
                                    style="background:#4338ca;">
                                Lulus &amp; Terbitkan Surat
                            </button>
                        </form>
                        <form action="{{ route('cdc.reject-document', $doc) }}" method="POST" class="flex items-center gap-1.5">
                            @csrf
                            <input type="text" name="rejection_note" placeholder="Alasan revisi..." required
                                   class="px-2.5 py-1 rounded-lg border border-slate-200 text-xs w-36 focus:outline-none">
                            <button type="submit"
                                    class="px-3 py-1 rounded-lg text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 whitespace-nowrap">
                                Tolak / Revisi
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        <div class="px-6 py-4">{{ $pendingDocuments->links() }}</div>
        @endif
    </div>

    {{-- Tabel: Sudah Disetujui --}}
    <div class="rounded-3xl shadow-sm overflow-hidden" style="background:white; border:1px solid #e2e8f0;">
        <div class="px-6 py-5 border-b" style="border-color:#e2e8f0;">
            <h2 class="font-black text-base" style="color:#4338ca;">✅ Surat Pengantar Sudah Diterbitkan</h2>
        </div>
        @if($approvedDocuments->isEmpty())
            <div class="py-8 text-center text-slate-400 text-sm">Belum ada surat yang diterbitkan.</div>
        @else
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead style="background:#F8FAFC;">
                <tr>
                    @foreach(['Mahasiswa', 'NIM', 'Tanggal Terbit', 'Unduh'] as $h)
                    <th class="px-5 py-3 text-left text-xs font-extrabold uppercase tracking-widest text-slate-500">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y" style="divide-color:#e2e8f0;">
                @foreach($approvedDocuments as $doc)
                <tr class="hover:bg-slate-50">
                    <td class="px-5 py-3 font-semibold text-slate-900">{{ $doc->student->name }}</td>
                    <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $doc->student->nim ?? '-' }}</td>
                    <td class="px-5 py-3 text-xs text-slate-500">{{ $doc->cdc_verified_at?->format('d M Y') ?? '-' }}</td>
                    <td class="px-5 py-3">
                        <a href="{{ route('cdc.download-letter', $doc) }}"
                           class="text-xs font-bold underline" style="color:#4338ca;">⬇️ PDF</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>
        <div class="px-6 py-4">{{ $approvedDocuments->links() }}</div>
        @endif
    </div>

</div>
</div>
@endsection
