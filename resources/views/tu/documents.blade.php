@extends('layouts.app')
@section('title', 'Arsip Dokumen Mahasiswa – Tata Usaha')

@section('content')
<div style="background:#F8FAFC; min-height:100vh;" class="px-4 py-8">
<div class="max-w-7xl mx-auto space-y-7">

    {{-- Breadcrumb & Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('tu.dashboard') }}" class="hover:underline" style="color:#4338ca;">Portal TU</a>
                <span>›</span>
                <span class="font-bold text-slate-700">Arsip Dokumen Mahasiswa</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight" style="color:#4338ca;">Arsip Berkas Awal Magang</h1>
            <p class="text-sm text-slate-500 mt-0.5">Monitoring berkas KRS, CV, Proposal, dan Bukti UKT seluruh mahasiswa</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('tu.dashboard') }}"
               class="px-4 py-2 rounded-full text-xs font-bold transition hover:bg-slate-200"
               style="background:#e2e8f0; color:#4338ca;">
                ← Kembali ke Dashboard TU
            </a>
        </div>
    </div>

    {{-- Filter & Search Card --}}
    <div class="rounded-3xl p-6 shadow-sm" style="background:white; border:1px solid #e2e8f0;">
        <form method="GET" action="{{ route('tu.documents') }}" class="flex flex-wrap gap-4 items-end">
            {{-- Search input --}}
            <div class="flex-1 min-w-[220px]">
                <label class="block text-xs font-bold text-slate-600 mb-1.5 uppercase tracking-wider">Cari Mahasiswa / NIM</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Ketik nama atau NIM mahasiswa..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-2xl text-sm border focus:ring-2 focus:outline-none"
                           style="border-color:#D0E0D4; background:#F8FAFC;">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
            </div>

            {{-- Status dropdown --}}
            <div class="w-full sm:w-56">
                <label class="block text-xs font-bold text-slate-600 mb-1.5 uppercase tracking-wider">Status Dokumen</label>
                <select name="status"
                        class="w-full px-4 py-2.5 rounded-2xl text-sm border focus:ring-2 focus:outline-none"
                        style="border-color:#D0E0D4; background:#F8FAFC;">
                    <option value="">Semua Status</option>
                    @foreach($docStatuses as $key => $label)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Action buttons --}}
            <div class="flex gap-2">
                <button type="submit"
                        class="px-5 py-2.5 rounded-full text-xs font-bold text-white transition hover:opacity-90"
                        style="background:#4338ca;">
                    Terapkan Filter
                </button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('tu.documents') }}"
                       class="px-4 py-2.5 rounded-full text-xs font-bold text-slate-600 hover:bg-slate-100 border border-slate-200">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Berkas Dokumen --}}
    <div class="rounded-3xl shadow-sm overflow-hidden" style="background:white; border:1px solid #e2e8f0;">
        <div class="px-6 py-4 flex items-center justify-between border-b" style="border-color:#e2e8f0;">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full" style="background:#4338ca;"></span>
                <h3 class="text-sm font-bold text-slate-800">Daftar Dokumen Mahasiswa</h3>
            </div>
            <span class="text-xs font-bold text-slate-500">
                Total: {{ $documents->total() }} Berkas
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="text-xs uppercase tracking-wider font-bold text-slate-500 border-b"
                        style="background:#F8FAFC; border-color:#e2e8f0;">
                        <th class="py-3.5 px-6">Mahasiswa</th>
                        <th class="py-3.5 px-4 text-center">KRS</th>
                        <th class="py-3.5 px-4 text-center">CV</th>
                        <th class="py-3.5 px-4 text-center">Proposal</th>
                        <th class="py-3.5 px-4 text-center">Bukti UKT</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">Surat Pengantar</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y" style="border-color:#e2e8f0;">
                    @forelse($documents as $doc)
                        @php
                            $user = $doc->user;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            {{-- Info Mahasiswa --}}
                            <td class="py-4 px-6">
                                <div class="font-bold text-slate-900">{{ $user?->name ?? 'Mahasiswa Dihapus' }}</div>
                                <div class="text-xs text-slate-500">NIM: {{ $user?->nim ?? '-' }} • {{ $user?->prodi ?? 'Prodi TI' }}</div>
                            </td>

                            {{-- File KRS --}}
                            <td class="py-4 px-4 text-center">
                                @if($doc->krs_file)
                                    <a href="{{ route('documents.file.download', [$doc, 'krs_file']) }}" target="_blank"
                                       class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 transition">
                                        📄 KRS
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>

                            {{-- File CV --}}
                            <td class="py-4 px-4 text-center">
                                @if($doc->cv_file)
                                    <a href="{{ route('documents.file.download', [$doc, 'cv_file']) }}" target="_blank"
                                       class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 transition">
                                        📄 CV
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>

                            {{-- File Proposal --}}
                            <td class="py-4 px-4 text-center">
                                @if($doc->proposal_file)
                                    <a href="{{ route('documents.file.download', [$doc, 'proposal_file']) }}" target="_blank"
                                       class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-bold text-purple-700 bg-purple-50 hover:bg-purple-100 transition">
                                        📄 Prop
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>

                            {{-- File UKT --}}
                            <td class="py-4 px-4 text-center">
                                @if($doc->ukt_proof_file)
                                    <a href="{{ route('documents.file.download', [$doc, 'ukt_proof_file']) }}" target="_blank"
                                       class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-bold text-amber-700 bg-amber-50 hover:bg-amber-100 transition">
                                        📄 UKT
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>

                            {{-- Status Dokumen --}}
                            <td class="py-4 px-4">
                                @php
                                    $statusBadge = match($doc->status) {
                                        'draft' => ['bg' => 'bg-slate-100', 'text' => 'text-slate-700', 'label' => 'Draft'],
                                        'submitted' => ['bg' => 'bg-amber-100', 'text' => 'text-amber-800', 'label' => 'Menunggu Koordinator'],
                                        'verified_koordinator' => $doc->tu_letter_issued_at
                                            ? ['bg' => 'bg-indigo-100', 'text' => 'text-indigo-800', 'label' => 'Surat TU → CDC Terbit']
                                            : ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'label' => 'Siap Surat TU → CDC'],
                                        'approved_cdc' => ['bg' => 'bg-emerald-100', 'text' => 'text-emerald-800', 'label' => 'Surat CDC Terbit'],
                                        'rejected' => ['bg' => 'bg-rose-100', 'text' => 'text-rose-800', 'label' => 'Perlu Revisi'],
                                        default => ['bg' => 'bg-slate-100', 'text' => 'text-slate-600', 'label' => $doc->status],
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold whitespace-nowrap {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }}">
                                    {{ $statusBadge['label'] }}
                                </span>
                            </td>

                            {{-- Surat Pengantar TU ke CDC & CDC --}}
                            <td class="py-4 px-4 space-y-1 whitespace-nowrap">
                                @if($doc->tu_letter_issued_at && $doc->tu_letter_path)
                                    <a href="{{ route('tu.documents.download-cdc-letter', $doc) }}"
                                       class="inline-flex items-center gap-1 text-xs font-bold text-indigo-700 hover:underline">
                                        ⬇️ Pengantar TU → CDC
                                    </a>
                                @elseif($doc->status === 'verified_koordinator')
                                    <span class="text-xs font-semibold text-amber-600">Siap Dibuat TU</span>
                                @else
                                    <span class="text-xs text-slate-400">Menunggu Koordinator</span>
                                @endif
                                @if($doc->status === 'approved_cdc')
                                    <div class="text-[11px] font-bold text-emerald-700">✓ Surat Permohonan CDC Terbit</div>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td class="py-4 px-4 text-right space-x-2 whitespace-nowrap">
                                @if($doc->status === 'verified_koordinator' && !$doc->tu_letter_issued_at)
                                    <form action="{{ route('tu.documents.issue-cdc-letter', $doc) }}" method="POST" class="inline-block">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold text-white transition hover:opacity-90"
                                                style="background:#4338ca;">
                                            Buat Surat Pengantar ke CDC
                                        </button>
                                    </form>
                                @endif
                                @if($user)
                                    <a href="{{ route('tu.students.show', $user) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold transition hover:opacity-90"
                                       style="background:#e2e8f0; color:#4338ca;">
                                        Lihat Profil
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="text-3xl">📭</div>
                                    <p class="font-bold text-slate-700">Tidak ada dokumen ditemukan</p>
                                    <p class="text-xs text-slate-400">Belum ada mahasiswa yang mengunggah berkas sesuai kriteria filter.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($documents->hasPages())
            <div class="px-6 py-4 border-t" style="border-color:#e2e8f0;">
                {{ $documents->links() }}
            </div>
        @endif
    </div>

</div>
</div>
@endsection
