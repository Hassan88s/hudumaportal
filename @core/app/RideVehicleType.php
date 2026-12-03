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
    /**
     * A line-awesome class for this category.
     *
     * Matched on slug rather than name, because an admin renaming
     * "Motorbike" to "Boda" should not turn the icon into the default. An
     * unknown slug gets the neutral one: a new category is better off
     * without a picture than wearing somebody else's.
     */
    public function icon(): string
    {
        return [
            'motorbike' => 'las la-motorcycle',
            'bike'      => 'las la-motorcycle',
            'boda'      => 'las la-motorcycle',
            'car'       => 'las la-car-side',
            'taxi'      => 'las la-taxi',
            'rickshaw'  => 'las la-shuttle-van',
            'tuktuk'    => 'las la-shuttle-van',
            'bajaji'    => 'las la-shuttle-van',
            'van'       => 'las la-shuttle-van',
            'truck'     => 'las la-truck',
        ][$this->slug] ?? 'las la-taxi';
    }

    /**
     * The category name for use inside a sentence, lower-cased unless it
     * reads as a proper noun. "Photo of the car", not "Photo of the Car".
     */
    public function inlineName(): string
    {
        $name = __($this->name);

        return $name === ucfirst(strtolower($name)) ? strtolower($name) : $name;
    }

}
