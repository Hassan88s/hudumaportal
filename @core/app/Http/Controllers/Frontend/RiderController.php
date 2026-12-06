<?php

namespace App\Http\Controllers\Frontend;

use App\Exceptions\RideException;
use App\Http\Controllers\Controller;
use App\Ride;
use App\RidePackage;
use App\Rider;
use App\RideVehicleType;
use App\Services\RideService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * The rider side of ride booking.
 *
 * Apply, watch the application, and once approved go on duty, take trips,
 * carry them out and get paid. The pages are deliberately plain: a rider
 * reads them at a junction with one hand on the bars.
 */
class RiderController extends Controller
{
    /** Where rider documents are written, under public/. */
    protected const UPLOAD_DIR = 'assets/uploads/riders';

    /** Uploads accepted for every document field. */
    protected const DOC_RULES = 'file|mimes:jpg,jpeg,png,pdf|max:5120';

    protected function rider(): ?Rider
    {
        return Rider::where('user_id', Auth::guard('web')->id())->first();
    }

    /* ---------------------------------------------------------------- apply */

    public function apply(Request $request)
    {
        $rider = $this->rider();

        // Somebody already approved has no business on the form.
        if ($rider && $rider->isApproved()) {
            return redirect()->route('rider.dashboard');
        }

        if ($request->isMethod('post')) {
            return $this->storeApplication($request, $rider);
        }

        $s = app(RideService::class)->settings();

        return view('frontend.user.rider.apply', [
            'rider'      => $rider,
            'categories' => RideVehicleType::active()->orderBy('sort_order')->orderBy('id')->get(),
            // What a rider charges is part of signing up, not an afterthought
            // on the packages screen: they are telling us their trade.
            'pricing_open' => $s['rider_price'],
            'currency'     => app(RideService::class)->currency(),
            'platform'     => [
                'base'     => $s['base'],
                'per_km'   => $s['per_km'],
                'max_mult' => $s['offer_max'],
            ],
            'free_trial' => (int) $s['free_trial'],
        ]);
    }

    protected function storeApplication(Request $request, ?Rider $rider)
    {
        // A rejected rider may fix their papers and send them again; a pending
        // one may correct a document. Both land here, so a file is required
        // only when there is not already one on file.
        $needs = fn (string $field) => (optional($rider)->{$field} ? 'nullable' : 'required') . '|' . self::DOC_RULES;

        /*
         * Prices go through the validator rather than RideService here: the
         * rider record may not exist yet, and setRiderPricing refuses anyone
         * not approved. The ceiling is the same one it enforces, so a figure
         * accepted on this form is accepted later too -- and a rejected one
         * comes back as a field error beside the box, not as a toast.
         */
        $s       = app(RideService::class)->settings();
        $ceiling = function (string $key) use ($s) {
            $cap = $s[$key] > 0 ? $s[$key] * max(1.0, $s['offer_max']) : 0;

            return $cap > 0 ? '|max:' . round($cap, 2) : '';
        };

        $request->validate([
            'vehicle_type_id'   => 'required|integer|exists:ride_vehicle_types,id',
            'full_name'         => 'required|string|max:191',
            'phone'             => 'required|string|max:50',
            'national_id'       => 'required|string|max:100',
            'licence_number'    => 'required|string|max:100',
            'licence_expiry'    => 'required|date|after:today',
            'bike_plate'        => 'required|string|max:50',
            'bike_model'        => 'nullable|string|max:100',
            'national_id_photo' => $needs('national_id_photo'),
            'licence_photo'     => $needs('licence_photo'),
            'bike_reg_photo'    => $needs('bike_reg_photo'),
            'bike_photo'        => 'nullable|' . self::DOC_RULES,
            'insurance_photo'   => 'nullable|' . self::DOC_RULES,
            'base_fare'         => 'nullable|required_with:per_km|numeric|min:0' . $ceiling('base'),
            'per_km'            => 'nullable|required_with:base_fare|numeric|min:0' . $ceiling('per_km'),
        ], [
            'licence_expiry.after'     => __('That licence has already expired.'),
            'base_fare.required_with'  => __('Give a base price as well, or leave both empty.'),
            'per_km.required_with'     => __('Give a price per kilometre as well, or leave both empty.'),
        ]);

        $data = $request->only([
            'vehicle_type_id',
            'full_name', 'phone', 'national_id',
            'licence_number', 'licence_expiry', 'bike_plate', 'bike_model',
        ]);

        foreach ([
            'national_id_photo' => 'nid',
            'licence_photo'     => 'lic',
            'bike_reg_photo'    => 'reg',
            'bike_photo'        => 'bike',
            'insurance_photo'   => 'ins',
        ] as $field => $prefix) {
            $stored = $this->storeDocument($request, $field, $prefix);
            if ($stored !== null) {
                $data[$field] = $stored;
            }
        }

        /*
         * Blank means "use the platform's rates", which is null rather than
         * zero. Both figures move together: one alone cannot price a trip.
         */
        if ($s['rider_price']) {
            $hasBoth = $request->filled('base_fare') && $request->filled('per_km');

            $data['base_fare']      = $hasBoth ? round((float) $request->input('base_fare'), 2) : null;
            $data['per_km']         = $hasBoth ? round((float) $request->input('per_km'), 2) : null;
            $data['pricing_set_at'] = $hasBoth ? now() : null;
        }

        $data['status']           = Rider::PENDING;
        $data['rejection_reason'] = null;   // a fresh submission clears the old refusal
        $data['submitted_at']     = now();

        Rider::updateOrCreate(['user_id' => Auth::guard('web')->id()], $data);

        toastr_success(__('Your application has been sent. We will review it shortly.'));

        return redirect()->route('rider.status');
    }

