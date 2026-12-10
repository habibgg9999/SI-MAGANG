<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InternshipReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_id',
        'user_id',
        'title',
        'report_file',
        'repo_url',
        'demo_url',
        'mentor_approval_status',
        'mentor_feedback',
        'mentor_approved_at',
        'dpl_approval_status',
        'dpl_feedback',
        'dpl_approved_at',
        'defense_status',
        'defense_date',
        'defense_room',
    ];

    protected function casts(): array
    {
        return [
            'mentor_approved_at' => 'datetime',
            'dpl_approved_at'    => 'datetime',
            'defense_date'       => 'datetime',
        ];
    }

    /**
     * Relasi ke pengajuan magang.
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(InternshipApplication::class, 'application_id');
    }

    /**
     * Relasi ke mahasiswa pengunggah.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Cek apakah laporan sudah disetujui Mentor Mitra.
     */
    public function isApprovedByMentor(): bool
    {
        return $this->mentor_approval_status === 'approved';
    }

    /**
     * Cek apakah laporan sudah disetujui DPL (syarat daftar sidang).
     */
    public function isApprovedByDpl(): bool
    {
        return $this->dpl_approval_status === 'approved';
    }

    /**
     * Cek apakah laporan sudah disetujui oleh kedua pembimbing.
     */
    public function isFullyApproved(): bool
    {
        return $this->dpl_approval_status === 'approved' && $this->mentor_approval_status === 'approved';
    }
}
