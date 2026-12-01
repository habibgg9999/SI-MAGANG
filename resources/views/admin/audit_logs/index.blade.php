@extends('layouts.app')

@section('title', 'Audit Log Admin — SIMAGANG')

@section('content')
<div class="px-6 sm:px-8 pt-6 pb-12 space-y-6 max-w-7xl">
    <div>
        <span class="text-[11px] font-extrabold uppercase tracking-wider text-indigo-600">Keamanan & Kepatuhan</span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Audit Log Aktivitas Admin</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Catatan perubahan data pengguna, reset password, periode magang, dan pembatalan penempatan.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Aktor</th>
                        <th class="px-4 py-3">Aksi</th>
                        <th class="px-4 py-3">Deskripsi</th>
                        <th class="px-4 py-3">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 text-xs font-bold text-slate-800">{{ $log->actor?->name ?? 'System' }}</td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700">{{ $log->action }}</span></td>
                            <td class="px-4 py-3 text-xs text-slate-700">{{ $log->description }}</td>
                            <td class="px-4 py-3 text-xs font-mono text-slate-400">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada catatan aktivitas admin.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $logs->links() }}
</div>
@endsection