    /**
     * Moves one uploaded document into place.
     *
     * Returns null when nothing was uploaded for this field, so the caller can
     * tell "leave what is already there" apart from "replace it".
     */
    /**
     * An upload path under the directory the web server actually serves.
     *
     * public_path() resolves to @core/public, which nothing is ever served
     * from here: index.php sits one level above @core, and that folder is the
     * document root. A document written under public_path() therefore exists
     * on disk and 404s on the web, which is what was happening to every
     * rider document.
     *
     * Every other upload in this project lands in <root>/assets/uploads, and
     * these now join them. Written as a path from base_path() rather than
     * relative to the working directory, so it is also correct from the
     * console and from a queue worker.
     */
    protected static function webRoot(string $path = ''): string
    {
        return rtrim(base_path('..') . '/' . ltrim($path, '/'), '/');
    }

    protected function storeDocument(Request $request, string $field, string $prefix): ?string
    {
        if (! $request->hasFile($field)) {
            return null;
        }

        $file = $request->file($field);
        $name = $prefix . '_' . Auth::guard('web')->id() . '_' . time() . '_'
            . Str::random(6) . '.' . strtolower($file->getClientOriginalExtension());

        $file->move(self::webRoot(self::UPLOAD_DIR), $name);

        return self::UPLOAD_DIR . '/' . $name;
    }

    /* --------------------------------------------------------------- status */

    public function status()
    {
        $rider = $this->rider();

        if (! $rider) {
            return redirect()->route('rider.apply');
        }

        if ($rider->isApproved()) {
            return redirect()->route('rider.dashboard');
        }

        return view('frontend.user.rider.status', compact('rider'));
    }

    /* ------------------------------------------------------------ dashboard */

