<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'price',
        'duration',
        'is_active',
    ];

    public function staff()
    {
        return $this->belongsToMany(Staff::class, 'staff_service')
            ->withPivot('custom_duration')
            ->withTimestamps();
    }

    /**
     * Durata effettiva in minuti per un barbiere: usa la durata personalizzata
     * (staff_service.custom_duration) se impostata, altrimenti quella standard.
     */
    public function durationForStaff(?int $staffId): int
    {
        if (! $staffId) {
            return (int) $this->duration;
        }

        $custom = \Illuminate\Support\Facades\DB::table('staff_service')
            ->where('service_id', $this->getKey())
            ->where('staff_id', $staffId)
            ->value('custom_duration');

        return (int) ($custom ?: $this->duration);
    }

    public function bookings()
{
    return $this->hasMany(Booking::class);
}

public function userRestrictions()
{
    return $this->hasMany(UserServiceRestriction::class);
}
}
