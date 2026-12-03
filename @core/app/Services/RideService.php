<?php

namespace App\Services;

use App\Exceptions\RideException;
use App\Ride;
use App\RideOffer;
use App\RidePackage;
use App\Rider;
use App\RiderSubscription;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Wallet\Entities\Wallet;
use Modules\Wallet\Entities\WalletHistory;

/**
 * Everything a trip does, in one place.
 *
 * Two rules shape this class.
 *
 * The first is that the fare is fixed. A passenger is quoted a price before
 * they book, and that is the price charged — no surprise at the end, no
 * recalculation from the route actually taken. Riders do not haggle.
 *
 * The second is that the money is taken up front. The fare leaves the
 * passenger's wallet when the trip is booked and sits there until the trip
 * closes, at which point it either reaches the rider or goes back. That is
 * the only way a wallet-only marketplace can promise a rider they will be
 * paid for a trip they have already made.
 */
class RideService
{
    /* ------------------------------------------------------------ settings */

    public function settings(): array
    {
        return [
            'enabled'     => get_static_option('ride_enabled') == '1',
            'base'        => (float) get_static_option('ride_base_fare'),
            'per_km'      => (float) get_static_option('ride_price_per_km'),
            'per_minute'  => (float) get_static_option('ride_price_per_minute'),
            'minimum'     => (float) get_static_option('ride_minimum_fare'),
            'radius_km'   => (float) (get_static_option('ride_search_radius_km') ?: 5),
            'timeout'     => (int) (get_static_option('ride_request_timeout') ?: 180),
            'cancel_fee'  => (float) get_static_option('ride_cancellation_fee'),
            'road_factor' => (float) (get_static_option('ride_road_factor') ?: 1.35),
            'avg_speed'   => (float) (get_static_option('ride_avg_speed_kmh') ?: 20),
            'rounding'    => (float) (get_static_option('ride_fare_rounding') ?: 1),
            'free_trial'  => (int) (get_static_option('ride_free_trial_rides') ?? 3),
            'rider_price' => get_static_option('ride_rider_pricing_enabled') == '1',
            'offer_min'   => (float) (get_static_option('ride_offer_min_multiplier') ?: 0.6),
            'offer_max'   => (float) (get_static_option('ride_offer_max_multiplier') ?: 1.6),
        ];
    }

    public function currency(): string
    {
        return get_static_option('currency_symbol') ?: 'TZS';
    }

    /* --------------------------------------------------------------- quote */

    /**
     * What this trip would cost.
     *
     * The straight line between the two points is stretched by the road
     * factor, because no street runs as the crow flies, and the time comes
     * from an assumed average speed rather than from live traffic — this has
     * to produce an answer before the trip exists, with nothing to measure.
     */
    public function quote(float $plat, float $plng, float $dlat, float $dlng): array
    {
        $s = $this->settings();

        $straight = Ride::haversineKm($plat, $plng, $dlat, $dlng);
        $distance = round($straight * max(1.0, $s['road_factor']), 2);

        $speed   = $s['avg_speed'] > 0 ? $s['avg_speed'] : 20;
        $minutes = (int) max(1, ceil(($distance / $speed) * 60));

        $raw = $s['base']
            + ($s['per_km'] * $distance)
            + ($s['per_minute'] * $minutes);

        $fare = max($s['minimum'], $raw);

        // Round up to a note people actually carry, so a fare is never an
        // awkward figure nobody can make change for.
        $fare = $s['rounding'] > 1
            ? ceil($fare / $s['rounding']) * $s['rounding']
            : round($fare, 2);

        return [
            'distance_km'  => $distance,
            'duration_min' => $minutes,
            'fare'         => (float) $fare,
            'currency'     => $this->currency(),
            'breakdown'    => [
                'base'            => $s['base'],
                'distance'        => round($s['per_km'] * $distance, 2),
                'time'            => round($s['per_minute'] * $minutes, 2),
                'minimum'         => $s['minimum'],
                'applied_minimum' => $raw < $s['minimum'],
            ],
        ];
    }

    /* -------------------------------------------------------------- wallet */

    public function walletBalance(int $userId): float
    {
        return (float) (Wallet::where('buyer_id', $userId)->value('balance') ?? 0);
    }

    /**
     * Take money out of a wallet.
     *
     * The balance is read inside the transaction with a row lock, so two
     * requests cannot both see enough money and both spend it.
     */
    protected function debit(int $userId, float $amount, string $gateway, string $action): WalletHistory
    {
        $wallet = Wallet::firstOrCreate(
            ['buyer_id' => $userId],
            ['balance' => 0, 'status' => 1]
        );

        $locked = (float) DB::table('wallets')->where('id', $wallet->id)
            ->lockForUpdate()->value('balance');

        if ($locked + 0.001 < $amount) {
            throw new RideException(__('There is not enough money in your wallet.'));
        }

        DB::table('wallets')->where('id', $wallet->id)->update([
            'balance'    => $locked - $amount,
            'updated_at' => now(),
        ]);

        return WalletHistory::create([
            'buyer_id'        => $userId,
            'amount'          => $amount,
            'payment_gateway' => $gateway,
            'payment_status'  => 'complete',
            'status'          => 1,
            'Action'          => $action,
        ]);
    }