    public function dashboard()
    {
        $rider  = $this->rider();
        $rides  = app(RideService::class);
        $active = $rides->activeTripFor($rider);

        // The server already knows what is on offer. Handing it to the first
        // paint means an idle rider sees waiting trips as the screen opens,
        // instead of an empty card until the first poll answers.
        $waiting = (! $active && $rider && $rider->isApproved() && $rider->is_online)
            ? $this->offeredTrips($rides, $rider)
            : collect();

        return view('frontend.user.rider.dashboard', [
            'rider'      => $rider,
            'active'     => $active,
            'waiting'    => $waiting,
            'subscription' => $rides->activeSubscriptionFor($rider),
            // Free trips or a package: the screen has to say which, and how
            // much of it is left.
            'entitlement'  => $rider ? $rides->canRide($rider) : null,
            'offers'       => $rider ? $rides->pendingOffersFor($rider) : collect(),
            'fare'       => [
                'base'       => (float) get_static_option('ride_base_fare'),
                'per_km'     => (float) get_static_option('ride_price_per_km'),
                'per_minute' => (float) get_static_option('ride_price_per_minute'),
                'minimum'    => (float) get_static_option('ride_minimum_fare'),
            ],
        ]);
    }

    /**
     * Go on or off duty.
     *
     * The phone posts this, so it answers JSON. Whether the rider ends up
     * online is returned rather than assumed, because a suspended rider is
     * refused here and the screen has to show that.
     */
    public function toggleOnline(Request $request)
    {
        $request->validate([
            'online' => 'required|boolean',
            'lat'    => 'nullable|numeric|between:-90,90',
            'lng'    => 'nullable|numeric|between:-180,180',
        ]);

        $rider = $this->rider();

        if (! $rider || ! $rider->isApproved()) {
            return response()->json([
                'ok'      => false,
                'online'  => false,
                'message' => __('Your rider account is not approved.'),
            ], 403);
        }

        $going = (bool) $request->boolean('online');

        /*
         * A rider who cannot be sent a trip should not be put on the map
         * waiting for work that can never arrive.
         *
         * This asked for a package, which was right only while a package was
         * the only way to ride. An approved rider has their free trips from
         * the moment we approve them and has nothing to buy yet, so asking
         * them to subscribe first shut them out of the trial entirely.
         * canRide() answers for both, and says which one has run out.
         */
        $entitlement = app(RideService::class)->canRide($rider);

        if ($going && ! $entitlement['allowed']) {
            return response()->json([
                'ok'      => false,
                'online'  => false,
                'message' => $entitlement['reason'] ?: __('You cannot go online right now.'),
            ], 422);
        }

        $update = ['is_online' => $going];

        // Going online without a position would put the rider nowhere, so the
        // first fix is recorded with the switch itself.
        if ($request->filled('lat') && $request->filled('lng')) {
            $update['last_lat']         = $request->lat;
            $update['last_lng']         = $request->lng;
            $update['last_location_at'] = now();
        }

        $rider->update($update);

        return response()->json([
            'ok'      => true,
            'online'  => $going,
            'message' => $going ? __('You are online.') : __('You are offline.'),
        ]);
    }

    /**
     * Position ping from the rider's phone.
     *
     * Deliberately cheap: one row, no history. Where a bike was ten minutes
     * ago matters for a trip that is running, and that belongs with the trip,
     * not here.
     */
    /**
     * Let a rider prove their own phone reports where they are.
     *
     * Position reporting can only be seen working while a trip is running,
     * which is the worst moment to find out it is not: the passenger is
     * already waiting and watching a bike that does not move. This does the
     * same thing a trip does, through the same endpoint, at any time.
     */
    public function locationCheck()
    {
        $rider = $this->rider();

        if (! $rider || ! $rider->isApproved()) {
            return redirect()->route('rider.status');
        }

        return view('frontend.user.rider.location-check');
    }

