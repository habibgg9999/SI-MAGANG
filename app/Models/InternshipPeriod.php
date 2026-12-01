<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InternshipPeriod extends Model
{
    protected $fillable = [
        'name',
        'academic_year',
        'registration_start',
        'registration_end',
        'internship_start',
        'internship_end',
        'min_sks',
        'min_semester',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'registration_start' => 'date',
            'registration_end'   => 'date',
            'internship_start'   => 'date',
            'internship_end'     => 'date',
            'min_sks'            => 'integer',
            'min_semester'       => 'integer',
            'is_active'          => 'boolean',
        ];
    }

    public static function currentActive(): ?self
    {
        return self::where('is_active', true)->latest('id')->first();
    }

    public function isRegistrationOpen(): bool
    {
        $today = now()->startOfDay();
        return $this->is_active
            && $today->greaterThanOrEqualTo($this->registration_start)
            && $today->lessThanOrEqualTo($this->registration_end);
    }
}
