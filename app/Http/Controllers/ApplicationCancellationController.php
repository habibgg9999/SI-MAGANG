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
        if ((int) $application->group?->leader_id !== (int) $user->id) {
            abort(403, 'Hanya ketua kelompok yang dapat mengajukan pembatalan magang.');
        }

        if (!in_array($application->status, ['menunggu', 'diterima'])) {
            return back()->with('error', 'Pengajuan pembatalan hanya berlaku untuk lamaran berstatus Menunggu atau Diterima.');
        }

        if ($application->cancel_requested_at !== null) {
            return back()->with('error', 'Permintaan pembatalan untuk pengajuan ini sudah dikirim dan sedang menunggu tinjauan Koordinator.');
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
            $application->update(['cancel_requested_at' => null]);
        } else {
            // Gunakan distributed lock + transaksi DB + re-check status untuk mencegah TOCTOU & log duplikat
            $lock = \Illuminate\Support\Facades\Cache::lock("company_quota_lock_{$application->company_id}", 10);
            $cancelled = $lock->block(5, function () use ($application, $reason) {
                return \Illuminate\Support\Facades\DB::transaction(function () use ($application, $reason) {
                    $lockedApp = InternshipApplication::where('id', $application->id)->lockForUpdate()->firstOrFail();
                    if ($lockedApp->status !== 'diterima') {
                        return false;
                    }

                    $lockedCompany = \App\Models\Company::where('id', $lockedApp->company_id)->lockForUpdate()->first();

                    $lockedApp->update([
                        'status'              => 'dibatalkan',
                        'responded_at'        => now(),
                        'cancel_requested_at' => null,
                        'dpl_id'              => null,
                        'mentor_id'           => null,
                    ]);

                    if ($lockedCompany) {
                        $lockedCompany->update([
                            'occupied_slots' => \App\Models\Company::countActiveQuotaMembers($lockedCompany->id),
                        ]);
                    }

                    ApplicationStatusLog::recordMutation(
                        application: $lockedApp,
                        statusBefore: 'diterima',
                        statusAfter: 'dibatalkan',
                        actor: Auth::user(),
                        reason: $reason
                    );

                    return true;
                }, 5);
            });

            if (!$cancelled) {
                return back()->with('error', 'Pengajuan ini sudah dibatalkan atau statusnya telah berubah.');
            }
        }

        // Reset surat TU/CDC & proposal lama milik ketua kelompok agar instansi baru wajib proposal baru
        if ($application->group?->leader_id) {
            $leaderDoc = \App\Models\InitialStudentDocument::where('user_id', $application->group->leader_id)->latest()->first();
            if ($leaderDoc && ($leaderDoc->application_id === null || (int) $leaderDoc->application_id === (int) $application->id)) {
                $leaderDoc->clearIssuedLetters();
                if ($leaderDoc->proposal_file) {
                    \App\Services\FileResponseService::safeDelete($leaderDoc->proposal_file);
                    $leaderDoc->proposal_file = null;
                }
                $leaderDoc->application_id = null;
                $leaderDoc->status = \App\Models\InitialStudentDocument::STATUS_DRAFT;
                $leaderDoc->rejection_note = null;
                $leaderDoc->save();
            }
        }

        AdminAuditLog::record(
            'application.cancel_approved',
            "Menyetujui pembatalan magang kelompok {$application->group?->name} di {$application->company?->name}.",
            $application,
            ['reason' => $reason]
        );

        $recipientIds = collect([$application->group?->leader_id]);
        if ($application->group) {
            $recipientIds = $recipientIds->merge($application->group->activeMembers()->pluck('user_id'));
        }
        $recipientIds->filter()->unique()->each(function ($recipientId) use ($application) {
            AppNotification::notifyUser(
                (int) $recipientId,
                'Pembatalan Magang Disetujui',
                "Pengajuan pembatalan magang Anda di {$application->company?->name} telah disetujui Koordinator. Anda dapat mencari perusahaan baru.",
                'info',
                route('companies.index')
            );
        });

        return back()->with('success', 'Pembatalan magang disetujui dan mahasiswa dapat mencari instansi baru.');
    }

    /**
     * Koordinator menolak permintaan pembatalan magang agar status kembali aktif normal.
     */
    public function rejectCancel(Request $request, InternshipApplication $application): RedirectResponse
    {
        if (Auth::user()->role !== 'koordinator') {
            abort(403);
        }

        if (!$application->cancel_requested_at) {
            return back()->with('error', 'Tidak ada permintaan pembatalan aktif pada pengajuan ini.');
        }

        $validated = $request->validate([
            'rejection_note' => ['nullable', 'string', 'max:500'],
        ]);

        $note = trim((string) ($validated['rejection_note'] ?? '')) ?: 'Permintaan pembatalan tidak disetujui Koordinator.';

        $application->update([
            'cancel_requested_at' => null,
            'cancel_reason'       => null,
        ]);

        AdminAuditLog::record(
            'application.cancel_rejected',
            "Menolak permintaan pembatalan magang kelompok {$application->group?->name} di {$application->company?->name}.",
            $application,
            ['reason' => $note]
        );

        $recipientIds = collect([$application->group?->leader_id]);
        if ($application->group) {
            $recipientIds = $recipientIds->merge($application->group->activeMembers()->pluck('user_id'));
        }
        $recipientIds->filter()->unique()->each(function ($recipientId) use ($application, $note) {
            AppNotification::notifyUser(
                (int) $recipientId,
                'Permintaan Pembatalan Ditolak',
                "Permintaan pembatalan magang di {$application->company?->name} ditolak Koordinator. Catatan: {$note}",
                'warning',
                route('dashboard')
            );
        });

        return back()->with('success', 'Permintaan pembatalan ditolak dan pengajuan tetap berjalan.');
    }
}