    public function ping(Request $request)
    {
        $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        $rider = $this->rider();

        if (! $rider || ! $rider->isApproved()) {
            return response()->json(['ok' => false], 403);
        }

        // A ping from a rider who is off duty is not an error — the screen may
        // still be open — but it must not put them back on the map.
        $rider->update([
            'last_lat'         => $request->lat,
            'last_lng'         => $request->lng,
            'last_location_at' => now(),
        ]);

        /*
         * Push it to whoever is waiting for this rider.
         *
         * Only on a trip that is running, and only to that trip's channel:
         * a rider cruising for work is on the map for the dispatcher, not
         * broadcast to anybody. The passenger's screen still polls, so a
         * push that fails to send costs latency and nothing else.
         */
        $trip = app(RideService::class)->activeTripFor($rider);

        if ($trip) {
            $tripId = (int) $trip->id;
            $lat    = (float) $request->lat;
            $lng    = (float) $request->lng;

            /*
             * After the response, not before it.
             *
             * Talking to Pusher costs a TLS handshake, and PHP starts a
             * fresh process per request, so that cost is paid every single
             * ping -- measured here at anywhere from 90ms to several
             * seconds. A rider pinging every five seconds must not be made
             * to wait on it, so the phone gets its answer first and the
             * push goes out afterwards.
             *
             * afterResponse() rather than a queued job: the queue is the
             * database and nothing drains it, so a queued push would sit in
             * that table the way everything else in it has.
             */
            dispatch(function () use ($tripId, $lat, $lng) {
                try {
                    event(new \App\Events\RiderMoved($tripId, $lat, $lng));
                } catch (\Throwable $e) {
                    // Pusher being unreachable is not the rider's problem:
                    // the position is already saved and the passenger's
                    // poll will find it.
                    \Log::warning('[Rides] position broadcast failed: ' . $e->getMessage());
                }
            })->afterResponse();
        }

        return response()->json(['ok' => true, 'online' => (bool) $rider->is_online]);
    }

    /* ----------------------------------------------------------- trip work */

    /**
     * Trips on offer near this rider.
     *
     * Polled by the dashboard while the rider is online. It also returns the
     * trip they are already on, so one request is enough to know whether to
     * show a list or a job in progress.
     */
    public function requests()
    {
        $rider = $this->rider();

        if (! $rider || ! $rider->isApproved()) {
            return response()->json(['ok' => false], 403);
        }

        $rides   = app(RideService::class);
        $active  = $rides->activeTripFor($rider);

        if ($active) {
            return response()->json([
                'ok'       => true,
                'online'   => (bool) $rider->is_online,
                'active'   => true,
                'redirect' => route('rider.trip'),
                'requests' => [],
            ]);
        }

        return response()->json([
            'ok'       => true,
            'online'   => (bool) $rider->is_online,
            'active'   => false,
            'requests' => $this->offeredTrips($rides, $rider),
        ]);
    }

    /**
     * The trips on offer to this rider, shaped for the screen.
     *
     * Shared by the dashboard's first paint and by the poll that follows it,
     * so the list cannot arrive in one shape and then change into another.
     */
    private function offeredTrips(RideService $rides, Rider $rider)
    {
        $cur = $rides->currency();

        return $rides->openRequestsFor($rider)->map(fn ($ride) => [
            'id'        => $ride->id,
            'pickup'    => $ride->pickup_address ?: __('Pick-up point'),
            'dropoff'   => $ride->dropoff_address ?: __('Drop-off point'),
            'away_km'   => $ride->pickup_distance_km,
            'trip_km'   => (float) $ride->distance_km,
            'minutes'   => (int) $ride->duration_min,
            'fare'      => $cur . ' ' . number_format($ride->fare, 0),
            // The fare is the rider's, whole: the platform is paid by the
            // package, not by a share of the trip.
            'earning'   => $cur . ' ' . number_format($ride->fare, 0),
            'passenger' => optional($ride->passenger)->name,
            // Who the rider would be carrying matters as much as where to.
            'standing'  => $rides->passengerStanding((int) $ride->passenger_id),
            'accept_url' => route('rider.trip.accept', $ride->id),
            // Offering a price of their own, rather than taking the
            // platform's figure. The bounds come back with it so the screen
            // can refuse an impossible number before it is sent.
            'offer_url'  => route('rider.offer.send', $ride->id),
            'suggested'  => $rides->suggestedOffer($rider, $ride),
            'bounds'     => $rides->offerBounds($ride),
            // The offer this rider already has standing on the trip, if any.
            // It carries its own id so the screen can offer to take it back,
            // and the formatted figure so the card is not left printing a
            // bare 10259.55 next to fares that are shown with a currency.
            'my_offer'   => ($mine = \App\RideOffer::where('ride_id', $ride->id)
                    ->where('rider_id', $rider->id)
                    ->whereIn('status', [\App\RideOffer::PENDING, \App\RideOffer::ACCEPTED])
                    ->first())
                ? [
                    'id'           => $mine->id,
                    'fare'         => (float) $mine->fare,
                    'label'        => $cur . ' ' . number_format($mine->fare, 0),
                    'withdraw_url' => route('rider.offer.withdraw', $mine->id),
                ]
                : null,
        ])->values();
    }

