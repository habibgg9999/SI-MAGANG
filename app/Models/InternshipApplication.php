<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
class InternshipApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'group_id',
        'company_id',
        'status',
        'apply_type',
        'dpl_id',
        'mentor_id',
        'loa_file',
        'loa_uploaded_at',
        'applied_at',
        'responded_at',
        'cancel_requested_at',
        'cancel_reason',
        'notes',
        'deadline_reminder',
    ];

    protected function casts(): array
    {
        return [
            'applied_at'          => 'datetime',
            'responded_at'        => 'datetime',
            'cancel_requested_at' => 'datetime',
            'deadline_reminder'   => 'datetime',
            'loa_uploaded_at'     => 'datetime',
        ];
    }

    /**
     * Relasi ke kelompok yang mendaftar.
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'group_id');
    }

    /**
     * Relasi ke instansi tujuan magang.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    /**
     * Relasi ke log histori perubahan status.
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(ApplicationStatusLog::class, 'application_id');
    }

    /**
     * Relasi ke log perubahan status terakhir.
     */
    public function latestStatusLog(): HasOne
    {
        return $this->hasOne(ApplicationStatusLog::class, 'application_id')->latestOfMany('changed_at');
    }

    // ── Relasi Baru v3.0 ──────────────────────────────────────────────────────

    /**
     * Dosen Pembimbing Lapangan yang ditugaskan.
     */
    public function dpl(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dpl_id');
    }

    /**
     * Mentor Industri / Mitra yang ditugaskan.
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_id');
    }

    /**
     * Semua logbook harian terkait pengajuan ini.
     */
    public function logbooks(): HasMany
    {
        return $this->hasMany(DailyLogbook::class, 'application_id');
    }

    /**
     * Penilaian akhir magang terkait pengajuan ini.
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(InternshipEvaluation::class, 'application_id');
    }

    /**
     * Semua sesi bimbingan DPL terkait pengajuan ini.
     */
    public function consultations(): HasMany
    {
        return $this->hasMany(DplConsultation::class, 'application_id');
    }

    /**
     * Semua laporan akhir individu mahasiswa terkait pengajuan ini.
     */
    public function reports(): HasMany
    {
        return $this->hasMany(InternshipReport::class, 'application_id');
    }

    /**
     * Laporan akhir terbaru terkait pengajuan ini (kompatibilitas relasi tunggal).
     */
    public function report(): HasOne
    {
        return $this->hasOne(InternshipReport::class, 'application_id')->latestOfMany();
    }

    /**
     * Scope pengajuan yang masih menunggu konfirmasi.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'menunggu');
    }

    /**
     * Scope pengajuan yang diterima.
     */
    public function scopeAccepted(Builder $query): Builder
    {
        return $query->where('status', 'diterima');
    }

    /**
     * Scope pengajuan yang ditolak.
     */
    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', 'ditolak');
    }

    /**
     * Scope pengajuan yang dibatalkan.
     */
    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', 'dibatalkan');
    }

    /**
     * Dapatkan objek FSM State saat ini.
     */
    public function state(): \App\States\Application\ApplicationState
    {
        return \App\States\Application\ApplicationState::fromApplication($this);
    }

    /**
     * Lakukan transisi status via State Pattern Engine.
     */
    public function transitionTo(string $targetState, ?User $actor = null, ?string $reason = null): self
    {
        return $this->state()->transitionTo($targetState, $actor, $reason);
    }
}

