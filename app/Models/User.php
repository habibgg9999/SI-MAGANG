<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    /** Semua role yang valid di SIMAGANG v3.0 */
    public const ROLES = ['mahasiswa', 'koordinator', 'cdc', 'dpl', 'mentor_mitra', 'tu', 'kaprodi'];

    protected $fillable = [
        'username',
        'name',
        'email',
        'nim',
        'nip',
        'jabatan',
        'phone',
        'prodi',
        'angkatan',
        'semester',
        'sks_lulus',
        'ipk',
        'role',
        'is_active',
        'password',
        'avatar',
        'company_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'phone'             => 'encrypted',
            'semester'          => 'integer',
            'sks_lulus'         => 'integer',
            'ipk'               => 'float',
        ];
    }

    /**
     * Mutator Pengaman: Mencegah Mass Assignment & Privilege Escalation pada field 'role'.
     * Mahasiswa tidak dapat mengubah role-nya menjadi 'koordinator' via request tampering.
     */
    public function setRoleAttribute($value): void
    {
        $allowed = self::ROLES;
        // Hanya izinkan pengaturan role jika berjalan di console/seeder atau dilakukan oleh Koordinator resmi
        if (app()->runningInConsole() || (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isKoordinator())) {
            $this->attributes['role'] = in_array($value, $allowed) ? $value : 'mahasiswa';
        } elseif (!isset($this->attributes['role'])) {
            // Default pembuatan akun awal
            $this->attributes['role'] = in_array($value, ['mahasiswa', 'koordinator']) ? $value : 'mahasiswa';
        }
        // Jika user mahasiswa mencoba mengubah role saat sudah login, aksi diabaikan secara diam-diam (silent drop)
    }

    // ── Relasi Baru v3.0 ──────────────────────────────────────────────────────

    /**
     * Instansi tempat user bertugas sebagai Mentor Mitra (role: mentor_mitra).
     */
    public function mentorCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    /**
     * Dokumen persyaratan awal mahasiswa ini.
     */
    public function initialDocument(): HasOne
    {
        return $this->hasOne(InitialStudentDocument::class, 'user_id');
    }

    /**
     * Semua logbook harian yang ditulis mahasiswa ini.
     */
    public function logbooks(): HasMany
    {
        return $this->hasMany(DailyLogbook::class, 'user_id');
    }

    /**
     * Pengajuan magang di mana user ini ditugaskan sebagai DPL.
     */
    public function supervisedApplications(): HasMany
    {
        return $this->hasMany(InternshipApplication::class, 'dpl_id');
    }

    /**
     * Pengajuan magang di mana user ini ditugaskan sebagai Mentor Mitra.
     */
    public function mentoredApplications(): HasMany
    {
        return $this->hasMany(InternshipApplication::class, 'mentor_id');
    }

    /**
     * Penilaian magang yang diterima mahasiswa ini (sebagai student_id).
     */
    public function internshipEvaluations(): HasMany
    {
        return $this->hasMany(InternshipEvaluation::class, 'student_id');
    }

    /**
     * Pengaduan darurat yang dilaporkan mahasiswa ini.
     */
    public function emergencyComplaints(): HasMany
    {
        return $this->hasMany(EmergencyComplaint::class, 'user_id');
    }

    /**
     * Relasi ke kelompok yang dipimpin oleh user ini.
     */
    public function ledGroups(): HasMany
    {
        return $this->hasMany(Group::class, 'leader_id');
    }

    /**
     * Relasi ke data keanggotaan kelompok (pivot model).
     */
    public function groupMembers(): HasMany
    {
        return $this->hasMany(GroupMember::class, 'user_id');
    }

    /**
     * Relasi many-to-many ke kelompok magang yang diikuti.
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_members', 'user_id', 'group_id')
            ->withPivot(['id', 'status', 'joined_at'])
            ->withTimestamps();
    }

    /**
     * Relasi kelompok dengan status aktif.
     */
    public function activeGroups(): BelongsToMany
    {
        return $this->groups()->wherePivot('status', 'aktif');
    }

    /**
     * Relasi ke postingan forum yang dibuat oleh user ini.
     */
    public function forumPosts(): HasMany
    {
        return $this->hasMany(ForumPost::class, 'user_id');
    }

    /**
     * Relasi ke pengajuan instansi baru yang diajukan user (mahasiswa).
     */
    public function companyRequests(): HasMany
    {
        return $this->hasMany(CompanyRequest::class, 'requested_by');
    }

    /**
     * Relasi ke pengajuan instansi yang ditinjau oleh user (koordinator).
     */
    public function reviewedCompanyRequests(): HasMany
    {
        return $this->hasMany(CompanyRequest::class, 'reviewed_by');
    }

    /**
     * Relasi ke perusahaan yang ditambahkan atas usulan user.
     */
    public function requestedCompanies(): HasMany
    {
        return $this->hasMany(Company::class, 'requested_by');
    }

    /**
     * Relasi ke riwayat perubahan status pendaftaran magang yang dilakukan user.
     */
    public function applicationStatusLogs(): HasMany
    {
        return $this->hasMany(ApplicationStatusLog::class, 'changed_by');
    }

    /**
     * Cek apakah role koordinator.
     */
    public function isKoordinator(): bool
    {
        return $this->role === 'koordinator';
    }

    /**
     * Cek apakah role mahasiswa.
     */
    public function isMahasiswa(): bool
    {
        return $this->role === 'mahasiswa';
    }

    public function isCdc(): bool          { return $this->role === 'cdc'; }
    public function isDpl(): bool          { return $this->role === 'dpl'; }
    public function isMentorMitra(): bool  { return $this->role === 'mentor_mitra'; }
    public function isTu(): bool           { return $this->role === 'tu'; }
    public function isKaprodi(): bool      { return $this->role === 'kaprodi'; }

    /**
     * Apakah user memiliki akses panel admin/koordinasi?
     */
    public function hasAdminAccess(): bool
    {
        return in_array($this->role, ['koordinator', 'cdc', 'tu', 'kaprodi']);
    }

    /**
     * Label role dalam Bahasa Indonesia untuk UI.
     */
    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            'mahasiswa'    => 'Mahasiswa',
            'koordinator'  => 'Koordinator Magang',
            'cdc'          => 'CDC (Career Development Center)',
            'dpl'          => 'Dosen Pembimbing Lapangan',
            'mentor_mitra' => 'Mentor Industri / Mitra',
            'tu'           => 'Tata Usaha / Administrasi',
            'kaprodi'      => 'Kepala Program Studi',
            default        => ucfirst($this->role),
        };
    }

    /**
     * Dapatkan kelompok aktif saat ini (jika ada).
     */
    public function currentActiveGroup(): ?Group
    {
        return $this->activeGroups()->where('groups.is_active', true)->first();
    }

    /**
     * Cek apakah user sudah tergabung dalam suatu kelompok aktif.
     */
    public function hasActiveGroup(): bool
    {
        return $this->currentActiveGroup() !== null;
    }

    /**
     * Cek kelayakan magang berdasarkan SOP akademik:
     * Minimal Semester 5 dan SKS Kumulatif >= 80.
     */
    public function isEligibleForInternship(): bool
    {
        return $this->isMahasiswa()
            && ($this->semester ?? 0) >= 5
            && ($this->sks_lulus ?? 0) >= 80;
    }

    /**
     * Ringkasan akademik format singkat untuk ditampilkan di UI.
     * Contoh: "Informatika '22 • Sem 6 • IPK 3.55"
     */
    public function getAcademicSummaryAttribute(): string
    {
        if (!$this->isMahasiswa()) {
            return $this->jabatan ?? 'Koordinator Magang';
        }

        // Hapus awalan gelar prodi (S1, D3, D4, dst.)
        $prodi    = preg_replace('/^(S[1-3]|D[3-4])\s+/i', '', $this->prodi ?? '-');
        $angkatan = $this->angkatan ? "'" . substr($this->angkatan, -2) : '-';
        $semester = $this->semester ?? '-';
        $ipk      = $this->ipk !== null ? number_format((float) $this->ipk, 2) : '0.00';

        return "{$prodi} {$angkatan} • Sem {$semester} • IPK {$ipk}";
    }
}
