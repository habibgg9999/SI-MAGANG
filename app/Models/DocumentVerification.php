<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentVerification extends Model
{
    use HasFactory;

    protected $fillable = [
        'verification_code',
        'document_type',
        'document_title',
        'document_number',
        'user_id',
        'student_name',
        'student_nim',
        'student_prodi',
        'company_name',
        'signatory_name',
        'signatory_nip',
        'signatory_title',
        'metadata',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata'  => 'array',
            'issued_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke user / mahasiswa pemilik dokumen.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Label tipe dokumen dalam Bahasa Indonesia.
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->document_type) {
            'surat_pengantar'     => 'Surat Pengantar Magang CDC',
            'surat_pengantar_cdc' => 'Surat Pengantar Magang CDC',
            'surat_tugas_dpl'     => 'Surat Tugas Dosen Pembimbing Lapangan',
            'berita_acara_nilai'  => 'Berita Acara Penilaian Magang',
            'rekap_akademik'      => 'Rekapitulasi Evaluasi Akademik Kaprodi',
            'logbook', 'rekap_logbook' => 'Rekap E-Logbook Magang Harian',
            'transkrip_magang'    => 'Transkrip Nilai Magang Mahasiswa',
            default               => ucfirst(str_replace('_', ' ', $this->document_type)),
        };
    }
}
