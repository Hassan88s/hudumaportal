<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * What a rider has offered to carry a passenger for.
 *
 * A passenger posts a trip with the platform's estimate held from their
 * wallet. Riders nearby send an offer: their own price for that trip. The
 * passenger picks one, and the fare on the trip becomes that offer's fare.
 *
 * One row per rider per trip. A rider who wants a different price edits the
 * offer they already sent rather than sending a second, so the passenger
 * never sees two figures from the same person.
 */
class RideOffer extends Model
{
    use HasFactory;

    public const PENDING   = 0;
    public const ACCEPTED  = 1;
    public const DECLINED  = 2;
    public const WITHDRAWN = 3;
    public const EXPIRED   = 4;

    protected $table = 'ride_offers';

    protected $fillable = [
        'ride_id',
        'rider_id',
        'fare',
        'note',
        'eta_min',
        'status',
    ];

    protected $casts = [
        'ride_id'  => 'integer',
        'rider_id' => 'integer',
        'fare'     => 'float',
        'eta_min'  => 'integer',
        'status'   => 'integer',
    ];

    public function ride()
    {
        return $this->belongsTo(Ride::class, 'ride_id');
    }

    public function rider()
    {
        return $this->belongsTo(Rider::class, 'rider_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function statusLabel(): string
    {
        return [
            self::PENDING   => __('Waiting for the passenger'),
            self::ACCEPTED  => __('Accepted'),
            self::DECLINED  => __('Passenger chose another rider'),
            self::WITHDRAWN => __('Withdrawn'),
            self::EXPIRED   => __('Trip closed'),
        ][$this->status] ?? __('Unknown');
    }

    public function scopePending($query)
    {
        return $query->where('status', self::PENDING);
    }
}
