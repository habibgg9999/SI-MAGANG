@extends('layouts.app')

@section('title', 'Usulan Instansi Mitra — SIMAGANG')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900">Usulan Instansi Mitra</h1>
            <p class="text-sm text-slate-500">Daftar instansi/perusahaan yang Anda usulkan untuk ditambahkan ke Radar Kuota.</p>
        </div>
        <a href="{{ route('company-requests.create') }}"
           class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold transition">
            + Usulkan Instansi Baru
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-2xl p-4 bg-emerald-50 border border-emerald-200 text-sm font-semibold text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Nama Instansi</th>
                        <th class="px-5 py-3">Bidang</th>
                        <th class="px-5 py-3">Kota</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($requests as $req)
                        <tr>
                            <td class="px-5 py-3.5 font-bold text-slate-900">{{ $req->name }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $req->field }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $req->city }}</td>
                            <td class="px-5 py-3.5">
                                @if($req->status === 'approved')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">Disetujui</span>
                                @elseif($req->status === 'rejected')
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800">Ditolak</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Menunggu Review</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">{{ $req->reject_reason ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada usulan instansi yang dikirim.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $requests->links() }}
</div>
@endsection
