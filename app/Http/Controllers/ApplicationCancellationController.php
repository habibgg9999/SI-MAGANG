<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\ApplicationStatusLog;
use App\Models\AppNotification;
use App\Models\InternshipApplication;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApplicationCancellationController extends Controller
{
    /**
     * Ketua kelompok mengajukan pembatalan / pengunduran diri setelah diterima.
     */
    public function requestCancel(Request $request, InternshipApplication $application): RedirectResponse
    {
        $user = Auth::user();
        if ($application->group?->leader_id !== $user->id) {
            abort(403, 'Hanya ketua kelompok yang dapat mengajukan pembatalan magang.');
        }

        if (!in_array($application->status, ['menunggu', 'diterima'])) {
            return back()->with('error', 'Pengajuan pembatalan hanya berlaku untuk lamaran berstatus Menunggu atau Diterima.');
        }

        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'cancel_reason.required' => 'Alasan pembatalan wajib diisi.',
            'cancel_reason.min'      => 'Alasan minimal 10 karakter.',
        ]);

        $application->update([
            'cancel_requested_at' => now(),
            'cancel_reason'       => $validated['cancel_reason'],
        ]);

        User::where('role', 'koordinator')->pluck('id')->each(function ($coordId) use ($application) {
            AppNotification::notifyUser(
                $coordId,
                'Permintaan Pembatalan Sepihak Magang',
                "Kelompok {$application->group?->name} meminta izin membatalkan pengajuan di {$application->company?->name}.",
                'warning',
                route('admin.dashboard')
            );
        });

        return back()->with('success', 'Permintaan pembatalan sepihak telah dikirim ke Koordinator untuk persetujuan.');
    }

    /**
     * Koordinator menyetujui pembatalan magang (baik saat menunggu respon lama maupun setelah diterima).
     */
    public function approveCancel(
        InternshipApplication $application,
        \App\Services\ApplicationSubmissionService $submissionService
    ): RedirectResponse {
        if (Auth::user()->role !== 'koordinator') {
            abort(403);
        }

        if (!in_array($application->status, ['menunggu', 'diterima'])) {
            return back()->with('error', 'Hanya pengajuan berstatus Menunggu atau Diterima yang dapat dibatalkan.');
        }

        $reason = $application->cancel_reason ?: 'Pembatalan disetujui oleh Koordinator Magang.';
        $prevStatus = $application->status;

        if ($prevStatus === 'menunggu') {
            $submissionService->updateApplicationStatus(
                application: $application,
                targetStatus: 'dibatalkan',
                reason: $reason,
                actor: Auth::user()
            );
        } else {
            // Jika sudah diterima, kurangi occupied_slots dan catat log pembatalan
            if ($application->company) {
                $membersCount = $application->group?->activeMembers()->count() ?: 1;
                $application->company->decrement('occupied_slots', min($application->company->occupied_slots, $membersCount));
            }
            $application->update([
                'status'       => 'dibatalkan',
                'responded_at' => now(),
            ]);

            ApplicationStatusLog::recordMutation(
                application: $application,
                statusBefore: 'diterima',
                statusAfter: 'dibatalkan',
                actor: Auth::user(),
                reason: $reason
            );
        }

        AdminAuditLog::record(
            'application.cancel_approved',
            "Menyetujui pembatalan magang kelompok {$application->group?->name} di {$application->company?->name}.",
            $application,
            ['reason' => $reason]
        );

        if ($application->group?->leader_id) {
            AppNotification::notifyUser(
                $application->group->leader_id,
                'Pembatalan Magang Disetujui',
                "Pengajuan pembatalan magang Anda di {$application->company?->name} telah disetujui Koordinator. Anda dapat mencari perusahaan baru.",
                'info',
                route('companies.index')
            );
        }

        return back()->with('success', 'Pembatalan magang disetujui dan mahasiswa dapat mencari instansi baru.');
    }
}
