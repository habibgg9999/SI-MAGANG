<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $notifications = AppNotification::where('user_id', Auth::id())
            ->latest()
            ->paginate(20);

        $unreadCount = AppNotification::where('user_id', Auth::id())
            ->whereNull('read_at')
            ->count();

        return view('notifications.index', compact('notifications', 'unreadCount'));
    }

    public function markRead(AppNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403);
        }

        if (!$notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        if ($notification->action_url) {
            return redirect($notification->action_url);
        }

        return back();
    }

    public function markAllRead(): RedirectResponse
    {
        // Jangan otomatis menandai undangan kelompok yang belum direspons agar tombol Terima/Tolak tetap tersedia
        AppNotification::where('user_id', Auth::id())
            ->whereNull('read_at')
            ->where('type', '!=', 'group_invite')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi (kecuali undangan kelompok tertunda) ditandai sudah dibaca.');
    }

    public function acceptInvite(AppNotification $notification): RedirectResponse
    {
        $user = Auth::user();
        if ($notification->user_id !== $user->id || $notification->type !== 'group_invite' || !$user->isMahasiswa()) {
            abort(403);
        }

        // Cegah replay undangan yang sudah diterima atau ditolak sebelumnya
        if ($notification->read_at !== null) {
            return back()->with('error', 'Undangan kelompok ini sudah pernah diproses atau kedaluwarsa.');
        }

        $groupId = (int) basename((string) parse_url((string) $notification->action_url, PHP_URL_PATH));
        $group = \App\Models\Group::find($groupId);

        if (!$group || !$group->is_active) {
            $notification->update(['read_at' => now()]);
            return back()->with('error', 'Kelompok tujuan sudah tidak aktif atau tidak ditemukan.');
        }

        try {
            if ($group->hasBlockingApplication()) {
                $notification->update(['read_at' => now()]);
                return back()->with('error', "Kelompok '{$group->name}' sudah memiliki pengajuan magang aktif sehingga tidak dapat menerima anggota baru.");
            }

            \App\Domain\GroupAggregate::for($group)->addMember($user);
            $notification->update(['read_at' => now()]);

            return redirect()->route('groups.show', $group)
                ->with('success', "Anda berhasil bergabung ke kelompok '{$group->name}'.");
        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first();
            return back()->with('error', $firstError ?: 'Gagal bergabung ke kelompok.');
        }
    }

    public function declineInvite(AppNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== Auth::id() || $notification->type !== 'group_invite') {
            abort(403);
        }

        if ($notification->read_at !== null) {
            return back()->with('error', 'Undangan kelompok ini sudah pernah diproses.');
        }

        $notification->update(['read_at' => now()]);

        return back()->with('success', 'Undangan kelompok telah ditolak.');
    }
}
