<?php

namespace App\Domain;

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Domain Aggregate Root: GroupAggregate
 * 
 * Bertanggung jawab menjaga domain invariants keanggotaan kelompok:
 * 1. Kelompok belum penuh (current active members < max_members).
 * 2. Kelompok berstatus 'Open' (jika joining mandiri).
 * 3. Ghost Quota Protection: Anggota tidak boleh diubah jika kelompok sudah diterima di instansi.
 * 4. Phantom Member Protection: Mahasiswa dilarang memiliki lebih dari satu kelompok aktif secara bersamaan.
 * 5. Controller dilarang langsung memanggil GroupMember::create().
 */
class GroupAggregate
{
    public function __construct(protected Group $group)
    {
    }

    /**
     * Factory untuk membuat aggregate dari instance Group atau ID.
     */
    public static function for(Group|int $group): self
    {
        $groupModel = $group instanceof Group ? $group : Group::findOrFail($group);
        return new self($groupModel);
    }

    /**
     * Dapatkan instance Group terkait.
     */
    public function getGroup(): Group
    {
        return $this->group;
    }

    /**
     * Validasi aturan 1 Program Studi & 1 Angkatan dalam kelompok (null-safe untuk data uji lama).
     *
     * @throws ValidationException
     */
    public static function assertSameCohort(?User $leader, User $candidate, string $errorKey = 'user_id'): void
    {
        if (!$leader || $leader->id === $candidate->id) {
            return;
        }

        $leaderProdi = trim((string) ($leader->prodi ?? ''));
        $candidateProdi = trim((string) ($candidate->prodi ?? ''));
        if ($leaderProdi !== '' && $candidateProdi !== '' && mb_strtolower($leaderProdi) !== mb_strtolower($candidateProdi)) {
            throw ValidationException::withMessages([
                $errorKey => "Anggota kelompok wajib berasal dari Program Studi yang sama dengan Ketua ({$leader->prodi}).",
            ]);
        }

        $leaderAngkatan = trim((string) ($leader->angkatan ?? ''));
        $candidateAngkatan = trim((string) ($candidate->angkatan ?? ''));
        if ($leaderAngkatan !== '' && $candidateAngkatan !== '' && $leaderAngkatan !== $candidateAngkatan) {
            throw ValidationException::withMessages([
                $errorKey => "Anggota kelompok wajib berasal dari Angkatan yang sama dengan Ketua ({$leader->angkatan}).",
            ]);
        }
    }

    /**
     * Tambahkan anggota ke dalam kelompok dengan pemenuhan Invariant Domain dan Pessimistic Locking.
     *
     * @throws ValidationException
     */
    public function addMember(User $user, bool $requireOpen = false): GroupMember
    {
        return DB::transaction(function () use ($user, $requireOpen) {
            // Pessimistic Row Lock pada Group dan User untuk mencegah race conditions
            $lockedGroup = Group::with('leader')->where('id', $this->group->id)->lockForUpdate()->firstOrFail();
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            if (!$lockedGroup->is_active) {
                throw ValidationException::withMessages([
                    'group' => "Kelompok '{$lockedGroup->name}' sudah tidak aktif.",
                ]);
            }

            if (!$lockedUser->isMahasiswa()) {
                throw ValidationException::withMessages([
                    'user_id' => 'Hanya akun dengan peran Mahasiswa yang dapat bergabung dalam kelompok magang.',
                ]);
            }

            // Invariant 1: Ghost Quota & Konsistensi Surat - Kelompok dengan pengajuan aktif (menunggu/diterima/selesai) terkunci susunan anggotanya
            if ($lockedGroup->hasBlockingApplication()) {
                throw ValidationException::withMessages([
                    'group' => "Kelompok '{$lockedGroup->name}' sedang memiliki pengajuan magang aktif (Menunggu/Diterima/Selesai). Susunan anggota terkunci demi konsistensi surat resmi dan kuota.",
                ]);
            }

            // Invariant 2: Recruitment status (bila dipersyaratkan misalnya saat join mandiri)
            if ($requireOpen && !$lockedGroup->is_open) {
                throw ValidationException::withMessages([
                    'group' => "Kelompok '{$lockedGroup->name}' sedang tidak membuka pendaftaran anggota baru.",
                ]);
            }

            // Invariant 3: Aturan 1 Program Studi & 1 Angkatan dengan Ketua Kelompok
            self::assertSameCohort($lockedGroup->leader, $lockedUser, 'user_id');

            // Invariant 4: Kapasitas maksimal kelompok
            if ($lockedGroup->isFull()) {
                throw ValidationException::withMessages([
                    'group' => "Kelompok sudah mencapai batas kuota maksimal ({$lockedGroup->max_members} anggota).",
                ]);
            }

            // Invariant 5: Anti-Phantom Member - Mahasiswa dilarang punya kelompok aktif lain
            if ($lockedUser->hasActiveGroup()) {
                $otherGroup = $lockedUser->currentActiveGroup();
                throw ValidationException::withMessages([
                    'user_id' => "Mahasiswa {$lockedUser->name} sudah tergabung dalam kelompok aktif lain ('{$otherGroup->name}').",
                ]);
            }

            // Jika bergabung sebagai anggota non-ketua dan memiliki berkas pribadi yang menggantung di status submitted, kembalikan ke draft
            if ((int) $lockedUser->id !== (int) $lockedGroup->leader_id) {
                \App\Models\InitialStudentDocument::where('user_id', $lockedUser->id)
                    ->where('status', \App\Models\InitialStudentDocument::STATUS_SUBMITTED)
                    ->update(['status' => \App\Models\InitialStudentDocument::STATUS_DRAFT]);
            }

            // Cek apakah pernah bergabung sebelumnya (re-aktifasi) atau insert baru
            $memberRecord = GroupMember::where('group_id', $lockedGroup->id)
                ->where('user_id', $lockedUser->id)
                ->first();

            if ($memberRecord) {
                $memberRecord->update([
                    'status' => 'aktif',
                    'joined_at' => now(),
                ]);
                return $memberRecord;
            }

            return GroupMember::create([
                'group_id' => $lockedGroup->id,
                'user_id' => $lockedUser->id,
                'status' => 'aktif',
                'joined_at' => now(),
            ]);
        }, 5);
    }

