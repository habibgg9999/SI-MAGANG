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

    // ── Helper Methods ────────────────────────────────────────────────────────

    /**
     * Apakah dokumen dasar wajib (KRS, CV, Bukti UKT) sudah diunggah?
     * Proposal bersifat opsional di tahap awal karena dapat diunggah saat memilih instansi.
     */
    public function isComplete(): bool
    {
        return !empty($this->proposal_file)
            || (!empty($this->krs_file) && !empty($this->cv_file) && !empty($this->ukt_proof_file));
    }

    /**
     * Cek apakah user yang diberikan adalah pemilik dokumen, staf kampus berwenang,
     * atau anggota aktif pada kelompok aktif yang sama dengan pemilik dokumen.
     *
     * @param  array<int, string>  $staffRoles
     */
    public function isAccessibleBy(User $user, array $staffRoles = ['cdc', 'koordinator', 'tu', 'kaprodi']): bool
    {
        if (in_array($user->role, $staffRoles, true) || (int) $this->user_id === (int) $user->id) {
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
     * Kelas badge Tailwind berdasarkan status untuk UI.
     */
    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT                => 'bg-slate-100 text-slate-700',
            self::STATUS_SUBMITTED            => 'bg-blue-100 text-blue-700',
            self::STATUS_VERIFIED_KOORDINATOR => 'bg-indigo-100 text-indigo-700',
            self::STATUS_APPROVED_CDC         => 'bg-green-100 text-green-700',
            self::STATUS_REJECTED             => 'bg-rose-100 text-rose-700',
            default                           => 'bg-slate-100 text-slate-500',
        };
    }
}
