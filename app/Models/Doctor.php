<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    protected $fillable = ['user_id', 'bio', 'appointment_duration', 'is_active'];

    protected function casts(): array
    {
        return [
            'appointment_duration' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function specialties(): BelongsToMany
    {
        return $this->belongsToMany(Specialty::class, 'doctor_specialty');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function medicalRecords(): HasMany
    {
        return $this->hasMany(MedicalRecord::class);
    }


    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }


    public function scopeForSpecialty(Builder $query, ?int $specialtyId): Builder
    {
        return $specialtyId
            ? $query->whereHas('specialties', fn($q) => $q->where('specialties.id', $specialtyId))
            : $query;
    }
}
