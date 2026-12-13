@extends('layouts.app')

@section('title', 'Analisis Instansi — Kaprodi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1.5 min-w-0">
            <a href="{{ route('kaprodi.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-indigo-600 transition-colors print:hidden">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Kembali ke Dashboard
            </a>
            <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600">Ketua Program Studi (Kaprodi)</p>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug">Analisis Instansi Mitra</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl">Distribusi penempatan mahasiswa dan kualitas rata-rata penilaian akhir per instansi.</p>
        </div>

        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-2 h-10 px-4 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-xs self-start sm:self-auto whitespace-nowrap shrink-0 print:hidden">
            <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
            </svg>
            Cetak Ringkasan
        </button>
    </div>

    {{-- Top 5 Comparison Cards --}}
    <div class="grid md:grid-cols-2 gap-6">
        {{-- Top 5 by Kuantitas --}}
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 space-y-4">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <h2 class="text-base font-semibold tracking-normal text-slate-900">Top 5 &mdash; Terbanyak Mahasiswa</h2>
            </div>

            @forelse($top5Quantity as $item)
                @php $maxQ = $top5Quantity->first()['mahasiswa'] ?: 1; @endphp
                <div class="space-y-1.5">
                    <div class="flex justify-between gap-3 text-xs">
                        <span class="font-medium text-slate-700 line-clamp-1 min-w-0">{{ $item['company']->name }}</span>
                        <span class="font-semibold font-sans tabular-nums text-indigo-600 whitespace-nowrap shrink-0">{{ $item['mahasiswa'] }} mhs</span>
                    </div>
                    <div class="h-2.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full rounded-full bg-indigo-600" style="width: {{ round(($item['mahasiswa'] / $maxQ) * 100) }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-400 py-6 text-center">Tidak ada data</p>
            @endforelse
        </div>

        {{-- Top 5 by Kualitas --}}
        <div class="min-w-0 bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6 space-y-4">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                    </svg>
                </div>
                <h2 class="text-base font-semibold tracking-normal text-slate-900">Top 5 &mdash; Nilai Rata-rata Tertinggi</h2>
            </div>

            @forelse($top5Quality as $item)
                @php $maxN = $top5Quality->first()['avg_nilai'] ?: 100; @endphp
                <div class="space-y-1.5">
                    <div class="flex justify-between gap-3 text-xs">
                        <span class="font-medium text-slate-700 line-clamp-1 min-w-0">{{ $item['company']->name }}</span>
                        <span class="font-semibold font-sans tabular-nums text-emerald-600 whitespace-nowrap shrink-0">{{ number_format($item['avg_nilai'], 2) }}</span>
                    </div>
                    <div class="h-2.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full rounded-full bg-emerald-600" style="width: {{ round(($item['avg_nilai'] / $maxN) * 100) }}%"></div>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-400 py-6 text-center">Belum ada data nilai</p>
            @endforelse
        </div>
    </div>

    {{-- Distribusi Bidang --}}
    @if($fieldDistribution->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-6">
            <h2 class="text-base font-semibold tracking-normal text-slate-900 mb-3">Distribusi Bidang Instansi</h2>
            <div class="flex flex-wrap gap-2">
                @foreach($fieldDistribution as $field => $count)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 whitespace-nowrap shrink-0">
                        <span>{{ $field ?: 'Tidak Tercantum' }}</span>
                        <span class="font-bold font-sans tabular-nums">{{ $count }}</span>
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Main Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] overflow-hidden print:shadow-none print:border-slate-300">
        @if($companies->isEmpty())
            <div class="py-16 px-6 text-center text-slate-500">
                <p class="text-base font-medium">Belum ada instansi mitra</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                    <thead class="bg-slate-50/80 border-b border-slate-200/80">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Nama Instansi</th>
                            <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Kota</th>
                            <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Tipe</th>
                            <th class="px-5 py-3.5 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">Bidang</th>
                            <th class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mahasiswa</th>
                            <th class="px-5 py-3.5 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Rata-rata Nilai</th>
                            <th class="px-5 py-3.5 text-center text-[11px] font-semibold uppercase tracking-wider text-slate-500">Kualitas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($companies as $item)
                            @php
                                $qualityMap = [
                                    'Excellent'      => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
                                    'Good'           => 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20',
                                    'Fair'           => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
                                    'Belum Ada Data' => 'bg-slate-100 text-slate-500',
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-5 py-3.5 min-w-0 max-w-xs">
                                    <p class="font-semibold text-slate-900 break-words">{{ $item['company']->name }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5 break-words">{{ $item['company']->address ?? '-' }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $item['company']->city ?? '-' }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 whitespace-nowrap shrink-0">
                                        {{ $item['company']->type ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600 max-w-[12rem] truncate">{{ $item['company']->field ?? '-' }}</td>
                                <td class="px-5 py-3.5 text-right font-semibold font-sans tabular-nums text-indigo-600">{{ $item['mahasiswa'] }}</td>
                                <td class="px-5 py-3.5 text-right font-semibold font-sans tabular-nums text-slate-700">
                                    {{ $item['avg_nilai'] !== null ? number_format($item['avg_nilai'], 2) : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap shrink-0 {{ $qualityMap[$item['quality']] ?? 'bg-slate-100 text-slate-500' }}">
                                        {{ $item['quality'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
