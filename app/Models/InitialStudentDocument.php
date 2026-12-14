<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Dokumen Persyaratan Awal Mahasiswa.
 *
 * Alur status: draft → submitted → verified_koordinator → approved_cdc | rejected
 */
class InitialStudentDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'application_id',
        'krs_file',
        'cv_file',
        'proposal_file',
        'ukt_proof_file',
        'status',
        'rejection_note',
        'tu_letter_path',
        'tu_letter_issued_at',
        'introduction_letter_path',
        'cdc_verified_at',
    ];

    protected function casts(): array
    {
        return [
            'tu_letter_issued_at' => 'datetime',
            'cdc_verified_at'     => 'datetime',
        ];
    }

    // ── Konstanta Status ─────────────────────────────────────────────────────

    public const STATUS_DRAFT               = 'draft';
    public const STATUS_SUBMITTED           = 'submitted';
    public const STATUS_VERIFIED_KOORDINATOR = 'verified_koordinator';
    public const STATUS_APPROVED_CDC        = 'approved_cdc';
    public const STATUS_REJECTED            = 'rejected';

    // ── Relasi ───────────────────────────────────────────────────────────────

    /**
     * Mahasiswa pemilik dokumen.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Alias relasi ke pengguna (mahasiswa).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Pengajuan magang yang terkait dengan berkas/surat ini.
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(InternshipApplication::class, 'application_id');
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function scopeSubmitted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SUBMITTED);
    }

    public function scopeApprovedByCdc(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED_CDC);
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    public function scopePendingReview(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_SUBMITTED,
            self::STATUS_VERIFIED_KOORDINATOR,
        ]);
    }

    /**
     * Saring dokumen hanya untuk pengaju utama (ketua kelompok aktif atau mahasiswa tanpa kelompok aktif),
     * mengecualikan berkas individu milik anggota non-ketua agar antrean Koordinator/TU/CDC tetap akurat.
     */
    public function scopeForPrimaryApplicants(Builder $query): Builder
    {
        return $query->whereNotExists(function ($sub) {
            $sub->selectRaw('1')
                ->from('group_members as gm')
                ->join('groups as g', 'g.id', '=', 'gm.group_id')
                ->whereColumn('gm.user_id', 'initial_student_documents.user_id')
                ->where('gm.status', 'aktif')
                ->where('g.is_active', true)
                ->whereColumn('g.leader_id', '!=', 'initial_student_documents.user_id');
        });
    }

    // ── Helper Methods ────────────────────────────────────────────────────────

    /**
     * Apakah 3 berkas dasar wajib (KRS, CV, Bukti UKT) sudah lengkap diunggah?
     */
    public function hasBasicDocuments(): bool
    {
        return !empty($this->krs_file)
            && !empty($this->cv_file)
            && !empty($this->ukt_proof_file);
    }

    /**
     * Apakah seluruh berkas prasyarat wajib (KRS, CV, Bukti UKT, dan Proposal) sudah lengkap?
     */
    public function isComplete(): bool
    {
        return $this->hasBasicDocuments() && !empty($this->proposal_file);
    }

    /**
     * Hapus surat TU & CDC lama dari penyimpanan dan kosongkan metadata suratnya.
     */
    public function clearIssuedLetters(): void
    {
        if ($this->tu_letter_path) {
            \App\Services\FileResponseService::safeDelete($this->tu_letter_path);
        }
        if ($this->introduction_letter_path) {
            \App\Services\FileResponseService::safeDelete($this->introduction_letter_path);
        }

        // Cabut catatan verifikasi QR untuk surat pengantar lama milik dokumen/pengguna ini agar tidak tetap valid
        if ($this->user_id) {
            DocumentVerification::where('user_id', $this->user_id)
                ->whereIn('document_type', ['surat_pengantar', 'surat_pengantar_cdc'])
                ->delete();
        }

        $this->tu_letter_path = null;
        $this->tu_letter_issued_at = null;
        $this->introduction_letter_path = null;
        $this->cdc_verified_at = null;
    }

    /**
     * Cek apakah user yang diberikan adalah pemilik dokumen, staf kampus berwenang,
     * atau anggota aktif pada kelompok aktif yang sama dengan pemilik dokumen.
     *
     * @param  array<int, string>  $staffRoles
     */
    public function isAccessibleBy(User $user, array $staffRoles = ['cdc', 'koordinator', 'tu', 'kaprodi']): bool
    {
        if ((int) $this->user_id === (int) $user->id) {
            return true;
        }

        if (in_array($user->role, $staffRoles, true)) {
            if ($user->isKaprodi() && filled($user->prodi)) {
                $ownerProdi = $this->relationLoaded('student')
                    ? $this->student?->prodi
                    : ($this->relationLoaded('user') ? $this->user?->prodi : $this->student()->value('prodi'));

                return User::matchesProdi($ownerProdi, $user->prodi);
            }

            return true;
        }

        if ($user->role !== 'mahasiswa') {
            return false;
        }

        return Group::where('is_active', true)
            ->where(function ($q) {
                $q->where('leader_id', $this->user_id)
                    ->orWhereHas('activeMembers', fn ($m) => $m->where('user_id', $this->user_id));
            })
            ->where(function ($q) use ($user) {
                $q->where('leader_id', $user->id)
                    ->orWhereHas('activeMembers', fn ($m) => $m->where('user_id', $user->id));
            })
            ->exists();
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT                => 'Draft',
            self::STATUS_SUBMITTED            => 'Menunggu Verifikasi Koordinator',
            self::STATUS_VERIFIED_KOORDINATOR => $this->tu_letter_issued_at
                ? 'Surat Pengantar TU Terbit (Diproses CDC)'
                : 'Terverifikasi Koordinator (Menunggu Surat TU)',
            self::STATUS_APPROVED_CDC         => 'Surat Permohonan CDC Terbit',
            self::STATUS_REJECTED             => 'Perlu Revisi',
            default                           => 'Tidak Diketahui',
        };
    }

    /**
     * Kelas badge Tailwind seragam (soft pill + ring-1 ring-inset) untuk seluruh portal.
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT                => 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-300/60',
            self::STATUS_SUBMITTED            => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20',
            self::STATUS_VERIFIED_KOORDINATOR => 'bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20',
            self::STATUS_APPROVED_CDC         => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20',
            self::STATUS_REJECTED             => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20',
            default                           => 'bg-slate-100 text-slate-500 ring-1 ring-inset ring-slate-300/60',
        };
    }

    /**
     * Kelas warna titik indikator badge status.
     */
    public function getStatusDotClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT                => 'bg-slate-400',
            self::STATUS_SUBMITTED            => 'bg-amber-500',
            self::STATUS_VERIFIED_KOORDINATOR => 'bg-indigo-500',
            self::STATUS_APPROVED_CDC         => 'bg-emerald-500',
            self::STATUS_REJECTED             => 'bg-rose-500',
            default                           => 'bg-slate-400',
        };
    }
}
