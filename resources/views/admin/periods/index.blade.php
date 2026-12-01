@extends('layouts.app')

@section('title', 'Periode Magang — Admin SIMAGANG')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-black text-slate-900">Manajemen Periode Magang</h1>
        <p class="text-sm text-slate-500">Atur jadwal pendaftaran magang serta syarat minimal SKS dan semester.</p>
    </div>

    @if(session('success'))
        <div class="rounded-2xl p-4 bg-emerald-50 border border-emerald-200 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-2xl p-4 bg-rose-50 border border-rose-200 text-sm font-semibold text-rose-800">{{ session('error') }}</div>
    @endif

    <form action="{{ route('admin.periods.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4 shadow-sm">
        @csrf
        <h2 class="font-bold text-slate-900">Tambah Periode Baru</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <input type="text" name="name" placeholder="Nama Periode (mis. Gasal 2026/2027)" required class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            <input type="date" name="registration_start" required class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
            <input type="date" name="registration_end" required class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-center">
            <input type="number" name="min_sks" value="80" min="0" max="160" required class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm" placeholder="Min SKS">
            <input type="number" name="min_semester" value="5" min="1" max="14" required class="px-3.5 py-2 rounded-xl border border-slate-300 text-sm" placeholder="Min Semester">
            <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700">
                <input type="checkbox" name="is_active" value="1" class="rounded"> Jadikan Periode Aktif
            </label>
        </div>
        <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold">Simpan Periode</button>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Periode</th>
                    <th class="px-4 py-3">Pendaftaran</th>
                    <th class="px-4 py-3">Syarat</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($periods as $p)
                    <tr>
                        <td class="px-4 py-3 font-bold text-slate-900">{{ $p->name }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $p->registration_start->format('d M Y') }} - {{ $p->registration_end->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">Min {{ $p->min_sks }} SKS / Sem {{ $p->min_semester }}</td>
                        <td class="px-4 py-3">
                            @if($p->is_active)
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Aktif</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 flex gap-2">
                            @if(!$p->is_active)
                                <form action="{{ route('admin.periods.activate', $p) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-3 py-1 rounded-lg bg-emerald-600 text-white text-xs font-bold">Aktifkan</button>
                                </form>
                                <form action="{{ route('admin.periods.destroy', $p) }}" method="POST">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="px-3 py-1 rounded-lg bg-rose-600 text-white text-xs font-bold">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada periode magang.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