    /**
     * Keluarkan anggota dari kelompok dengan proteksi Ghost Quota.
     *
     * @throws ValidationException
     */
    public function removeMember(User $user, User $actor): bool
    {
        $isLeader = $actor->id === $this->group->leader_id;
        $isSelf = $actor->id === $user->id;

        if (!$isLeader && !$isSelf) {
            throw ValidationException::withMessages([
                'authorization' => 'Anda tidak memiliki hak untuk mengeluarkan anggota ini.',
            ]);
        }

        if ($isSelf && $isLeader) {
            throw ValidationException::withMessages([
                'role' => 'Ketua Kelompok tidak dapat keluar dari kelompok yang dipimpinnya. Serahkan kepemimpinan terlebih dahulu.',
            ]);
        }

        return DB::transaction(function () use ($user) {
            $lockedGroup = Group::where('id', $this->group->id)->lockForUpdate()->firstOrFail();

            if ($lockedGroup->hasBlockingApplication()) {
                throw ValidationException::withMessages([
                    'group' => 'Anggota tidak dapat dikeluarkan saat kelompok memiliki pengajuan magang aktif (Menunggu/Diterima/Selesai).',
                ]);
            }

            $member = GroupMember::where('group_id', $lockedGroup->id)
                ->where('user_id', $user->id)
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->first();

            if (!$member) {
                throw ValidationException::withMessages([
                    'user_id' => 'Anggota tidak ditemukan dalam kelompok aktif.',
                ]);
            }

            return $member->update(['status' => 'keluar']);
        }, 5);
    }

    /**
     * Serahkan kepemimpinan kelompok ke anggota aktif lain (Khusus Ketua Kelompok).
     *
     * @throws ValidationException
     */
    public function transferLeadership(User $newLeader, User $actor): Group
    {
        if ((int) $actor->id !== (int) $this->group->leader_id) {
            throw ValidationException::withMessages([
                'authorization' => 'Hanya Ketua Kelompok yang dapat menyerahkan kepemimpinan.',
            ]);
        }

        if ((int) $newLeader->id === (int) $actor->id) {
            throw ValidationException::withMessages([
                'user_id' => 'Anda sudah menjadi Ketua Kelompok.',
            ]);
        }

        return DB::transaction(function () use ($newLeader) {
            $lockedGroup = Group::where('id', $this->group->id)->lockForUpdate()->firstOrFail();

            if (!$lockedGroup->is_active) {
                throw ValidationException::withMessages([
                    'group' => 'Kelompok sudah tidak aktif.',
                ]);
            }

            if ($lockedGroup->hasBlockingApplication()) {
                throw ValidationException::withMessages([
                    'group' => 'Kepemimpinan tidak dapat dialihkan saat kelompok memiliki pengajuan aktif (Menunggu/Diterima/Selesai).',
                ]);
            }

            $isActiveMember = GroupMember::where('group_id', $lockedGroup->id)
                ->where('user_id', $newLeader->id)
                ->where('status', 'aktif')
                ->exists();

            if (!$isActiveMember || !$newLeader->isMahasiswa()) {
                throw ValidationException::withMessages([
                    'user_id' => 'Calon ketua baru harus merupakan anggota mahasiswa yang aktif di kelompok ini.',
                ]);
            }

            $lockedGroup->update(['leader_id' => $newLeader->id]);

            return $lockedGroup->refresh();
        }, 5);
    }

    /**
     * Bubarkan kelompok saat tidak ada pengajuan aktif (menonaktifkan kelompok dan melepas semua anggota).
     *
     * @throws ValidationException
     */
    public function dissolve(User $actor): Group
    {
        if ((int) $actor->id !== (int) $this->group->leader_id) {
            throw ValidationException::withMessages([
                'authorization' => 'Hanya Ketua Kelompok yang dapat membubarkan kelompok.',
            ]);
        }

        return DB::transaction(function () {
            $lockedGroup = Group::where('id', $this->group->id)->lockForUpdate()->firstOrFail();

            if (!$lockedGroup->is_active) {
                throw ValidationException::withMessages([
                    'group' => 'Kelompok sudah tidak aktif.',
                ]);
            }

            if ($lockedGroup->hasBlockingApplication()) {
                throw ValidationException::withMessages([
                    'group' => 'Kelompok tidak dapat dibubarkan karena memiliki pengajuan magang berstatus Menunggu, Diterima, atau Selesai.',
                ]);
            }

            GroupMember::where('group_id', $lockedGroup->id)
                ->where('status', 'aktif')
                ->update(['status' => 'keluar']);

            \App\Models\ForumPost::where('group_id', $lockedGroup->id)
                ->where('type', 'cari_anggota')
                ->where('is_fulfilled', false)
                ->update(['is_fulfilled' => true]);

            $lockedGroup->update([
                'is_open'   => false,
                'is_active' => false,
            ]);

            return $lockedGroup->refresh();
        }, 5);
    }
}
