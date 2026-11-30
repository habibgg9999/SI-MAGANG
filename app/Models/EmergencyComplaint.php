<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Pengaduan Darurat Mahasiswa.
 *
 * Mahasiswa dapat melaporkan masalah serius kepada koordinator selama magang.
 * Alur: open → in_review → resolved
 */
class EmergencyComplaint extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_id',
        'title',
        'description',
        'attachment_file',
        'status',
        'coordinator_response',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    // ── Konstanta Status ─────────────────────────────────────────────────────

    public const STATUS_OPEN      = 'open';
    public const STATUS_IN_REVIEW = 'in_review';
    public const STATUS_RESOLVED  = 'resolved';

    // ── Relasi ───────────────────────────────────────────────────────────────

    /**
     * Mahasiswa pelapor.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Instansi magang yang diadukan.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_OPEN);
    }

    public function scopeInReview(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_IN_REVIEW);
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_RESOLVED);
    }

    public function scopeUnresolved(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_OPEN, self::STATUS_IN_REVIEW]);
    }

    // ── Helper Methods ────────────────────────────────────────────────────────

    public function isResolved(): bool
    {
        return $this->status === self::STATUS_RESOLVED;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_OPEN      => 'Terbuka',
            self::STATUS_IN_REVIEW => 'Sedang Ditinjau',
            self::STATUS_RESOLVED  => 'Selesai',
            default                => '-',
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_OPEN      => 'bg-rose-100 text-rose-700',
            self::STATUS_IN_REVIEW => 'bg-amber-100 text-amber-700',
            self::STATUS_RESOLVED  => 'bg-green-100 text-green-700',
            default                => 'bg-slate-100 text-slate-500',
        };
    }
}
