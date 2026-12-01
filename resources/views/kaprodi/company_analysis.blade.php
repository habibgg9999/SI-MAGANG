@extends('layouts.app')

@section('title', 'Analisis Instansi — Kaprodi')

@section('content')
<div class="min-h-screen" style="background-color: #F8FAFC;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        {{-- Header --}}
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-1">
                <a href="{{ route('kaprodi.dashboard') }}" class="text-sm font-medium hover:underline" style="color: #4338ca;">
                    ← Dashboard
                </a>
            </div>
            <h1 class="text-2xl font-bold" style="color: #4338ca;">Analisis Instansi Mitra</h1>
            <p class="text-sm text-gray-500 mt-0.5">Distribusi mahasiswa & kualitas penilaian per instansi</p>
        </div>

        {{-- Top 5 Strips --}}
        <div class="grid md:grid-cols-2 gap-6 mb-8">

            {{-- Top 5 by Kuantitas --}}
            <div class="bg-white rounded-3xl p-6 shadow-sm">
                <h2 class="text-base font-bold mb-4" style="color: #4338ca;">
                    🏆 Top 5 — Terbanyak Mahasiswa
                </h2>
                @forelse($top5Quantity as $i => $item)
                @php $maxQ = $top5Quantity->first()['mahasiswa'] ?: 1; @endphp
                <div class="mb-3">
                    <div class="flex justify-between text-xs text-gray-600 mb-1">
                        <span class="font-medium">{{ $item['company']->name }}</span>
                        <span class="font-bold" style="color: #4338ca;">{{ $item['mahasiswa'] }} mhs</span>
                    </div>
                    <div class="h-5 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full rounded-full flex items-center pl-2 text-xs text-white font-semibold"
                             style="width: {{ round(($item['mahasiswa']/$maxQ)*100) }}%; background-color: #4338ca; min-width: 2rem;">
                        </div>
                    </div>
                </div>
                @empty
                <p class="text-sm text-gray-400 py-4 text-center">Tidak ada data</p>
                @endforelse
            </div>

            {{-- Top 5 by Kualitas --}}
            <div class="bg-white rounded-3xl p-6 shadow-sm">
                <h2 class="text-base font-bold mb-4" style="color: #4338ca;">
                    ⭐ Top 5 — Nilai Rata-rata Tertinggi
                </h2>
                @forelse($top5Quality as $i => $item)
                @php $maxN = $top5Quality->first()['avg_nilai'] ?: 100; @endphp
                <div class="mb-3">
                    <div class="flex justify-between text-xs text-gray-600 mb-1">
                        <span class="font-medium">{{ $item['company']->name }}</span>
                        <span class="font-bold text-emerald-700">{{ number_format($item['avg_nilai'], 2) }}</span>
                    </div>
                    <div class="h-5 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full rounded-full"
                             style="width: {{ round(($item['avg_nilai']/$maxN)*100) }}%; background-color: #059669;"></div>
                    </div>
                </div>
                @empty
                <p class="text-sm text-gray-400 py-4 text-center">Belum ada data nilai</p>
                @endforelse
            </div>
        </div>

        {{-- Distribusi Bidang --}}
        @if($fieldDistribution->isNotEmpty())
        <div class="bg-white rounded-3xl p-6 shadow-sm mb-8">
            <h2 class="text-base font-bold mb-4" style="color: #4338ca;">Distribusi Bidang Instansi</h2>
            <div class="flex flex-wrap gap-2">
                @foreach($fieldDistribution as $field => $count)
                <span class="px-3 py-1.5 rounded-full text-xs font-semibold"
                      style="background-color: #e2e8f0; color: #4338ca;">
                    {{ $field ?: 'Tidak Tercantum' }}
                    <span class="ml-1 font-bold">{{ $count }}</span>
                </span>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Main Table --}}
        <div class="bg-white rounded-3xl shadow-sm overflow-hidden">
            @if($companies->isEmpty())
                <div class="py-16 text-center text-gray-400">
                    <svg class="w-14 h-14 mx-auto mb-4 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <p class="text-base font-medium">Belum ada instansi mitra</p>
                </div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead style="background-color: #e2e8f0;">
                        <tr>
                            @foreach(['Nama Instansi','Kota','Tipe','Bidang','Mahasiswa','Avg Nilai','Kualitas'] as $col)
                            <th class="px-4 py-3 text-left text-xs font-semibold whitespace-nowrap"
                                style="color: #4338ca;">{{ $col }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($companies as $item)
                        @php
                            $qualityMap = [
                                'Excellent'     => 'bg-emerald-100 text-emerald-800',
                                'Good'          => 'bg-blue-100 text-blue-800',
                                'Fair'          => 'bg-amber-100 text-amber-800',
                                'Belum Ada Data'=> 'bg-gray-100 text-gray-500',
                            ];
                        @endphp
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ $item['company']->name }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $item['company']->address ?? '—' }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ $item['company']->city ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="text-xs px-2 py-1 rounded-full font-medium"
                                      style="background-color: #e2e8f0; color: #4338ca;">
                                    {{ $item['company']->type ?? '—' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-600 max-w-[12rem] truncate">
                                {{ $item['company']->field ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-center font-bold" style="color: #4338ca;">
                                {{ $item['mahasiswa'] }}
                            </td>
                            <td class="px-4 py-3 text-center font-semibold text-gray-700">
                                {{ $item['avg_nilai'] ? number_format($item['avg_nilai'], 2) : '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $qualityMap[$item['quality']] ?? 'bg-gray-100 text-gray-500' }}">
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
</div>
@endsection
