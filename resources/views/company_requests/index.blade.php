@extends('layouts.app')

@section('title', 'Usulan Instansi Mitra')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-indigo-600">Ekspansi Mitra</span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">Usulan Instansi Mitra</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">Daftar instansi atau perusahaan yang Anda usulkan kepada Koordinator Magang Program Studi untuk ditambahkan ke Radar Kuota.</p>
        </div>
        <a href="{{ route('company-requests.create') }}"
           class="inline-flex items-center justify-center gap-2 px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all whitespace-nowrap shrink-0">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Usulkan Instansi Baru</span>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)]">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-200/80">
                    <tr>
                        <th class="px-5 py-3.5">Nama Instansi</th>
                        <th class="px-5 py-3.5">Bidang &amp; Sistem</th>
                        <th class="px-5 py-3.5">Kota</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Lampiran &amp; Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($requests as $req)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="px-5 py-4 min-w-0">
                                <p class="font-semibold text-slate-900 break-words">{{ $req->name }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    {{ $req->legal_type ? $req->legal_type . ' • ' : '' }}{{ ucfirst($req->type ?? 'swasta') }}
                                    &bull; Kuota: <span class="font-sans font-semibold tabular-nums text-slate-700">{{ $req->quota_estimate ?? 2 }}</span>
                                </p>
                            </td>
                            <td class="px-5 py-4 text-slate-600 text-xs min-w-0">
                                <p class="font-medium text-slate-800 break-words">{{ $req->field ?? '-' }}</p>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-md bg-slate-100 text-[11px] font-semibold uppercase text-slate-600 ring-1 ring-inset ring-slate-200 whitespace-nowrap">
                                    {{ $req->work_system ?? 'onsite' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-slate-600 text-xs font-medium">{{ $req->city ?? '-' }}</td>
                            <td class="px-5 py-4">
                                @if($req->status === 'approved')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 whitespace-nowrap shrink-0">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        <span>Disetujui</span>
                                    </span>
                                @elseif($req->status === 'rejected')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20 whitespace-nowrap shrink-0">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        <span>Ditolak</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20 whitespace-nowrap shrink-0">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        <span>Menunggu Review</span>
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-500 space-y-1">
                                @if($req->offer_letter_file)
                                    <a href="{{ route('company-requests.offer-letter', $req) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-semibold text-indigo-600 hover:text-indigo-700 whitespace-nowrap">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        <span>Unduh Surat Penawaran</span>
                                    </a>
                                @endif
                                @if($req->reject_reason)
                                    <p class="text-rose-600">{{ $req->reject_reason }}</p>
                                @elseif(!$req->offer_letter_file)
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-xs text-slate-400">
                                Belum ada usulan instansi yang dikirim.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        {{ $requests->links() }}
    </div>
</div>
@endsection
