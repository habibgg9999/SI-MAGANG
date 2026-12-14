<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DplConsultation extends Model
{
    use HasFactory;

    public const STATUS_PENDING  = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REVISION = 'revision';

    public const METHODS = [
        'tatap_muka' => 'Tatap Muka (Kampus)',
        'daring'     => 'Daring (Online / Video Call)',
    ];

    public const CATEGORIES = [
        'orientasi'        => 'Orientasi & Rencana Kerja',
        'progres_magang'   => 'Progres Pelaksanaan Magang',
        'bab_1_2'          => 'Penyusunan BAB I & BAB II',
        'bab_3_4'          => 'Perancangan & Pembahasan BAB III–IV',
        'revisi_laporan'   => 'Finalisasi & Revisi Laporan Akhir',
        'kendala_lapangan' => 'Diskusi Kendala Teknis / Lapangan',
    ];

    protected $fillable = [
        'application_id',
        'student_id',
        'dpl_id',
        'consultation_date',
        'method',
        'category',
        'topic',
        'student_notes',
        'attachment_file',
        'dpl_feedback',
        'status',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'consultation_date' => 'date',
            'reviewed_at'       => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(InternshipApplication::class, 'application_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function dpl(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dpl_id');
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? 'Tatap Muka (Kampus)';
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Progres Pelaksanaan Magang';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'ACC DPL',
            self::STATUS_REVISION => 'Perlu Tindak Lanjut',
            default               => 'Menunggu Respon DPL',
        };
    }
}
