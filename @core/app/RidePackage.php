<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * What a rider buys to be allowed to carry passengers.
 *
 * A package belongs to one vehicle category and says three things: what it
 * costs, how many trips it is good for, and how long it lasts. A ride_limit
 * of 0 means no limit — it is a common enough package to be worth a value
 * rather than a nullable column everything has to test for.
 *
 * Editing a package never changes a subscription somebody already bought;
 * RiderSubscription keeps its own copy of the terms.
 */
class RidePackage extends Model
{
    use HasFactory;

    protected $table = 'ride_packages';

    protected $fillable = [
        'vehicle_type_id',
        'name',
        'price',
        'ride_limit',
        'duration_days',
        'description',
        'status',
        'sort_order',
    ];

    protected $casts = [
        'price'         => 'decimal:2',
        'ride_limit'    => 'integer',
        'duration_days' => 'integer',
        'status'        => 'integer',
        'sort_order'    => 'integer',
    ];

    public function vehicleType()
    {
        return $this->belongsTo(RideVehicleType::class, 'vehicle_type_id');
    }

    public function subscriptions()
    {
        return $this->hasMany(RiderSubscription::class, 'package_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    public function isUnlimited(): bool
    {
        return (int) $this->ride_limit === 0;
    }

    /** How the limit reads on a screen, so no view has to special-case 0. */
    public function limitLabel(): string
    {
        return $this->isUnlimited()
            ? __('No limit')
            : trans_choice('{1} :count trip|[2,*] :count trips', $this->ride_limit, ['count' => $this->ride_limit]);
    }
}
