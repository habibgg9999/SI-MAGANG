<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Logbook Harian Mahasiswa.
 *
 * Mahasiswa mengisi laporan kegiatan setiap hari.
 * Mentor Mitra mengakui (acknowledge) setiap entri.
 */
class DailyLogbook extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_id',
        'user_id',
        'date',
        'time_in',
        'time_out',
        'attendance_status',
        'activity_description',
        'photo_proof',
        'is_acknowledged',
    ];

    protected function casts(): array
    {
        return [
            'date'           => 'date',
            'is_acknowledged' => 'boolean',
        ];
    }

    // ── Konstanta Kehadiran ───────────────────────────────────────────────────

    public const ATTENDANCE_HADIR = 'hadir';
    public const ATTENDANCE_IZIN  = 'izin';
    public const ATTENDANCE_SAKIT = 'sakit';

    // ── Relasi ───────────────────────────────────────────────────────────────

    /**
     * Pengajuan magang terkait logbook ini.
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(InternshipApplication::class, 'application_id');
    }

    /**
     * Mahasiswa pemilik logbook.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    /**
     * Filter logbook yang sudah diakui mentor.
     */
    public function scopeAcknowledged(Builder $query): Builder
    {
        return $query->where('is_acknowledged', true);
    }

    /**
     * Filter logbook yang belum diakui mentor.
     */
    public function scopePendingAcknowledgement(Builder $query): Builder
    {
        return $query->where('is_acknowledged', false);
    }

    /**
     * Filter berdasarkan status kehadiran.
     */
    public function scopeByAttendance(Builder $query, string $status): Builder
    {
        return $query->where('attendance_status', $status);
    }

    /**
     * Filter logbook dalam rentang tanggal.
     */
    public function scopeInDateRange(Builder $query, string $from, string $to): Builder
    {
        return $query->whereBetween('date', [$from, $to]);
    }

    // ── Helper Methods ────────────────────────────────────────────────────────

    /**
     * Hitung durasi kehadiran dalam menit (jika time_in & time_out tersedia).
     */
    public function getDurationMinutesAttribute(): ?int
    {
        if (!$this->time_in || !$this->time_out) {
            return null;
        }

        $in  = \Carbon\Carbon::createFromTimeString($this->time_in);
        $out = \Carbon\Carbon::createFromTimeString($this->time_out);

        return max(0, (int) $in->diffInMinutes($out, false));
    }

    /**
     * Label kehadiran dalam Bahasa Indonesia.
     */
    public function getAttendanceLabelAttribute(): string
    {
        return match ($this->attendance_status) {
            self::ATTENDANCE_HADIR => 'Hadir',
            self::ATTENDANCE_IZIN  => 'Izin',
            self::ATTENDANCE_SAKIT => 'Sakit',
            default                => '-',
        };
    }
}