    protected function credit(int $userId, float $amount, string $gateway, string $action): ?WalletHistory
    {
        if ($amount <= 0) {
            return null;
        }

        $wallet = Wallet::firstOrCreate(
            ['buyer_id' => $userId],
            ['balance' => 0, 'status' => 1]
        );

        DB::table('wallets')->where('id', $wallet->id)->update([
            'balance'    => DB::raw('balance + ' . (float) $amount),
            'updated_at' => now(),
        ]);

        return WalletHistory::create([
            'buyer_id'        => $userId,
            'amount'          => $amount,
            'payment_gateway' => $gateway,
            'payment_status'  => 'complete',
            'status'          => 1,
            'Action'          => $action,
        ]);
    }

    /* ----------------------------------------------------------- passenger */

    /** The trip a passenger is in the middle of, if any. */
    public function activeRideFor(int $userId): ?Ride
    {
        $this->expireStale();

        return Ride::with('rider.user')
            ->where('passenger_id', $userId)
            ->live()
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Book a trip.
     *
     * The fare is quoted again here rather than trusted from the form: the
     * price has to come from the settings in force at this moment, not from
     * whatever a browser was told, or from whatever a browser chose to send.
     */
    public function book(int $passengerId, array $input): Ride
    {
        $s = $this->settings();

        if (! $s['enabled']) {
            throw new RideException(__('Ride booking is not available right now.'));
        }

        if ($this->activeRideFor($passengerId)) {
            throw new RideException(__('You already have a trip in progress.'));
        }

        $quote = $this->quote(
            (float) $input['pickup_lat'],
            (float) $input['pickup_lng'],
            (float) $input['dropoff_lat'],
            (float) $input['dropoff_lng']
        );

        if ($quote['distance_km'] <= 0.05) {
            throw new RideException(__('Pick-up and drop-off are the same place.'));
        }

        return DB::transaction(function () use ($passengerId, $input, $quote) {
            $ride = Ride::create([
                'passenger_id'    => $passengerId,
                'status'          => Ride::SEARCHING,
                'pickup_address'  => $input['pickup_address'] ?? null,
                'pickup_lat'      => $input['pickup_lat'],
                'pickup_lng'      => $input['pickup_lng'],
                'dropoff_address' => $input['dropoff_address'] ?? null,
                'dropoff_lat'     => $input['dropoff_lat'],
                'dropoff_lng'     => $input['dropoff_lng'],
                'distance_km'     => $quote['distance_km'],
                'duration_min'    => $quote['duration_min'],
                'fare'            => $quote['fare'],
                // What the platform said the trip was worth. The fare above
                // can be replaced by a rider's offer; this stays as the
                // figure the passenger agreed to put up.
                'estimate_fare'   => $quote['fare'],
                'requested_at'    => now(),
            ]);

            $this->debit(
                $passengerId,
                $ride->fare,
                'Ride Booking',
                __('Fare held for trip #:id', ['id' => $ride->id])
            );

            $ride->update(['payment_state' => Ride::PAY_HELD]);

            return $ride->fresh();
        });
    }

    /**
     * The passenger calls it off.
     *
     * Before anybody has accepted, this costs nothing. Once a rider is on
     * their way it costs the cancellation fee, which goes to the rider in
     * full: they have already spent fuel and time on a trip that will not
     * happen, and the house has done nothing to earn a share of that.
     */
    public function cancelByPassenger(Ride $ride, ?string $reason = null): Ride
    {
        if (! $ride->isLive()) {
            throw new RideException(__('That trip has already finished.'));
        }

        if ($ride->status === Ride::ONGOING) {
            throw new RideException(__('The trip has already started.'));
        }

        $s   = $this->settings();
        $fee = $ride->isFreeToCancel() ? 0.0 : min($s['cancel_fee'], $ride->fare);

        return DB::transaction(function () use ($ride, $fee, $reason) {
            $refund = max(0.0, $ride->fare - $fee);

            if ($ride->payment_state === Ride::PAY_HELD) {
                $this->credit(
                    $ride->passenger_id,
                    $refund,
                    'Ride Refund',
                    __('Trip #:id cancelled — fare returned', ['id' => $ride->id])
                );

                if ($fee > 0 && $ride->rider_id) {
                    $riderUserId = Rider::where('id', $ride->rider_id)->value('user_id');
                    if ($riderUserId) {
                        $this->credit(
                            $riderUserId,
                            $fee,
                            'Ride Cancellation Fee',
                            __('Trip #:id cancelled by passenger', ['id' => $ride->id])
                        );
                    }
                }
            }

            $this->closeOffers($ride);

            $ride->update([
                'status'           => Ride::CANCELLED_PASSENGER,
                'cancel_reason'    => $reason,
                'cancellation_fee' => $fee,
                'refunded_amount'  => $refund,
                'payment_state'    => Ride::PAY_REFUNDED,
                'cancelled_at'     => now(),
            ]);

            return $ride->fresh();
        });
    }

    /** Rate the trip. One rating per trip, and only once it is over. */
    public function rate(Ride $ride, int $stars, ?string $comment = null): Ride
    {
        if ($ride->status !== Ride::COMPLETED) {
            throw new RideException(__('Only a finished trip can be rated.'));
        }

        if ($ride->rating !== null) {
            throw new RideException(__('You have already rated this trip.'));
        }

        $stars = max(1, min(5, $stars));

        return DB::transaction(function () use ($ride, $stars, $comment) {
            $ride->update(['rating' => $stars, 'rating_comment' => $comment]);

            // The rider's average is kept as a running sum so a profile never
            // has to read every trip they have ever made.
            if ($ride->rider_id) {
                DB::table('riders')->where('id', $ride->rider_id)->update([
                    'rating_sum'   => DB::raw('rating_sum + ' . $stars),
                    'rating_count' => DB::raw('rating_count + 1'),
                    'updated_at'   => now(),
                ]);
            }

            return $ride->fresh();
        });
    }

    /**
     * The rider's turn: rate the passenger.
     *
     * The mirror of rate(), with one difference. A rider's standing is kept
     * as running totals on their own row, because it is read on every trip
     * offer and shown to passengers. A passenger's is worked out from their
     * trips when somebody asks, which is rarer and saves carrying two more
     * columns on the users table for it.
     */
    public function ratePassenger(Rider $rider, Ride $ride, int $stars, ?string $comment = null): Ride
    {
        if ($ride->rider_id !== $rider->id) {
            throw new RideException(__('That is not your trip.'));
        }

        if ($ride->status !== Ride::COMPLETED) {
            throw new RideException(__('Only a finished trip can be rated.'));
        }

        if ($ride->passenger_rating !== null) {
            throw new RideException(__('You have already rated this passenger.'));
        }

        $ride->update([
            'passenger_rating'         => max(1, min(5, $stars)),
            'passenger_rating_comment' => $comment,
        ]);

        return $ride->fresh();
    }

    /**
     * How a passenger has been rated, and how many trips they have taken.
     *
     * Shown to a rider deciding whether to take a trip, so it has to answer
     * for somebody who has never been rated as well — and say so, rather
     * than looking like a zero.
     */
    public function passengerStanding(int $userId): array
    {
        $row = Ride::where('passenger_id', $userId)
            ->whereNotNull('passenger_rating')
            ->selectRaw('COUNT(*) as n, SUM(passenger_rating) as total')
            ->first();

        $count = (int) ($row->n ?? 0);
        $trips = Ride::where('passenger_id', $userId)
            ->where('status', Ride::COMPLETED)
            ->count();

        return [
            'count'   => $count,
            'trips'   => $trips,
            'average' => $count > 0 ? round(((float) $row->total) / $count, 2) : null,
        ];
    }

    /** The ratings a rider has given out, newest first. */
    public function ratingsGivenBy(Rider $rider, int $limit = 20)
    {
        return Ride::with('passenger')
            ->where('rider_id', $rider->id)
            ->whereNotNull('passenger_rating')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /* ------------------------------------------------------------- ratings */

    /** The average below which a rider is worth looking at. */
    public function lowRatingThreshold(): float
    {
        return (float) (get_static_option('ride_low_rating_threshold') ?: 3.5);
    }

    /**
     * How many of each star this rider has been given, five first.
     *
     * Read from the trips rather than the running totals on the rider, which
     * hold the sum and the count but not the shape — and the shape is what
     * tells you whether a 4.0 is everybody agreeing or half delighted and
     * half furious.
     */
    public function ratingBreakdown(Rider $rider): array
    {
        $counts = Ride::where('rider_id', $rider->id)
            ->whereNotNull('rating')
            ->selectRaw('rating, COUNT(*) as n')
            ->groupBy('rating')
            ->pluck('n', 'rating')
            ->all();

        $out = [];
        for ($stars = 5; $stars >= 1; $stars--) {
            $out[$stars] = (int) ($counts[$stars] ?? 0);
        }

        return $out;
    }

    /** The most recent ratings, with whatever the passenger wrote. */
    public function recentRatings(Rider $rider, int $limit = 20)
    {
        return Ride::with('passenger')
            ->where('rider_id', $rider->id)
            ->whereNotNull('rating')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /* --------------------------------------------------------------- rider */

    /** The trip this rider is currently carrying out, if any. */
    public function activeTripFor(Rider $rider): ?Ride
    {
        return Ride::with('passenger')
            ->where('rider_id', $rider->id)
            ->whereIn('status', [Ride::ACCEPTED, Ride::ARRIVED, Ride::ONGOING])
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Trips a rider could take, nearest first.
     *
     * Distance is worked out in PHP after a cheap bounding-box filter in SQL:
     * the box throws away everything obviously too far using the index, and
     * only the handful left over is measured properly.
     */
    public function openRequestsFor(Rider $rider): Collection
    {
        $this->expireStale();

        if (! $rider->isAvailable()) {
            return collect();
        }

        if ($this->activeTripFor($rider)) {
            return collect();   // one trip at a time
        }

        if ($rider->last_lat === null || $rider->last_lng === null) {
            return collect();   // a rider off the map cannot be sent anywhere
        }

        if (! $this->mayRide($rider)) {
            return collect();   // no free trips left and no package
        }

        $s      = $this->settings();
        $radius = $s['radius_km'];

        $lat = (float) $rider->last_lat;
        $lng = (float) $rider->last_lng;

        $latSpan = $radius / 111.0;
        $lngSpan = $radius / max(0.00001, 111.0 * cos(deg2rad($lat)));

        return Ride::open()
            ->where('passenger_id', '!=', $rider->user_id)   // nobody carries themselves
            ->whereBetween('pickup_lat', [$lat - $latSpan, $lat + $latSpan])
            ->whereBetween('pickup_lng', [$lng - $lngSpan, $lng + $lngSpan])
            ->with('passenger')
            ->orderBy('requested_at')
            ->limit(25)
            ->get()
            ->map(function (Ride $ride) use ($lat, $lng) {
                $ride->pickup_distance_km = round(
                    Ride::haversineKm($lat, $lng, (float) $ride->pickup_lat, (float) $ride->pickup_lng),
                    2
                );

                return $ride;
            })
            ->filter(fn (Ride $ride) => $ride->pickup_distance_km <= $radius)
            ->sortBy('pickup_distance_km')
            ->values();
    }

    /**
     * Take a trip.
     *
     * Two riders can tap accept on the same request at the same moment, so
     * the claim is a single conditional update: whoever's statement changes a
     * row has the trip, and the other is told it has gone.
     */
    public function accept(Rider $rider, int $rideId): Ride
    {
        if (! $rider->isAvailable()) {
            throw new RideException(__('Go online before taking a trip.'));
        }

        $entitlement = $this->canRide($rider);

        if (! $entitlement['allowed']) {
            throw new RideException($entitlement['reason']);
        }

        if ($this->activeTripFor($rider)) {
            throw new RideException(__('Finish your current trip first.'));
        }

        $claimed = Ride::where('id', $rideId)
            ->where('status', Ride::SEARCHING)
            ->whereNull('rider_id')
            ->update([
                'rider_id'    => $rider->id,
                'status'      => Ride::ACCEPTED,
                'accepted_at' => now(),
                'updated_at'  => now(),
            ]);

        if (! $claimed) {
            throw new RideException(__('That trip has already been taken.'));
        }

        $ride = Ride::with('passenger')->findOrFail($rideId);

        // Taking the trip at the estimate ends the bidding on it, including
        // this rider's own offer if they had sent one.
        $this->closeOffers($ride);

        return $ride;
    }

    /** Move a trip one step on, with the step checked against where it is. */
    public function advance(Rider $rider, Ride $ride, string $to): Ride
    {
        if ($ride->rider_id !== $rider->id) {
            throw new RideException(__('That is not your trip.'));
        }

        $allowed = [
            'arrived' => [[Ride::ACCEPTED], Ride::ARRIVED, 'arrived_at'],
            'start'   => [[Ride::ACCEPTED, Ride::ARRIVED], Ride::ONGOING, 'started_at'],
        ];

        if (! isset($allowed[$to])) {
            throw new RideException(__('Unknown step.'));
        }

        [$from, $status, $stamp] = $allowed[$to];

        if (! in_array($ride->status, $from, true)) {
            throw new RideException(__('The trip has already moved on.'));
        }

        $ride->update(['status' => $status, $stamp => now()]);

        return $ride->fresh();
    }

    /**
     * The trip is over: settle up.
     *
     * The held fare is split by the commission percentage in force now, the
     * rider's share lands in their wallet, and the house keeps the rest. Both
     * figures are written onto the trip, so the books never depend on that
     * setting staying the same.
     */
    public function complete(Rider $rider, Ride $ride): Ride
    {
        if ($ride->rider_id !== $rider->id) {
            throw new RideException(__('That is not your trip.'));
        }

        if ($ride->status !== Ride::ONGOING) {
            throw new RideException(__('Start the trip before finishing it.'));
        }

        return DB::transaction(function () use ($ride, $rider) {
            /*
             * The whole fare is the rider's. The platform is paid by the
             * package the rider bought to be here at all, so taking a cut as
             * well would be charging twice for the same trip.
             *
             * The commission column stays, written as zero. Trips taken
             * before packages still carry the cut they were charged, and a
             * report over both periods needs the column to mean the same
             * thing throughout.
             */
            $earning = round($ride->fare, 2);

            if ($ride->payment_state === Ride::PAY_HELD) {
                $this->credit(
                    $rider->user_id,
                    $earning,
                    'Ride Earning',
                    __('Trip #:id earning', ['id' => $ride->id])
                );
            }

            $ride->update([
                'status'        => Ride::COMPLETED,
                'commission'    => 0,
                'rider_earning' => $earning,
                'payment_state' => Ride::PAY_SETTLED,
                'completed_at'  => now(),
            ]);

            DB::table('riders')->where('id', $rider->id)->update([
                'total_trips' => DB::raw('total_trips + 1'),
                'updated_at'  => now(),
            ]);

            // The trip only counts against the package once it is finished.
            // A rider who accepted and then had the passenger cancel has not
            // spent one of their trips.
            $this->consumeTrip($rider);

            return $ride->fresh();
        });
    }

    /**
     * The rider drops a trip they had accepted.
     *
     * The passenger is made whole — they did nothing wrong — and the trip is
     * closed rather than put back out for somebody else, so the passenger is
     * told plainly and can decide whether to ask again.
     */
    public function cancelByRider(Rider $rider, Ride $ride, ?string $reason = null): Ride
    {
        if ($ride->rider_id !== $rider->id) {
            throw new RideException(__('That is not your trip.'));
        }

        if (! in_array($ride->status, [Ride::ACCEPTED, Ride::ARRIVED], true)) {
            throw new RideException(__('This trip can no longer be dropped.'));
        }

        return DB::transaction(function () use ($ride, $reason) {
            if ($ride->payment_state === Ride::PAY_HELD) {
                $this->credit(
                    $ride->passenger_id,
                    $ride->fare,
                    'Ride Refund',
                    __('Trip #:id cancelled by rider — fare returned', ['id' => $ride->id])
                );
            }

            $ride->update([
                'status'          => Ride::CANCELLED_RIDER,
                'cancel_reason'   => $reason,
                'refunded_amount' => $ride->fare,
                'payment_state'   => Ride::PAY_REFUNDED,
                'cancelled_at'    => now(),
            ]);

            return $ride->fresh();
        });
    }

    /* -------------------------------------------------------------- rescue */

    /**
     * Close a trip that has got stuck, and give the passenger their money back.
     *
     * A rider who accepts a trip and then simply walks away leaves the fare
     * held with nobody able to release it: the passenger cannot cancel once
     * the trip is marked as moving, and the rider is the only one who can
     * finish it. Somebody has to be able to end that, so an admin can — and
     * the passenger is refunded in full, because a trip nobody completed is
     * not a trip anybody should pay for.
     */
    public function forceClose(Ride $ride, ?string $reason = null): Ride
    {
        if (! $ride->isLive()) {
            throw new RideException(__('That trip has already finished.'));
        }

        return DB::transaction(function () use ($ride, $reason) {
            $refund = 0.0;

            // Support can close a trip nobody has taken yet, so the offers
            // on it have to go too.
            $this->closeOffers($ride);

            if ($ride->payment_state === Ride::PAY_HELD) {
                $refund = (float) $ride->fare;

                $this->credit(
                    $ride->passenger_id,
                    $refund,
                    'Ride Refund',
                    __('Trip #:id closed by support — fare returned', ['id' => $ride->id])
                );
            }

            $ride->update([
                'status'          => Ride::CANCELLED_RIDER,
                'cancel_reason'   => $reason ?: __('Closed by support'),
                'refunded_amount' => $refund,
                'payment_state'   => Ride::PAY_REFUNDED,
                'cancelled_at'    => now(),
            ]);

            return $ride->fresh();
        });
    }

    /* -------------------------------------------------------- subscriptions */

    /* ----------------------------------------------------- rider pricing */

    /**
     * A rider sets what they charge.
     *
     * Kept on the rider rather than on the package they bought: it is how
     * they price their work, not a term of a purchase, and it should survive
     * the package running out. The platform's own figures are the fallback
     * for anyone who has not set one.
     *
     * Bounded against the platform rates so a rider cannot quietly put
     * themselves far outside what passengers are being shown. The offer
     * bounds catch it again at the point of offering, but a rider deserves
     * to be told when they type it, not when they try to use it.
     */
    public function setRiderPricing(Rider $rider, ?float $base, ?float $perKm): Rider
    {
        $s = $this->settings();

        if (! $s['rider_price']) {
            throw new RideException(__('Riders cannot set their own prices right now.'));
        }

        // Clearing both puts the rider back on the platform's rates.
        if ($base === null && $perKm === null) {
            $rider->update(['base_fare' => null, 'per_km' => null, 'pricing_set_at' => null]);

            return $rider->fresh();
        }

        if ($base === null || $perKm === null) {
            throw new RideException(__('Set both a base price and a price per kilometre.'));
        }

        if ($base < 0 || $perKm < 0) {
            throw new RideException(__('Prices cannot be negative.'));
        }

        $maxBase  = $s['base'] > 0 ? $s['base'] * max(1.0, $s['offer_max']) : null;
        $maxPerKm = $s['per_km'] > 0 ? $s['per_km'] * max(1.0, $s['offer_max']) : null;

        if ($maxBase !== null && $base > $maxBase) {
            throw new RideException(__('Your base price cannot be above :max.', [
                'max' => float_amount_with_currency_symbol(round($maxBase, 2)),
            ]));
        }

        if ($maxPerKm !== null && $perKm > $maxPerKm) {
            throw new RideException(__('Your price per kilometre cannot be above :max.', [
                'max' => float_amount_with_currency_symbol(round($maxPerKm, 2)),
            ]));
        }

        $rider->update([
            'base_fare'      => round($base, 2),
            'per_km'         => round($perKm, 2),
            'pricing_set_at' => now(),
        ]);

        return $rider->fresh();
    }

    /* ------------------------------------------------------------- offers */

    /**
     * The range an offer for this trip must fall inside.
     *
     * Bounded both ways. Without a floor a rider can offer to carry somebody
     * for nothing to win the work and then press for cash on arrival; without
     * a ceiling a rider who happens to be the only one nearby can name any
     * price at all. The platform estimate is the anchor, and the two
     * multipliers are an admin setting.
     */
    public function offerBounds(Ride $ride): array
    {
        $s = $this->settings();

        $anchor = (float) ($ride->estimate_fare ?: $ride->fare);

        return [
            'anchor' => round($anchor, 2),
            'min'    => round($anchor * max(0.05, $s['offer_min']), 2),
            'max'    => round($anchor * max(1.0, $s['offer_max']), 2),
        ];
    }

    /**
     * What this rider would charge for this trip, clamped to the bounds.
     *
     * Used to fill the offer box in, so a rider who has set a price of their
     * own does not retype it on every request.
     */
    public function suggestedOffer(Rider $rider, Ride $ride): float
    {
        $bounds = $this->offerBounds($ride);
        $own    = $rider->priceFor((float) $ride->distance_km);

        if ($own === null) {
            return $bounds['anchor'];
        }

        return round(min($bounds['max'], max($bounds['min'], $own)), 2);
    }

    /**
     * A rider tells a passenger what they would carry them for.
     *
     * This is the rider's half of the handshake: the passenger has asked for
     * a ride, and this is a rider putting themselves forward with a price.
     * Nothing moves until the passenger accepts one.
     *
     * Re-offering replaces the figure already sent rather than adding a
     * second, so a passenger comparing riders sees one price each.
     */
    public function sendOffer(Rider $rider, int $rideId, float $fare, ?string $note = null, ?int $etaMin = null): RideOffer
    {
        if (! $rider->isAvailable()) {
            throw new RideException(__('Go online before offering a trip.'));
        }

        $entitlement = $this->canRide($rider);

        if (! $entitlement['allowed']) {
            throw new RideException($entitlement['reason']);
        }

        if ($this->activeTripFor($rider)) {
            throw new RideException(__('Finish your current trip first.'));
        }

        $ride = Ride::where('id', $rideId)
            ->where('status', Ride::SEARCHING)
            ->whereNull('rider_id')
            ->first();

        if (! $ride) {
            throw new RideException(__('That trip is no longer open.'));
        }

        if ((int) $ride->passenger_id === (int) $rider->user_id) {
            throw new RideException(__('You cannot offer on your own trip.'));
        }

        $bounds = $this->offerBounds($ride);
        $fare   = round($fare, 2);

        if ($fare < $bounds['min'] || $fare > $bounds['max']) {
            throw new RideException(__('Your price must be between :min and :max for this trip.', [
                'min' => float_amount_with_currency_symbol($bounds['min']),
                'max' => float_amount_with_currency_symbol($bounds['max']),
            ]));
        }

        $offer = RideOffer::firstOrNew([
            'ride_id'  => $ride->id,
            'rider_id' => $rider->id,
        ]);

        if ($offer->exists && $offer->status === RideOffer::ACCEPTED) {
            throw new RideException(__('That offer has already been accepted.'));
        }

        $offer->fill([
            'fare'    => $fare,
            'note'    => $note ? mb_substr($note, 0, 255) : null,
            'eta_min' => $etaMin,
            'status'  => RideOffer::PENDING,
        ])->save();

        return $offer->fresh();
    }

    /** A rider takes their price back off the table. */
    public function withdrawOffer(Rider $rider, int $offerId): void
    {
        $offer = RideOffer::where('id', $offerId)
            ->where('rider_id', $rider->id)
            ->first();

        if (! $offer) {
            throw new RideException(__('That offer is not yours.'));
        }

        if ($offer->status === RideOffer::ACCEPTED) {
            throw new RideException(__('That offer has been accepted — cancel the trip instead.'));
        }

        $offer->update(['status' => RideOffer::WITHDRAWN]);
    }

    /** Offers a rider is currently waiting on. */
    public function pendingOffersFor(Rider $rider): Collection
    {
        return RideOffer::where('rider_id', $rider->id)
            ->where('status', RideOffer::PENDING)
            ->whereHas('ride', fn ($q) => $q->where('status', Ride::SEARCHING))
            ->with('ride.passenger')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * The riders who have offered on this trip, cheapest first.
     *
     * Offers from riders who have since gone offline or picked up another
     * trip are left out: showing a passenger a price nobody can honour wastes
     * the one decision they have to make.
     */
    public function offersOn(Ride $ride): Collection
    {
        return RideOffer::where('ride_id', $ride->id)
            ->where('status', RideOffer::PENDING)
            // rider.user as well: the screens fall back to the account name
            // when a rider left full_name blank, and without this that is a
            // query per offer.
            ->with(['rider.vehicleType', 'rider.user'])
            ->get()
            ->filter(fn (RideOffer $o) => $o->rider && $o->rider->isAvailable())
            ->sortBy('fare')
            ->values();
    }

    /**
     * The passenger picks a rider.
     *
     * The fare on the trip becomes the one that was offered, and the wallet
     * is squared up against the estimate already held: a dearer offer takes
     * the difference, a cheaper one gives it back. The passenger is never
     * charged anything they have not just agreed to on screen.
     *
     * The trip is claimed with a conditional update, the same way a rider
     * accepting claims one, so a passenger accepting an offer at the moment
     * a rider accepts directly cannot produce two riders on one trip.
     */
    public function acceptOffer(Ride $ride, int $offerId): Ride
    {
        if ($ride->status !== Ride::SEARCHING || $ride->rider_id !== null) {
            throw new RideException(__('That trip already has a rider.'));
        }

        $offer = RideOffer::where('id', $offerId)
            ->where('ride_id', $ride->id)
            ->where('status', RideOffer::PENDING)
            ->first();

        if (! $offer) {
            throw new RideException(__('That offer is no longer available.'));
        }

        $rider = $offer->rider;

        if (! $rider || ! $rider->isAvailable()) {
            throw new RideException(__('That rider is no longer available.'));
        }

        if (! $this->mayRide($rider)) {
            throw new RideException(__('That rider cannot take trips right now.'));
        }

        if ($this->activeTripFor($rider)) {
            throw new RideException(__('That rider has just taken another trip.'));
        }

        return DB::transaction(function () use ($ride, $offer, $rider) {
            $held  = (float) ($ride->estimate_fare ?: $ride->fare);
            $agreed = (float) $offer->fare;
            $delta  = round($agreed - $held, 2);

            // Square the wallet before claiming the trip: if the passenger
            // cannot cover a dearer offer, nothing should have moved.
            if ($delta > 0) {
                $this->debit(
                    $ride->passenger_id,
                    $delta,
                    'Ride Booking',
                    __('Trip #:id — agreed fare above the estimate', ['id' => $ride->id])
                );
            } elseif ($delta < 0) {
                $this->credit(
                    $ride->passenger_id,
                    abs($delta),
                    'Ride Refund',
                    __('Trip #:id — agreed fare below the estimate', ['id' => $ride->id])
                );
            }

            $claimed = Ride::where('id', $ride->id)
                ->where('status', Ride::SEARCHING)
                ->whereNull('rider_id')
                ->update([
                    'rider_id'          => $rider->id,
                    'status'            => Ride::ACCEPTED,
                    'fare'              => $agreed,
                    'accepted_offer_id' => $offer->id,
                    'accepted_at'       => now(),
                    'updated_at'        => now(),
                ]);

            if (! $claimed) {
                // Somebody else got there between the checks above and here.
                throw new RideException(__('That trip already has a rider.'));
            }

            $offer->update(['status' => RideOffer::ACCEPTED]);

            RideOffer::where('ride_id', $ride->id)
                ->where('id', '!=', $offer->id)
                ->where('status', RideOffer::PENDING)
                ->update(['status' => RideOffer::DECLINED, 'updated_at' => now()]);

            return $ride->fresh();
        });
    }

    /**
     * Close the offers on a trip that is over.
     *
     * Called wherever a trip stops being open. Without it a rider keeps
     * seeing a price they named for a trip that no longer exists.
     */
    protected function closeOffers(Ride $ride): void
    {
        RideOffer::where('ride_id', $ride->id)
            ->where('status', RideOffer::PENDING)
            ->update(['status' => RideOffer::EXPIRED, 'updated_at' => now()]);
    }

    /* --------------------------------------------------- may this rider work */

    /**
     * Whether this rider may take a trip, and on what.
     *
     * There are two ways to be allowed to ride. A rider starts with a few
     * free trips so they can earn before they spend, and after those they
     * ride on a package they have bought. Every gate in this class asks this
     * one question rather than looking for a subscription directly, so the
     * trial cannot be forgotten in one place and honoured in another.
     *
     * Returns the reason as well as the answer: a rider who cannot work
     * needs to be told which of the two has run out.
     */
    public function canRide(Rider $rider): array
    {
        if (! $rider->isApproved()) {
            return [
                'allowed'   => false,
                'via'       => null,
                'free_left' => 0,
                'package'   => null,
                'reason'    => __('Your rider account is not approved yet.'),
            ];
        }

        $freeLeft = $rider->freeRidesLeft();

        if ($freeLeft > 0) {
            return [
                'allowed'   => true,
                'via'       => 'trial',
                'free_left' => $freeLeft,
                'package'   => null,
                'reason'    => null,
            ];
        }

        $subscription = $this->activeSubscriptionFor($rider);

        if ($subscription) {
            return [
                'allowed'   => true,
                'via'       => 'package',
                'free_left' => 0,
                'package'   => $subscription,
                'reason'    => null,
            ];
        }

        return [
            'allowed'   => false,
            'via'       => null,
            'free_left' => 0,
            'package'   => null,
            'reason'    => __('Your free trips are used up. Choose a package to keep riding.'),
        ];
    }

    /** The short form, for the places that only need yes or no. */
    public function mayRide(Rider $rider): bool
    {
        return $this->canRide($rider)['allowed'];
    }

    /**
     * The package a rider may ride on right now, or null.
     *
     * Subscriptions end by a date passing and by trips being used up, and
     * nothing watches a clock on this hosting, so the row can still say
     * active long after it is not. The state is settled here, on the way
     * through, which is the same way stale ride requests are handled.
     */
    public function activeSubscriptionFor(Rider $rider): ?RiderSubscription
    {
        $subscription = RiderSubscription::where('rider_id', $rider->id)
            ->where('status', RiderSubscription::ACTIVE)
            ->orderByDesc('id')
            ->first();

        if (! $subscription) {
            return null;
        }

        if ($subscription->hasExpired()) {
            $subscription->update(['status' => RiderSubscription::EXPIRED]);

            return null;
        }

        if (! $subscription->isUnlimited() && $subscription->rides_used >= $subscription->ride_limit) {
            $subscription->update(['status' => RiderSubscription::USED_UP]);

            return null;
        }

        return $subscription;
    }

    /**
     * Spend one trip from the rider's package.
     *
     * The counter moves with a conditional update rather than a read and a
     * write, so two trips finishing together cannot both read the same count
     * and store the same next one.
     */
    public function consumeTrip(Rider $rider): void
    {
        /*
         * Free trips are spent first, with a conditional update rather than
         * a read and a write: two trips finishing at once cannot both claim
         * the last free one. Whoever's statement changes a row has it, and
         * the other falls through to the package.
         */
        $allowance = (int) (get_static_option('ride_free_trial_rides') ?? 3);

        $tookFreeTrip = DB::table('riders')
            ->where('id', $rider->id)
            ->where('free_rides_used', '<', $allowance)
            ->update([
                'free_rides_used' => DB::raw('free_rides_used + 1'),
                'updated_at'      => now(),
            ]);

        if ($tookFreeTrip) {
            return;
        }

        $subscription = RiderSubscription::where('rider_id', $rider->id)
            ->where('status', RiderSubscription::ACTIVE)
            ->orderByDesc('id')
            ->first();

        if (! $subscription) {
            return;
        }

        RiderSubscription::where('id', $subscription->id)->update([
            'rides_used' => DB::raw('rides_used + 1'),
            'updated_at' => now(),
        ]);

        $fresh = $subscription->fresh();

        if (! $fresh->isUnlimited() && $fresh->rides_used >= $fresh->ride_limit) {
            $fresh->update(['status' => RiderSubscription::USED_UP]);
        }
    }

    /**
     * Buy a package.
     *
     * Paid from the rider's own wallet, which every seller already has, so
     * no new money path is introduced. Any package still running is closed
     * first: a rider is on one package at a time, and letting two overlap
     * would make "how many trips have I left" unanswerable.
     */
    public function subscribe(Rider $rider, RidePackage $package): RiderSubscription
    {
        if (! $rider->isApproved()) {
            throw new RideException(__('Your rider account is not approved yet.'));
        }

        if ((int) $package->status !== 1) {
            throw new RideException(__('That package is not on sale.'));
        }

        if ((int) $package->vehicle_type_id !== (int) $rider->vehicle_type_id) {
            throw new RideException(__('That package is for a different kind of vehicle.'));
        }

        return DB::transaction(function () use ($rider, $package) {
            if ($package->price > 0) {
                $this->debit(
                    $rider->user_id,
                    (float) $package->price,
                    'Ride Package',
                    __('Ride package: :name', ['name' => $package->name])
                );
            }

            RiderSubscription::where('rider_id', $rider->id)
                ->where('status', RiderSubscription::ACTIVE)
                ->update([
                    'status'     => RiderSubscription::CANCELLED,
                    'updated_at' => now(),
                ]);

            return RiderSubscription::create([
                'rider_id'        => $rider->id,
                'package_id'      => $package->id,
                'vehicle_type_id' => $package->vehicle_type_id,
                'package_name'    => $package->name,
                'price_paid'      => $package->price,
                'ride_limit'      => $package->ride_limit,
                'rides_used'      => 0,
                'starts_at'       => now(),
                // Sold by the trip, not by the week: the package lasts until
                // its trips are gone, however long the rider takes over them.
                'ends_at'         => null,
                'status'          => RiderSubscription::ACTIVE,
            ]);
        });
    }

    /** The packages this rider may buy: their own category, on sale. */
    public function packagesFor(Rider $rider)
    {
        return RidePackage::where('vehicle_type_id', $rider->vehicle_type_id)
            ->where('status', 1)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /* -------------------------------------------------------------- expiry */

    /**
     * Close requests nobody took, and give the money back.
     *
     * There is no scheduler on this hosting, so this runs on the way through:
     * every screen that looks at trips calls it first. Expiry therefore
     * happens while somebody is watching, which is when it matters.
     */
    public function expireStale(): int
    {
        $timeout = $this->settings()['timeout'];

        $stale = Ride::where('status', Ride::SEARCHING)
            ->where('requested_at', '<', now()->subSeconds($timeout))
            ->limit(50)
            ->get();

        $closed = 0;

        foreach ($stale as $ride) {
            DB::transaction(function () use ($ride, &$closed) {
                // Claim it first, so two requests arriving together cannot
                // both refund the same fare.
                $won = Ride::where('id', $ride->id)
                    ->where('status', Ride::SEARCHING)
                    ->update([
                        'status'       => Ride::EXPIRED,
                        'cancelled_at' => now(),
                        'updated_at'   => now(),
                    ]);

                if (! $won) {
                    return;
                }

                $this->closeOffers($ride);

                if ($ride->payment_state === Ride::PAY_HELD) {
                    $this->credit(
                        $ride->passenger_id,
                        $ride->fare,
                        'Ride Refund',
                        __('Trip #:id — no rider available, fare returned', ['id' => $ride->id])
                    );

                    Ride::where('id', $ride->id)->update([
                        'refunded_amount' => $ride->fare,
                        'payment_state'   => Ride::PAY_REFUNDED,
                    ]);
                }

                $closed++;
            });
        }

        return $closed;
    }
}
