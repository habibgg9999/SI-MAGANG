<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model Penilaian / Evaluasi Akhir Magang.
 *
 * Komponen nilai:
 *   - 50% dari Mentor Mitra   : softskills_score + hardskills_score
 *   - 50% dari DPL            : logbook_score + report_score + defense_score
 *
 * Nilai akhir gabungan → Huruf Mutu → Konversi SKS MBKM.
 */
class InternshipEvaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_id',
        'student_id',
        // Mentor Mitra
        'mentor_softskills_score',
        'mentor_hardskills_score',
        'mentor_final_score',
        'mentor_notes',
        'mentor_evaluated_at',
        // DPL
        'dpl_logbook_score',
        'dpl_report_score',
        'dpl_defense_score',
        'dpl_final_score',
        'dpl_evaluated_at',
        // Hasil Akhir
        'final_combined_score',
        'grade_letter',
        'mbkm_credits_converted',
        'is_synced_to_siakad',
    ];

    protected function casts(): array
    {
        return [
            'mentor_softskills_score'  => 'integer',
            'mentor_hardskills_score'  => 'integer',
            'mentor_final_score'       => 'float',
            'mentor_evaluated_at'      => 'datetime',
            'dpl_logbook_score'        => 'integer',
            'dpl_report_score'         => 'integer',
            'dpl_defense_score'        => 'integer',
            'dpl_final_score'          => 'float',
            'dpl_evaluated_at'         => 'datetime',
            'final_combined_score'     => 'float',
            'mbkm_credits_converted'   => 'integer',
            'is_synced_to_siakad'      => 'boolean',
        ];
    }

    // ── Konstanta Huruf Mutu ─────────────────────────────────────────────────

    /**
     * Konversi nilai angka → huruf mutu.
     * Standar: A ≥ 85 | B ≥ 70 | C ≥ 55 | D ≥ 40 | E < 40
     */
    public static function resolveGrade(float $score): string
    {
        return match (true) {
            $score >= 85 => 'A',
            $score >= 80 => 'AB',
            $score >= 70 => 'B',
            $score >= 65 => 'BC',
            $score >= 55 => 'C',
            $score >= 40 => 'D',
            default      => 'E',
        };
    }

    // ── Relasi ───────────────────────────────────────────────────────────────

    /**
     * Pengajuan magang yang dievaluasi.
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(InternshipApplication::class, 'application_id');
    }

    /**
     * Mahasiswa yang dinilai.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopeFullyEvaluated(Builder $query): Builder
    {
        return $query->whereNotNull('mentor_evaluated_at')
                     ->whereNotNull('dpl_evaluated_at')
                     ->whereNotNull('final_combined_score');
    }

    public function scopeSyncedToSiakad(Builder $query): Builder
    {
        return $query->where('is_synced_to_siakad', true);
    }

    public function scopePendingSiakadSync(Builder $query): Builder
    {
        return $query->where('is_synced_to_siakad', false)
                     ->whereNotNull('final_combined_score');
    }

    // ── Computed / Helper Methods ─────────────────────────────────────────────

    /**
     * Hitung & simpan nilai akhir mentor (rata-rata softskills + hardskills).
     */
    public function computeMentorFinalScore(): float
    {
        $scores = array_filter([
            $this->mentor_softskills_score,
            $this->mentor_hardskills_score,
        ], fn($v) => $v !== null);

        return count($scores) ? round(array_sum($scores) / count($scores), 2) : 0.0;
    }

    /**
     * Hitung & simpan nilai akhir DPL (rata-rata logbook + report + defense).
     */
    public function computeDplFinalScore(): float
    {
        $scores = array_filter([
            $this->dpl_logbook_score,
            $this->dpl_report_score,
            $this->dpl_defense_score,
        ], fn($v) => $v !== null);

        return count($scores) ? round(array_sum($scores) / count($scores), 2) : 0.0;
    }

    /**
     * Hitung nilai gabungan akhir = 50% mentor + 50% DPL.
     */
    public function computeFinalCombinedScore(): float
    {
        $mentor = $this->mentor_final_score ?? $this->computeMentorFinalScore();
        $dpl    = $this->dpl_final_score    ?? $this->computeDplFinalScore();

        return round(($mentor * 0.5) + ($dpl * 0.5), 2);
    }

    /**
     * Kalkulasikan nilai yang sudah tersedia & simpan ke database.
     * Tidak mengisi 0.0 atau final_combined_score/grade_letter apabila baru satu penilai yang menginput.
     */
    public function calculateAndSave(): self
    {
        $hasMentor = $this->mentor_softskills_score !== null || $this->mentor_hardskills_score !== null;
        $hasDpl    = $this->dpl_logbook_score !== null || $this->dpl_report_score !== null || $this->dpl_defense_score !== null;

        $this->mentor_final_score = $hasMentor ? $this->computeMentorFinalScore() : null;
        $this->dpl_final_score    = $hasDpl ? $this->computeDplFinalScore() : null;

        if ($hasMentor && $hasDpl) {
            $this->final_combined_score = $this->computeFinalCombinedScore();
            $this->grade_letter         = self::resolveGrade($this->final_combined_score);
        } else {
            $this->final_combined_score = null;
            $this->grade_letter         = null;
        }

        $this->save();

        return $this;
    }

    /**
     * Label huruf mutu dengan bobot poin MBKM.
     */
    public function getGradeSummaryAttribute(): string
    {
        $grade = $this->grade_letter ?? '-';
        $score = $this->final_combined_score !== null
            ? number_format($this->final_combined_score, 2)
            : '-';
        $sks   = $this->mbkm_credits_converted ?? 20;

        return "Nilai {$score} → {$grade} ({$sks} SKS MBKM)";
    }

    /**
     * Apakah evaluasi sudah lengkap dari kedua pihak (mentor & DPL)?
     */
    public function isFullyEvaluated(): bool
    {
        return $this->mentor_evaluated_at !== null
            && $this->dpl_evaluated_at    !== null
            && $this->final_combined_score !== null;
    }
}