    /** Take one of the trips on offer. */
    public function accept(Request $request, $id)
    {
        $rider = $this->rider();

        if (! $rider) {
            return response()->json(['ok' => false], 403);
        }

        try {
            app(RideService::class)->accept($rider, (int) $id);
        } catch (RideException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 409);
        }

        return response()->json(['ok' => true, 'redirect' => route('rider.trip')]);
    }

    /** The job in hand. */
    public function trip()
    {
        $rider = $this->rider();
        $rides = app(RideService::class);
        $ride  = $rides->activeTripFor($rider);

        if (! $ride) {
            toastr_error(__('You are not on a trip right now.'));

            return redirect()->route('rider.dashboard');
        }

        return view('frontend.user.rider.trip', [
            'rider'    => $rider,
            'ride'     => $ride,
            'standing' => $rides->passengerStanding((int) $ride->passenger_id),
            'currency' => $rides->currency(),
            'earning'  => round($ride->fare, 2),
        ]);
    }

    /**
     * Move the job on: arrived, started, finished, or dropped.
     *
     * One endpoint for all four because the screen is one screen, and the
     * service decides whether the step asked for is legal from where the trip
     * actually is — not from what the button said.
     */
    public function tripAction(Request $request, $id, $action)
    {
        $rider = $this->rider();
        $rides = app(RideService::class);

        if (! $rider) {
            return response()->json(['ok' => false], 403);
        }

        $ride = Ride::where('id', $id)->where('rider_id', $rider->id)->first();

        if (! $ride) {
            return response()->json(['ok' => false, 'message' => __('That is not your trip.')], 404);
        }

        try {
            switch ($action) {
                case 'arrived':
                case 'start':
                    $ride = $rides->advance($rider, $ride, $action);
                    break;

                case 'complete':
                    $ride = $rides->complete($rider, $ride);
                    break;

                case 'cancel':
                    $request->validate(['reason' => 'nullable|string|max:255']);
                    $ride = $rides->cancelByRider($rider, $ride, $request->input('reason'));
                    break;

                default:
                    return response()->json(['ok' => false, 'message' => __('Unknown step.')], 422);
            }
        } catch (RideException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 409);
        }

        return response()->json([
            'ok'       => true,
            'status'   => $ride->status,
            'label'    => $ride->statusLabel(),
            'closed'   => $ride->isClosed(),
            'earning'  => (float) $ride->rider_earning,
            // A finished trip has one more thing to do on it, so it gets its
            // own screen rather than dropping the rider back on the feed.
            'redirect' => $ride->status === Ride::COMPLETED
                ? route('rider.trip.done', $ride->id)
                : ($ride->isClosed() ? route('rider.dashboard') : null),
        ]);
    }

    /**
     * The screen a rider lands on when a trip is finished.
     *
     * Shows what they made, and asks them to rate the passenger while the
     * trip is still fresh — which is the only moment anybody will do it.
     */
    public function tripDone($id)
    {
        $rider = $this->rider();
        $rides = app(RideService::class);

        $ride = Ride::with('passenger')
            ->where('id', $id)
            ->where('rider_id', $rider->id)
            ->firstOrFail();

        if ($ride->status !== Ride::COMPLETED) {
            return redirect()->route('rider.dashboard');
        }

        return view('frontend.user.rider.trip-done', [
            'rider'    => $rider,
            'ride'     => $ride,
            'standing' => $rides->passengerStanding((int) $ride->passenger_id),
            'currency' => $rides->currency(),
        ]);
    }

    /** Rate the passenger who was just carried. */
    public function ratePassenger(Request $request, $id)
    {
        $request->validate([
            'rating'  => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:500',
        ]);

        $rider = $this->rider();

        if (! $rider) {
            return response()->json(['ok' => false], 403);
        }

        $ride = Ride::where('id', $id)->where('rider_id', $rider->id)->first();

        if (! $ride) {
            return response()->json(['ok' => false, 'message' => __('That is not your trip.')], 404);
        }

        try {
            app(RideService::class)->ratePassenger(
                $rider, $ride, (int) $request->rating, $request->input('comment')
            );
        } catch (RideException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 409);
        }

        return response()->json(['ok' => true, 'message' => __('Thanks for the rating.')]);
    }

    /**
     * What passengers have said.
     *
     * A rider can see their own average, the shape behind it and what people
     * wrote — but not who wrote it. A rating has to be safe to give honestly,
     * and a rider who can put a name to a complaint makes it less so.
     */
    public function ratings()
    {
        $rider = $this->rider();
        $rides = app(RideService::class);

        return view('frontend.user.rider.ratings', [
            'rider'     => $rider,
            'breakdown' => $rides->ratingBreakdown($rider),
            'ratings'   => $rides->recentRatings($rider, 30),
        ]);
    }

    /** What this rider has earned, and from which trips. */
    public function earnings()
    {
        $rider = $this->rider();
        $rides = app(RideService::class);

        $completed = Ride::where('rider_id', $rider->id)
            ->where('status', Ride::COMPLETED);

        return view('frontend.user.rider.earnings', [
            'rider'    => $rider,
            'currency' => $rides->currency(),
            'balance'  => $rides->walletBalance($rider->user_id),
            'today'    => (float) (clone $completed)->whereDate('completed_at', today())->sum('rider_earning'),
            'week'     => (float) (clone $completed)
                ->where('completed_at', '>=', now()->subDays(7))->sum('rider_earning'),
            'lifetime' => (float) (clone $completed)->sum('rider_earning'),
            'trips'    => Ride::where('rider_id', $rider->id)
                ->whereIn('status', Ride::CLOSED)
                ->orderByDesc('id')
                ->paginate(15),
        ]);
    }
    /* ------------------------------------------------------------ packages */

    /**
     * What this rider can buy, and what they are on.
     *
     * Only the rider's own category is shown. A package for a car is not a
     * cheaper option for somebody on a motorbike, it is the wrong thing, and
     * offering it would only invite the mistake.
     */
    /* --------------------------------------------------------------- offers */

    /**
     * Put a price to a passenger who has asked for a ride.
     *
     * This is the rider approaching the passenger rather than the other way
     * round: the trip stays open, and the passenger chooses between whoever
     * has offered. Answers JSON — the dashboard sends it without leaving.
     */
    public function sendOffer(Request $request, $id)
    {
        $request->validate([
            'fare'    => 'required|numeric|min:0',
            'note'    => 'nullable|string|max:255',
            'eta_min' => 'nullable|integer|between:1,120',
        ]);

        $rider = $this->rider();

        if (! $rider) {
            return response()->json(['ok' => false], 403);
        }

        try {
            $offer = app(RideService::class)->sendOffer(
                $rider,
                (int) $id,
                (float) $request->input('fare'),
                $request->input('note'),
                $request->filled('eta_min') ? (int) $request->input('eta_min') : null
            );
        } catch (RideException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 409);
        }

        return response()->json([
            'ok'    => true,
            'offer' => [
                'id'           => $offer->id,
                'fare'         => (float) $offer->fare,
                'label'        => app(RideService::class)->currency() . ' ' . number_format($offer->fare, 0),
                'withdraw_url' => route('rider.offer.withdraw', $offer->id),
            ],
            'message' => __('Your price has been sent. The passenger will choose from the riders who offered.'),
        ]);
    }

    /** Take a price back off the table. */
    public function withdrawOffer(Request $request, $id)
    {
        $rider = $this->rider();

        if (! $rider) {
            return response()->json(['ok' => false], 403);
        }

        try {
            app(RideService::class)->withdrawOffer($rider, (int) $id);
        } catch (RideException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 409);
        }

        return response()->json(['ok' => true, 'message' => __('Offer withdrawn.')]);
    }

    /* -------------------------------------------------------- own pricing */

    /** What this rider charges, used to fill in the offers they send. */
    public function savePricing(Request $request)
    {
        $request->validate([
            'base_fare' => 'nullable|numeric|min:0',
            'per_km'    => 'nullable|numeric|min:0',
        ]);

        $rider = $this->rider();

        if (! $rider || ! $rider->isApproved()) {
            toastr_error(__('Your rider account is not approved yet.'));

            return redirect()->route('rider.status');
        }

        $clearing = ! $request->filled('base_fare') && ! $request->filled('per_km');

        try {
            app(RideService::class)->setRiderPricing(
                $rider,
                $clearing ? null : (float) $request->input('base_fare'),
                $clearing ? null : (float) $request->input('per_km')
            );
        } catch (RideException $e) {
            toastr_error($e->getMessage());

            return redirect()->route('rider.packages');
        }

        toastr_success($clearing
            ? __('You are back on the standard rates.')
            : __('Your prices have been saved.'));

        return redirect()->route('rider.packages');
    }

    public function packages()
    {
        $rider = $this->rider();
        $rides = app(RideService::class);
        $s     = $rides->settings();

        return view('frontend.user.rider.packages', [
            'rider'    => $rider,
            'current'  => $rides->activeSubscriptionFor($rider),
            'packages' => $rides->packagesFor($rider),
            'category' => $rider->vehicleType,
            'currency' => $rides->currency(),
            'balance'  => $rides->walletBalance((int) $rider->user_id),
            // A rider picking a package is also deciding what to charge, so
            // both are settled on the one screen.
            'entitlement'  => $rides->canRide($rider),
            'pricing_open' => $s['rider_price'],
            'platform'     => [
                'base'   => $s['base'],
                'per_km' => $s['per_km'],
                'max_mult' => $s['offer_max'],
            ],
        ]);
    }

    public function subscribe(Request $request, $id)
    {
        $request->validate([
            'base_fare' => 'nullable|numeric|min:0',
            'per_km'    => 'nullable|numeric|min:0',
        ]);

        $rider   = $this->rider();
        $package = RidePackage::findOrFail($id);
        $rides   = app(RideService::class);

        try {
            $subscription = $rides->subscribe($rider, $package);

            /*
             * Prices are saved after the package, and a bad price does not
             * undo the purchase: the rider has paid, and being told their
             * figure was out of range is a smaller problem than a package
             * that silently did not happen.
             */
            if ($request->filled('base_fare') && $request->filled('per_km')) {
                try {
                    $rides->setRiderPricing(
                        $rider,
                        (float) $request->input('base_fare'),
                        (float) $request->input('per_km')
                    );
                } catch (RideException $e) {
                    toastr_error($e->getMessage());
                }
            }
        } catch (RideException $e) {
            toastr_error($e->getMessage());

            return redirect()->route('rider.packages');
        }

        // Packages run out by trips taken, not by a date, so there is no date
        // to quote back.
        toastr_success(__('You are on :name — :limit.', [
            'name'  => $subscription->package_name,
            'limit' => $subscription->isUnlimited()
                ? __('no trip limit')
                : trans_choice('{1} :count trip|[2,*] :count trips', $subscription->ride_limit, ['count' => $subscription->ride_limit]),
        ]));

        return redirect()->route('rider.dashboard');
    }

}
