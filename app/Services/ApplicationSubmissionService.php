<?php

namespace App\Services;

use App\Exceptions\IllegalStateTransitionException;
use App\Exceptions\QuotaExceededException;
use App\Models\ApplicationStatusLog;
use App\Models\Company;
use App\Models\ForumPost;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InternshipApplication;
use App\Models\InternshipPeriod;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplicationSubmissionService
{
    /**
     * Ajukan pendaftaran magang dengan Distributed Locking, DB Transaction Retry, dan Idempotency Engine.
     */
    public function submitApplication(
        ?int $groupId,
        int $companyId,
        ?string $notes,
        User $actor,
        ?string $idempotencyKey = null,
        string $applyType = 'kelompok'
    ): InternshipApplication {
        $effectiveApplyType = in_array($applyType, ['individu', 'kelompok'], true) ? $applyType : 'kelompok';

        // 1. Scoped Idempotency Check (Pilar 2): ter-scope per aktor, kelompok, dan instansi
        $submitCacheKey = $idempotencyKey
            ? 'idempotency_app_submit:' . hash('sha256', "{$actor->id}|" . ($groupId ?? 'solo') . "|{$companyId}|{$idempotencyKey}")
            : null;
        if ($submitCacheKey) {
            $cachedAppId = Cache::get($submitCacheKey);
            if ($cachedAppId) {
                $replayed = InternshipApplication::with(['group', 'company'])->find($cachedAppId);
                if ($replayed) {
                    $replayed->setAttribute('_idempotent_replay', true);
                    return $replayed;
                }
            }
        }

        // 2. Distributed Cache Lock (Pilar 2)
        $lockKey = "company_quota_lock_{$companyId}";
        $lock = Cache::lock($lockKey, 10);

        return $lock->block(5, function () use ($groupId, $companyId, $notes, $actor, $submitCacheKey, $effectiveApplyType) {
            // 3. Database Transaction dengan Retry hingga 5x saat deadlock
            return DB::transaction(function () use ($groupId, $companyId, $notes, $actor, $submitCacheKey, $effectiveApplyType) {
                $company = Company::where('id', $companyId)->lockForUpdate()->firstOrFail();

                // Validasi Invariant: Perusahaan harus aktif & disetujui
                if (!$company->is_active || !$company->is_approved) {
                    throw ValidationException::withMessages([
                        'company_id' => 'Instansi tujuan tidak ditemukan, belum disetujui, atau sedang non-aktif.',
                    ]);
                }

                // Resolusi Kelompok: pakai kelompok yang ada ATAU auto-create kelompok solo untuk jalur individu
                if ($groupId !== null) {
                    $group = Group::where('id', $groupId)->lockForUpdate()->firstOrFail();
                    if (!$group->is_active) {
                        throw ValidationException::withMessages([
                            'group_id' => 'Kelompok ini sudah tidak aktif dan tidak dapat mengajukan magang.',
                        ]);
                    }
                    if ($effectiveApplyType === 'individu' && $group->activeMembers()->count() > 1) {
                        throw ValidationException::withMessages([
                            'apply_type' => 'Jalur individu (Solo) tidak dapat digunakan untuk kelompok dengan lebih dari 1 anggota.',
                        ]);
                    }
                } else {
                    if ($effectiveApplyType !== 'individu') {
                        throw ValidationException::withMessages([
                            'group_id' => 'Kelompok pengusul wajib dipilih.',
                        ]);
                    }

                    $lockedActor = User::where('id', $actor->id)->lockForUpdate()->firstOrFail();
                    if ($lockedActor->hasActiveGroup()) {
                        $existingGroup = $lockedActor->currentActiveGroup();
                        throw ValidationException::withMessages([
                            'group_id' => "Anda sudah tergabung dalam kelompok aktif ('{$existingGroup->name}').",
                        ]);
                    }

                    $soloBaseName = 'Individu - ' . $lockedActor->name;
                    $soloGroupName = $soloBaseName;
                    $suffix = 1;
                    while (Group::where('name', $soloGroupName)->exists()) {
                        $soloGroupName = "{$soloBaseName} ({$suffix})";
                        $suffix++;
                    }

                    $group = Group::create([
                        'name'        => $soloGroupName,
                        'leader_id'   => $lockedActor->id,
                        'max_members' => 1,
                        'is_open'     => false,
                        'description' => 'Kelompok jalur individu (Solo) - ' . ($lockedActor->prodi ?? 'Mahasiswa'),
                        'is_active'   => true,
                    ]);

                    \App\Domain\GroupAggregate::for($group)->addMember($lockedActor);
                }

                // Validasi Periode Magang & Syarat Minimal Semester (tanpa syarat SKS)
                $activePeriod = InternshipPeriod::currentActive();
                if ($activePeriod && !$activePeriod->isRegistrationOpen()) {
                    throw ValidationException::withMessages([
                        'company_id' => "Pendaftaran magang periode {$activePeriod->name} belum dibuka atau sudah berakhir.",
                    ]);
                }

                $minSemester = max(1, (int) ($activePeriod?->min_semester ?? 5));
                $activeMembers = $group->activeMembers()->with('user')->get();
                foreach ($activeMembers as $member) {
                    $student = $member->user;
                    if (!$student) {
                        continue;
                    }
                    if ($student->semester === null || $student->semester < $minSemester) {
                        throw ValidationException::withMessages([
                            'group_id' => "Anggota {$student->name} belum memenuhi syarat minimal Semester {$minSemester}. Pastikan data semester sudah dilengkapi di menu Profil.",
                        ]);
                    }
                }

                // Validasi Kuota Instansi di Awal: blokir jika sisa kuota tidak mencukupi jumlah anggota kelompok
                $currentAcceptedMembers = Company::countActiveQuotaMembers($company->id);
                $incomingMembers = max(1, $activeMembers->count());
                $remainingQuota = max(0, $company->quota - $currentAcceptedMembers);
                if ($company->quota <= 0 || ($currentAcceptedMembers + $incomingMembers) > $company->quota) {
                    throw ValidationException::withMessages([
                        'company_id' => "Kuota instansi '{$company->name}' tidak mencukupi (tersisa {$remainingQuota} slot, kelompok membutuhkan {$incomingMembers} slot). Silakan pilih instansi lain.",
                    ]);
                }

                // Validasi Invariant: Kelompok tidak boleh punya pengajuan 'menunggu'
                $hasPending = InternshipApplication::where('group_id', $group->id)
                    ->where('status', 'menunggu')
                    ->exists();

                if ($hasPending) {
                    throw ValidationException::withMessages([
                        'group_id' => 'Kelompok masih memiliki permohonan magang berstatus MENUNGGU. Tidak dapat mendaftar ganda.',
                    ]);
                }

                // Validasi Invariant: Kelompok tidak boleh sudah diterima / selesai di tempat lain
                $hasAcceptedOrCompleted = InternshipApplication::where('group_id', $group->id)
                    ->whereIn('status', ['diterima', 'selesai'])
                    ->exists();

                if ($hasAcceptedOrCompleted) {
                    throw ValidationException::withMessages([
                        'group_id' => 'Kelompok sudah berstatus DITERIMA atau SELESAI magang.',
                    ]);
                }

                // Validasi Duplikasi di instansi yang sama
                $existing = InternshipApplication::where('group_id', $group->id)
                    ->where('company_id', $company->id)
                    ->whereIn('status', ['menunggu', 'diterima', 'selesai'])
                    ->exists();

                if ($existing) {
                    throw ValidationException::withMessages([
                        'company_id' => "Kelompok sudah memiliki permohonan aktif di instansi ini.",
                    ]);
                }

                $isRed = $company->quota_status['level'] === 'red';
                $warningNote = $isRed ? ' [Pengajuan pada instansi dengan indikator MERAH / Kuota Kritis]' : '';
                // Cegah injeksi tag internal [MENTOR_DATA] dan [DPL_LETTER] dari catatan mahasiswa
                $cleanNotes = $notes
                    ? trim((string) preg_replace('/\[(MENTOR_DATA|DPL_LETTER)\]:[^\r\n]*/i', '', $notes))
                    : '';

                $application = InternshipApplication::create([
                    'group_id' => $group->id,
                    'company_id' => $company->id,
                    'status' => 'menunggu',
                    'apply_type' => $effectiveApplyType,
                    'applied_at' => now(),
                    'responded_at' => null,
                    'notes' => trim($cleanNotes . $warningNote) ?: null,
                    'deadline_reminder' => null,
                ]);

                // Catat mutasi awal dengan rantai kriptografis
                $actorRoleLabel = $effectiveApplyType === 'individu' ? 'Mahasiswa Jalur Individu (Solo)' : 'Ketua Kelompok';
                ApplicationStatusLog::recordMutation(
                    application: $application,
                    statusBefore: null,
                    statusAfter: 'menunggu',
                    actor: $actor,
                    reason: "Pengajuan proposal pendaftaran magang awal oleh {$actorRoleLabel} ({$actor->name}){$warningNote}"
                );

                // Tutup rekrutmen kelompok dan penuhi postingan forum 'cari_anggota' otomatis
                $this->closeGroupRecruitment($group);

                // Simpan Idempotency Key selama 120 detik (Pilar 2)
                if ($submitCacheKey) {
                    Cache::put($submitCacheKey, $application->id, 120);
                }

                return $application;
            }, 5);
        });
    }

    /**
     * Konfirmasi penerimaan / penolakan status magang dengan FSM, Pessimistic Locking, dan Concurrency Guard.
     *
     * @throws QuotaExceededException|IllegalStateTransitionException
     */
    public function updateApplicationStatus(
        InternshipApplication $application,
        string $targetStatus,
        ?string $reason,
        User $actor,
        ?string $idempotencyKey = null
    ): InternshipApplication {
        // 1. Scoped Idempotency Check (Pilar 2): ter-scope per aktor, aplikasi, dan target status
        $statusCacheKey = $idempotencyKey
            ? 'idempotency_app_status:' . hash('sha256', "{$actor->id}|{$application->id}|{$targetStatus}|{$idempotencyKey}")
            : null;
        if ($statusCacheKey && Cache::get($statusCacheKey)) {
            return $application->refresh();
        }

        // 2. Distributed Cache Lock pada Kuota Instansi
        $lockKey = "company_quota_lock_{$application->company_id}";
        $lock = Cache::lock($lockKey, 10);

        return $lock->block(5, function () use ($application, $targetStatus, $reason, $actor, $statusCacheKey) {
            // 3. Database Transaction dengan Retry hingga 5x
            return DB::transaction(function () use ($application, $targetStatus, $reason, $actor, $statusCacheKey) {
                $lockedApp = InternshipApplication::where('id', $application->id)->lockForUpdate()->firstOrFail();
                $lockedCompany = Company::where('id', $lockedApp->company_id)->lockForUpdate()->firstOrFail();

                // FSM Validation (Pilar 1): Validasi transisi status formal
                if (!$lockedApp->state()->canTransitionTo($targetStatus)) {
                    throw new IllegalStateTransitionException(
                        fromState: $lockedApp->status,
                        toState: $targetStatus,
                        applicationId: $lockedApp->id,
                        actorId: $actor->id
                    );
                }

                // Advanced Concurrency Guard (Pilar 2): Jika status diubah ke 'diterima', cek kuota ketat (selaras dengan Company::withQuotaCounts)
                if ($targetStatus === 'diterima') {
                    $currentAcceptedMembers = Company::countActiveQuotaMembers($lockedCompany->id);
                    $incomingMembers = $lockedApp->group->activeMembers()->count();

                    // Cek apakah melampaui kuota resmi
                    if (($currentAcceptedMembers + $incomingMembers) > $lockedCompany->quota) {
                        throw new QuotaExceededException(
                            companyId: $lockedCompany->id,
                            quota: $lockedCompany->quota,
                            attemptedCount: ($currentAcceptedMembers + $incomingMembers),
                            message: "Kuota instansi '{$lockedCompany->name}' ({$lockedCompany->quota} slot) tidak mencukupi untuk menerima kelompok ini (memerlukan {$incomingMembers} slot, tersisa " . max(0, $lockedCompany->quota - $currentAcceptedMembers) . " slot)."
                        );
                    }

                    // Sinkronisasi Read-Projection CQRS Lite kolom occupied_slots (Pilar 3)
                    $lockedCompany->update([
                        'occupied_slots' => $currentAcceptedMembers + $incomingMembers,
                    ]);
                }

                // Eksekusi mutasi status via State Pattern Engine
                $updatedApp = $lockedApp->transitionTo($targetStatus, $actor, $reason);

                if ($targetStatus === 'diterima' && $lockedApp->group) {
                    $this->closeGroupRecruitment($lockedApp->group);
                }

                // Simpan Idempotency Key (120 detik)
                if ($statusCacheKey) {
                    Cache::put($statusCacheKey, $targetStatus, 120);
                }

                return $updatedApp;
            }, 5);
        });
    }

    /**
     * Tutup status pencarian anggota kelompok (is_open = false) dan tandai postingan forum terpenuhi.
     */
    private function closeGroupRecruitment(Group $group): void
    {
        if ($group->is_open) {
            $group->update(['is_open' => false]);
        }

        ForumPost::where('group_id', $group->id)
            ->where('type', 'cari_anggota')
            ->where('is_fulfilled', false)
            ->update(['is_fulfilled' => true]);
    }
}
