<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A user who has applied to carry passengers.
 *
 * One row per user. The row exists from the moment somebody applies, so
 * "has a rider row" means "has applied", not "is allowed to ride" — that is
 * what status says.
 */
class Rider extends Model
{
    use HasFactory;

    public const PENDING   = 0;
    public const APPROVED  = 1;
    public const REJECTED  = 2;
    public const SUSPENDED = 3;

    protected $fillable = [
        'user_id',
        'status',
        'vehicle_type_id',
        'full_name',
        'phone',
        'national_id',
        'national_id_photo',
        'licence_number',
        'licence_expiry',
        'licence_photo',
        'bike_plate',
        'bike_model',
        'bike_photo',
        'bike_reg_photo',
        'insurance_photo',
        'rejection_reason',
        'submitted_at',
        'approved_at',
        'approved_by',
        'is_online',
        'last_lat',
        'last_lng',
        'last_location_at',
        'total_trips',
        'free_rides_used',
        'base_fare',
        'per_km',
        'pricing_set_at',
        'rating_sum',
        'rating_count',
    ];

    protected $casts = [
        'user_id'          => 'integer',
        'status'           => 'integer',
        'is_online'        => 'boolean',
        'total_trips'      => 'integer',
        'free_rides_used'  => 'integer',
        'base_fare'        => 'float',
        'per_km'           => 'float',
        'pricing_set_at'   => 'datetime',
        'rating_sum'       => 'integer',
        'rating_count'     => 'integer',
        'licence_expiry'   => 'date',
        'submitted_at'     => 'datetime',
        'approved_at'      => 'datetime',
        'last_location_at' => 'datetime',
    ];

    /**
     * What this rider drives.
     *
     * Nullable: riders approved before categories existed were backfilled to
     * motorbike, but an application made while the categories are being set
     * up could still arrive without one.
     */
    public function vehicleType()
    {
        return $this->belongsTo(RideVehicleType::class, 'vehicle_type_id');
    }

    /** The package this rider is currently riding on, if any. */
    public function subscriptions()
    {
        return $this->hasMany(RiderSubscription::class, 'rider_id');
    }

    public function activeSubscription()
    {
        return $this->subscriptions()
            ->where('status', RiderSubscription::ACTIVE)
            ->orderByDesc('id')
            ->first();
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isApproved(): bool
    {
        return $this->status === self::APPROVED;
    }

    /**
     * Only an approved rider can be online, so suspending somebody mid-shift
     * takes them off the map without a second flag to remember.
     */
    public function isAvailable(): bool
    {
        return $this->isApproved() && $this->is_online;
    }

    public function statusLabel(): string
    {
        return [
            self::PENDING   => __('Waiting for approval'),
            self::APPROVED  => __('Approved'),
            self::REJECTED  => __('Not approved'),
            self::SUSPENDED => __('Suspended'),
        ][$this->status] ?? __('Unknown');
    }

    public function averageRating(): float
    {
        return $this->rating_count > 0
            ? round($this->rating_sum / $this->rating_count, 2)
            : 0.0;
    }

    /**
     * Whether this rider's ratings are bad enough to be worth a look.
     *
     * Needs a handful of ratings before it says anything: one passenger
     * having a bad morning is not a pattern, and a rider on their second
     * trip should not be flagged because somebody tapped one star.
     */
    public function isPoorlyRated(float $below, int $minRatings = 5): bool
    {
        return $this->rating_count >= $minRatings
            && $this->averageRating() > 0
            && $this->averageRating() < $below;
    }

    /** Documents the application cannot be submitted without. */
    public static function requiredDocuments(): array
    {
        return ['national_id_photo', 'licence_photo', 'bike_reg_photo'];
    }

    public function missingDocuments(): array
    {
        return array_values(array_filter(
            self::requiredDocuments(),
            fn ($field) => empty($this->{$field})
        ));
    }
    /* ------------------------------------------------- the free trial */

    /**
     * How many free trips this rider has left.
     *
     * A rider starts out with a handful of trips they do not need a package
     * for, so they can earn something before being asked to spend anything.
     * The allowance is counted in trips completed, not days: somebody who
     * signs up and rides nothing has used none of it.
     */
    public function freeRidesLeft(): int
    {
        $allowance = (int) (get_static_option('ride_free_trial_rides') ?? 3);

        return max(0, $allowance - (int) $this->free_rides_used);
    }

    public function hasFreeRides(): bool
    {
        return $this->freeRidesLeft() > 0;
    }

    /* ----------------------------------------------------- own pricing */

    /** Whether this rider has set a price of their own. */
    public function hasOwnPricing(): bool
    {
        return $this->base_fare !== null && $this->per_km !== null;
    }

    /**
     * This rider's price for a trip of the given length, or null when they
     * have not set one and the platform's figure should stand.
     */
    public function priceFor(float $km): ?float
    {
        if (! $this->hasOwnPricing()) {
            return null;
        }

        return round((float) $this->base_fare + ((float) $this->per_km * $km), 2);
    }

    public function offers()
    {
        return $this->hasMany(RideOffer::class, 'rider_id');
    }


}
