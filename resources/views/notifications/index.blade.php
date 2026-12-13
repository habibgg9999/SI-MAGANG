@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="min-w-0">
            <span class="text-[11px] font-bold uppercase tracking-[0.08em] text-indigo-600">Aktivitas &amp; Pemberitahuan</span>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 leading-snug mt-1">Pusat Notifikasi</h1>
            <p class="text-sm text-slate-600 leading-relaxed max-w-2xl mt-1">Pembaruan status berkas, plotting Dosen Pembimbing Lapangan (DPL), jadwal sidang, dan undangan kelompok.</p>
        </div>
        @if($unreadCount > 0)
            <form action="{{ route('notifications.read-all') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit"
                        class="inline-flex items-center gap-2 px-4 h-10 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-xs focus:outline-none focus:ring-4 focus:ring-indigo-500/15 transition-all whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Tandai Semua Dibaca (<span class="tabular-nums">{{ $unreadCount }}</span>)</span>
                </button>
            </form>
        @endif
    </div>

    <div class="space-y-3">
        @forelse($notifications as $notif)
            @php
                $isUnread = !$notif->read_at;
                $iconBox = match($notif->type) {
                    'group_invite' => 'bg-indigo-50 text-indigo-600 ring-indigo-600/20',
                    'success'      => 'bg-emerald-50 text-emerald-600 ring-emerald-600/20',
                    'warning'      => 'bg-amber-50 text-amber-600 ring-amber-600/20',
                    'error', 'danger' => 'bg-rose-50 text-rose-600 ring-rose-600/20',
                    default        => 'bg-slate-100 text-slate-600 ring-slate-600/15',
                };
            @endphp
            <div class="bg-white rounded-2xl border p-4 sm:p-5 transition-all shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] {{ $isUnread ? 'border-indigo-200 ring-1 ring-indigo-500/10' : 'border-slate-200/80' }} flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                <div class="flex items-start gap-3.5 flex-1 min-w-0">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center ring-1 ring-inset shrink-0 {{ $iconBox }}">
                        @if($notif->type === 'group_invite')
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                            </svg>
                        @elseif($notif->type === 'success')
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        @elseif(in_array($notif->type, ['warning', 'error', 'danger']))
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        @else
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                        @endif
                    </div>

                    <div class="space-y-1 flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            @if($isUnread)
                                <span class="w-2 h-2 rounded-full bg-indigo-600 shrink-0" title="Belum dibaca"></span>
                            @endif
                            <h3 class="font-semibold text-sm text-slate-900 break-words">{{ $notif->title }}</h3>
                            @if($isUnread)
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 whitespace-nowrap shrink-0">Baru</span>
                            @endif
                        </div>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed break-words">{{ $notif->message }}</p>
                        <p class="text-xs text-slate-400 font-sans tabular-nums">{{ $notif->created_at->diffForHumans() }}</p>
                    </div>
                </div>

                @if($notif->type === 'group_invite' && !$notif->read_at)
                    <div class="flex flex-wrap items-center gap-2 shrink-0 sm:pt-0.5">
                        <form action="{{ route('notifications.accept-invite', $notif) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-semibold text-white shadow-xs transition-colors whitespace-nowrap shrink-0">
                                Setuju &amp; Gabung
                            </button>
                        </form>
                        <form action="{{ route('notifications.decline-invite', $notif) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-rose-600 hover:bg-rose-50 hover:border-rose-200 transition-colors whitespace-nowrap shrink-0">
                                Tolak
                            </button>
                        </form>
                    </div>
                @elseif($notif->action_url || !$notif->read_at)
                    <form action="{{ route('notifications.read', $notif) }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit"
                                class="px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-300 shadow-2xs transition-colors whitespace-nowrap shrink-0">
                            {{ $notif->action_url ? 'Buka' : 'Tandai Dibaca' }}
                        </button>
                    </form>
                @else
                    <span class="px-3 py-1 rounded-full bg-slate-100 text-[11px] font-medium text-slate-500 whitespace-nowrap shrink-0">
                        Dibaca
                    </span>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_8px_20px_-6px_rgba(15,23,42,0.05)] p-12 text-center space-y-2">
                <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                </div>
                <p class="text-sm font-semibold text-slate-700">Belum ada notifikasi.</p>
                <p class="text-xs text-slate-400">Semua pembaruan status pengajuan dan undangan akan tampil di sini.</p>
            </div>
        @endforelse
    </div>

    <div>
        {{ $notifications->links() }}
    </div>
</div>
@endsection
