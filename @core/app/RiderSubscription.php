<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A package a rider has bought.
 *
 * The terms are copied from the package at the moment of purchase rather
 * than read back through it. An admin who raises a price or cuts a limit
 * next month changes what is on sale, never what somebody already paid for.
 */
class RiderSubscription extends Model
{
    use HasFactory;

    public const ACTIVE    = 1;
    public const USED_UP   = 2;
    public const EXPIRED   = 3;
    public const CANCELLED = 4;

    protected $table = 'rider_subscriptions';

    protected $fillable = [
        'rider_id',
        'package_id',
        'vehicle_type_id',
        'package_name',
        'price_paid',
        'ride_limit',
        'rides_used',
        'starts_at',
        'ends_at',
        'status',
    ];

    protected $casts = [
        'price_paid' => 'decimal:2',
        'ride_limit' => 'integer',
        'rides_used' => 'integer',
        'status'     => 'integer',
        'starts_at'  => 'datetime',
        'ends_at'    => 'datetime',
    ];

    public function rider()
    {
        return $this->belongsTo(Rider::class, 'rider_id');
    }

    public function package()
    {
        return $this->belongsTo(RidePackage::class, 'package_id');
    }

    public function vehicleType()
    {
        return $this->belongsTo(RideVehicleType::class, 'vehicle_type_id');
    }

    public function isUnlimited(): bool
    {
        return (int) $this->ride_limit === 0;
    }

    public function ridesLeft(): ?int
    {
        return $this->isUnlimited()
            ? null
            : max(0, $this->ride_limit - $this->rides_used);
    }

    /**
     * Whether a date has run out on this subscription.
     *
     * Packages are sold by the trip, not by the week: ends_at is left null
     * and a package lasts until its trips are gone, however long that
     * takes. The check stays for subscriptions sold before that was decided,
     * which do carry a date and are still honoured on their own terms.
     */
    public function hasExpired(): bool
    {
        return $this->ends_at !== null && $this->ends_at->isPast();
    }

    /**
     * Whether this subscription still entitles the rider to take a trip.
     *
     * Both the clock and the counter are checked here rather than trusting
     * `status`: a subscription expires by time passing, which nothing is
     * watching for, so the row can still say active long after it is not.
     */
    public function isUsable(): bool
    {
        if ((int) $this->status !== self::ACTIVE) {
            return false;
        }

        if ($this->hasExpired()) {
            return false;
        }

        return $this->isUnlimited() || $this->rides_used < $this->ride_limit;
    }

    public function statusLabel(): string
    {
        return [
            self::ACTIVE    => __('Active'),
            self::USED_UP   => __('Used up'),
            self::EXPIRED   => __('Expired'),
            self::CANCELLED => __('Cancelled'),
        ][(int) $this->status] ?? __('Unknown');
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::ACTIVE);
    }
}
