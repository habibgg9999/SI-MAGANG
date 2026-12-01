@extends('layouts.app')

@section('title', 'Notifikasi — SIMAGANG')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-black text-slate-900">Pusat Notifikasi</h1>
            <p class="text-sm text-slate-500">Pembaruan status berkas, plotting DPL, jadwal sidang, dan informasi magang.</p>
        </div>
        @if($unreadCount > 0)
            <form action="{{ route('notifications.read-all') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800">
                    Tandai Semua Dibaca
                </button>
            </form>
        @endif
    </div>

    <div class="space-y-3">
        @forelse($notifications as $notif)
            <div class="p-4 rounded-2xl border {{ $notif->read_at ? 'bg-white border-slate-200' : 'bg-blue-50/60 border-blue-200' }} flex items-start justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        @if(!$notif->read_at)
                            <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        @endif
                        <h3 class="font-bold text-sm text-slate-900">{{ $notif->title }}</h3>
                    </div>
                    <p class="text-xs text-slate-600">{{ $notif->message }}</p>
                    <p class="text-[11px] text-slate-400">{{ $notif->created_at->diffForHumans() }}</p>
                </div>
                @if($notif->type === 'group_invite' && !$notif->read_at)
                    <div class="flex items-center gap-2 shrink-0">
                        <form action="{{ route('notifications.accept-invite', $notif) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#4338ca] hover:bg-[#3730a3] text-xs font-bold text-white transition-colors">
                                Setuju & Gabung
                            </button>
                        </form>
                        <form action="{{ route('notifications.decline-invite', $notif) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition-colors">
                                Tolak
                            </button>
                        </form>
                    </div>
                @else
                    <form action="{{ route('notifications.read', $notif) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            {{ $notif->action_url ? 'Buka' : 'Tandai Dibaca' }}
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-sm text-slate-400">
                Belum ada notifikasi.
            </div>
        @endforelse
    </div>

    {{ $notifications->links() }}
</div>
@endsection
