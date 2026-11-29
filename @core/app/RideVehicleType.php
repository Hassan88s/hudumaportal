<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A kind of vehicle somebody rides for: motorbike, car, rickshaw.
 *
 * Rows rather than an enum, because an admin renames these for passengers
 * and may want a fourth one day. Code matches on `slug`, which does not
 * change when the display name does.
 */
class RideVehicleType extends Model
{
    use HasFactory;

    protected $table = 'ride_vehicle_types';

    protected $fillable = [
        'slug',
        'name',
        'status',
        'sort_order',
    ];

    protected $casts = [
        'status'     => 'integer',
        'sort_order' => 'integer',
    ];

    public function packages()
    {
        return $this->hasMany(RidePackage::class, 'vehicle_type_id')->orderBy('sort_order');
    }

    public function riders()
    {
        return $this->hasMany(Rider::class, 'vehicle_type_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    /** Every category in display order, active or not — the admin screen shows all. */
    public static function ordered()
    {
        return static::orderBy('sort_order')->orderBy('id')->get();
    }
}
