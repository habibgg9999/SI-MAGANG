@extends('layouts.app')
@section('title', 'Daftar Mahasiswa – TU SIMAGANG')

@section('content')
<div style="background:#F8FAFC; min-height:100vh;" class="px-4 py-8">
<div class="max-w-7xl mx-auto space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight" style="color:#4338ca;">👥 Daftar Mahasiswa</h1>
            <p class="text-sm text-slate-500 mt-0.5">Total <span class="font-bold">{{ $students->total() }}</span> mahasiswa terdaftar</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('tu.dashboard') }}"
               class="px-4 py-2 rounded-full text-sm font-bold border transition hover:opacity-80"
               style="border-color:#4338ca; color:#4338ca;">← Dashboard</a>
            <a href="{{ route('tu.students.export-csv') }}"
               class="px-4 py-2 rounded-full text-sm font-bold text-white transition hover:opacity-90"
               style="background:#4338ca;">⬇️ Export CSV</a>
        </div>
    </div>

    {{-- Search & Filter --}}
    <div class="rounded-3xl p-5 shadow-sm" style="background:white; border:1px solid #e2e8f0;">
        <form method="GET" action="{{ route('tu.students') }}" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-48">
                <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-widest">Cari Nama / NIM</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Ketik nama atau NIM..."
                       class="w-full px-4 py-2 rounded-2xl border text-sm focus:outline-none focus:ring-2"
                       style="border-color:#e2e8f0; focus:ring-color:#4338ca;">
            </div>
            <div class="min-w-48">
                <label class="block text-xs font-bold text-slate-500 mb-1 uppercase tracking-widest">Status Dokumen</label>
                <select name="doc_status"
                        class="w-full px-4 py-2 rounded-2xl border text-sm focus:outline-none"
                        style="border-color:#e2e8f0;">
                    <option value="">Semua Status</option>
                    @foreach($docStatuses as $val => $label)
                        <option value="{{ $val }}" {{ request('doc_status') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit"
                    class="px-5 py-2 rounded-full text-sm font-bold text-white transition hover:opacity-90"
                    style="background:#4338ca;">🔍 Cari</button>
            @if(request('search') || request('doc_status'))
            <a href="{{ route('tu.students') }}"
               class="px-5 py-2 rounded-full text-sm font-bold border transition hover:opacity-80"
               style="border-color:#4338ca; color:#4338ca;">✕ Reset</a>
            @endif
        </form>
    </div>

    {{-- Table --}}
    <div class="rounded-3xl shadow-sm overflow-hidden" style="background:white; border:1px solid #e2e8f0;">
        @if($students->isEmpty())
            <div class="py-20 text-center text-slate-400">
                <div class="text-6xl mb-4">🔍</div>
                <p class="font-bold text-lg text-slate-500">Tidak ada mahasiswa ditemukan</p>
                <p class="text-sm mt-1">Coba ubah kata kunci pencarian atau filter.</p>
            </div>
        @else
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead style="background:#e2e8f0;">
                <tr>
                    @foreach(['No', 'Mahasiswa', 'NIM', 'Prodi / Angkatan', 'Status Dokumen', 'Instansi Magang', 'Aksi'] as $h)
                    <th class="px-5 py-3 text-left text-xs font-extrabold uppercase tracking-widest text-slate-600">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($students as $i => $student)
                @php
                    $doc = $student->initialDocument;
                    $group = $student->activeGroups->first();
                    $app = $group?->latestApplication;
                @endphp
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-5 py-4 text-xs text-slate-400 font-mono">{{ $students->firstItem() + $i }}</td>
                    <td class="px-5 py-4">
                        <p class="font-bold text-slate-900">{{ $student->name }}</p>
                        <p class="text-xs text-slate-400">{{ $student->email }}</p>
                    </td>
                    <td class="px-5 py-4 font-mono text-xs text-slate-700">{{ $student->nim ?? '-' }}</td>
                    <td class="px-5 py-4">
                        <p class="text-xs text-slate-700 font-semibold">{{ $student->prodi ?? '-' }}</p>
                        <p class="text-xs text-slate-400">{{ $student->angkatan ?? '-' }} / Sem {{ $student->semester ?? '-' }}</p>
                    </td>
                    <td class="px-5 py-4">
                        @if($doc)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $doc->status_badge_class }}">
                                {{ $doc->status_label }}
                            </span>
                        @else
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-400">
                                Belum Upload
                            </span>
                        @endif
                    </td>
                    <td class="px-5 py-4 text-xs">
                        @if($app?->company)
                            <p class="font-semibold text-slate-700">{{ $app->company->name }}</p>
                            @php
                                $appBadge = match($app->status ?? '') {
                                    'menunggu'   => 'bg-amber-100 text-amber-700',
                                    'diterima'   => 'bg-emerald-100 text-emerald-700',
                                    'ditolak'    => 'bg-rose-100 text-rose-700',
                                    default      => 'bg-slate-100 text-slate-500',
                                };
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold {{ $appBadge }}">
                                {{ ucfirst($app->status) }}
                            </span>
                        @else
                            <span class="text-slate-400">Belum Mendaftar</span>
                        @endif
                    </td>
                    <td class="px-5 py-4">
                        <a href="{{ route('tu.students.show', $student) }}"
                           class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold text-white transition hover:opacity-80"
                           style="background:#4338ca;">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            Detail
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div>

        {{-- Pagination --}}
        <div class="px-5 py-4 border-t" style="border-color:#e2e8f0;">
            {{ $students->links() }}
        </div>
        @endif
    </div>

</div>
</div>
@endsection
