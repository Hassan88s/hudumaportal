@extends('frontend.ride.master')

@section('title', __('Trip #:id', ['id' => $ride->id]))
@section('back', route('ride.index'))

@section('style')
<style>
    /* The riders who have offered. This is the one decision the passenger
       has while waiting, so it sits directly under the status and each row
       leads with the price. */
    .offers .ofr {
        display: flex; align-items: center; gap: 12px;
        padding: 13px 0; border-top: 1px solid rgba(125,125,125,.2);
    }
    .offers .ofr:first-of-type { border-top: 0; }
    .offers .ofr .who { flex: 1 1 auto; min-width: 0; }
    .offers .ofr .nm { font-weight: 700; font-size: 15px; }
    .offers .ofr .dt { font-size: 13px; color: var(--muted); margin-top: 2px; }
    .offers .ofr .dt .st { color: var(--warn); }
    .offers .ofr .pr { font-weight: 800; font-size: 18px; white-space: nowrap; }
    .offers .ofr .go { flex: 0 0 auto; }
    .offers .ofr .go .btn { width: auto; margin: 0; padding: 9px 15px; font-size: 14px; }
    .offers .cheap { font-size: 12px; font-weight: 700; color: var(--accent); }
    .offers .note { font-size: 13px; margin-top: 3px; }
</style>
<style>
    /* Where the rider is. Only drawn once the trip has one, because an
       empty map while riders are still being asked says nothing. */
    #trackMap {
        height: 240px; border-radius: var(--radius);
        border: 1px solid var(--line); background: #0d1420;
        margin-bottom: 16px;
    }
    #trackMap.hidden { display: none; }

    /* The rider on the map: the vehicle they actually drive, sitting upright
       so it can be read, with a pointer around it facing the way they are
       going. Upright matters more than it sounds -- a motorbike turned on
       its side to face west is a shape nobody recognises. */
    .rider-puck { position: absolute; width: 0; height: 0; pointer-events: none; }

    .rider-puck .body {
        position: absolute; left: 0; top: 0;
        transform: translate(-50%, -50%);
        width: 36px; height: 36px; border-radius: 50%;
        background: #22c55e; border: 2.5px solid #fff;
        box-shadow: 0 2px 9px rgba(0, 0, 0, .45);
        display: flex; align-items: center; justify-content: center;
    }

    .rider-puck .body i { font-size: 20px; line-height: 1; color: #06231a; }

    /* Hidden until the rider has moved far enough to have a direction: before
       that the pointer would be guessing, and a guess that says north while
       the rider drives south is worse than no pointer at all. */
    .rider-puck .dir {
        position: absolute; left: 0; top: 0;
        width: 58px; height: 58px;
        transform: translate(-50%, -50%);
        opacity: 0; transition: transform .45s linear, opacity .3s;
    }
    .rider-puck.moving .dir { opacity: 1; }

    .rider-puck .dir::before {
        content: ''; position: absolute; left: 50%; top: 0;
        transform: translateX(-50%);
        border-left: 6px solid transparent;
        border-right: 6px solid transparent;
        border-bottom: 10px solid #22c55e;
        filter: drop-shadow(0 1px 1px rgba(0, 0, 0, .5));
    }

    .track-note { font-size: 12.5px; color: var(--muted); text-align: center; margin: -8px 0 16px; }
    .track-note.hidden { display: none; }

    /* Said out loud when the rider's phone goes quiet, because a dot that has
       stopped looks the same whether the rider stopped or their phone did. */
    .track-stale {
        font-size: 12.5px; text-align: center; margin: -8px 0 16px;
        color: var(--warn);
    }
    .track-stale.hidden { display: none; }

    .stage { text-align: center; padding: 26px 18px; }
    .stage .big { font-size: 21px; font-weight: 700; margin-bottom: 6px; }
    .stage .sub { color: var(--muted); font-size: 14px; }

    .pulse {
        width: 46px; height: 46px; margin: 0 auto 16px;
        border-radius: 50%;
        border: 3px solid var(--line); border-top-color: var(--accent);
        animation: spin 1s linear infinite;
    }
    @keyframes spin { to { transform: rotate(360deg); } }
    .pulse.stop { animation: none; border-top-color: var(--line); }

    .route { position: relative; padding-left: 26px; }
    .route .leg { padding: 6px 0; }
    .route .leg .where { font-size: 15px; }
    .route .leg .what  { color: var(--muted); font-size: 12px; text-transform: uppercase; letter-spacing: .04em; }
    .route .bullet { position: absolute; left: 0; width: 12px; height: 12px; border-radius: 50%; }
    .route .b1 { top: 12px; background: var(--accent); }
    .route .b2 { bottom: 14px; background: var(--danger); }
    .route .line { position: absolute; left: 5px; top: 24px; bottom: 26px; width: 2px; background: var(--line); }

    .who { display: flex; align-items: center; gap: 14px; }
    .who .av {
        width: 48px; height: 48px; border-radius: 50%;
        background: var(--line); display: flex; align-items: center; justify-content: center;
        font-size: 22px; color: var(--muted);
    }
    .who .nm { font-weight: 700; }
    .who .dt { color: var(--muted); font-size: 13px; }
    .who .rated .st { color: var(--warn); letter-spacing: 1px; }

    .stars { display: flex; gap: 8px; justify-content: center; margin: 6px 0 16px; }
    .stars button {
        background: transparent; border: 0; font-size: 34px; line-height: 1;
        color: var(--line); cursor: pointer; padding: 0;
    }
    .stars button.on { color: var(--warn); }
</style>
@endsection

@section('content')

    <div class="card stage" id="stage">
        <div class="pulse {{ $ride->isLive() ? '' : 'stop' }}" id="pulse"></div>
        <div class="big" id="stageText">{{ $ride->statusLabel() }}</div>
        <div class="sub" id="stageSub">
            @if ($ride->isSearching())
                {{ __('We are asking riders near you.') }}
            @elseif ($ride->status === \App\Ride::COMPLETED)
                {{ __('Hope it was a good trip.') }}
            @else
                &nbsp;
            @endif
        </div>
    </div>

    {{-- Riders put a price to this trip; the passenger picks one. Hidden
         once somebody has been chosen, because there is nothing left to
         decide. --}}
    <div class="card offers" id="offersCard" style="{{ $ride->isSearching() && $offers->count() ? '' : 'display:none' }}">
        <h2>{{ __('Riders offering') }}</h2>
        <p class="muted" style="font-size:13px;margin:-4px 0 10px">
            {{ __('Pick the one you want. The fare becomes their price — the difference against the :amount already held is settled on your wallet.', [
                'amount' => $currency . ' ' . number_format($ride->estimate_fare ?: $ride->fare, 0),
            ]) }}
        </p>
        <div id="offersList">
            @foreach ($offers as $i => $offer)
                <div class="ofr">
                    <div class="who">
                        <div class="nm">
                            {{ $offer->rider->full_name ?: optional($offer->rider->user)->name }}
                            @if ($i === 0 && $offers->count() > 1)
                                <span class="cheap">{{ __('cheapest') }}</span>
                            @endif
                        </div>
                        <div class="dt">
                            @if ($offer->rider->rating_count)
                                <span class="st">★</span> {{ number_format($offer->rider->averageRating(), 1) }} ·
                            @else
                                {{ __('New rider') }} ·
                            @endif
                            {{ trans_choice('{1} :count trip|[2,*] :count trips', $offer->rider->total_trips, ['count' => $offer->rider->total_trips]) }}
                            @if ($offer->eta_min) · {{ __(':min min away', ['min' => $offer->eta_min]) }} @endif
                        </div>
                        @if ($offer->note)
                            <div class="note">{{ $offer->note }}</div>
                        @endif
                    </div>
                    <div class="pr">{{ $currency }} {{ number_format($offer->fare, 0) }}</div>
                    <div class="go">
                        <form method="POST" action="{{ route('ride.offer.accept', [$ride->id, $offer->id]) }}">
                            @csrf
                            <button type="submit" class="btn">{{ __('Choose') }}</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div id="trackMap" class="hidden"></div>
    <div id="trackNote" class="track-note hidden">{{ __('This updates every few seconds as the rider moves.') }}</div>
    <div id="trackStale" class="track-stale hidden"></div>

    <div class="card" id="riderCard" style="{{ $ride->rider ? '' : 'display:none' }}">
        <h2>{{ __('Your rider') }}</h2>
        <div class="who">
            <div class="av"><i id="rIcon"
                class="{{ $ride->rider ? (optional($ride->rider->vehicleType)->icon() ?: 'las la-user') : 'las la-user' }}"></i></div>
            <div style="flex:1">
                <div class="nm" id="rName">{{ $ride->rider ? ($ride->rider->full_name ?: optional($ride->rider->user)->name) : '' }}</div>
                <div class="dt" id="rMeta">
                    @if ($ride->rider)
                        {{ $ride->rider->bike_plate }}
                        @if ($ride->rider->bike_model) · {{ $ride->rider->bike_model }} @endif
                    @endif
                </div>
                {{-- A rider's standing is the one thing a passenger waiting at
                     the roadside actually wants to know about them. --}}
                <div class="dt rated" id="rStars">
                    @if ($ride->rider && $ride->rider->rating_count)
                        <span class="st">{{ str_repeat('★', (int) round($ride->rider->averageRating())) }}</span>
                        {{ number_format($ride->rider->averageRating(), 1) }}
                        · {{ trans_choice('{1} trip|[2,*] :count trips', $ride->rider->total_trips, ['count' => $ride->rider->total_trips]) }}
                    @elseif ($ride->rider)
                        {{ __('New rider') }}
                    @endif
                </div>
            </div>
        </div>
        <a class="btn btn-ghost btn-sm" id="rCall" style="margin-top:14px;{{ optional($ride->rider)->phone ? '' : 'display:none' }}"
           href="tel:{{ optional($ride->rider)->phone }}">
            <i class="las la-phone"></i> {{ __('Call the rider') }}
        </a>
    </div>

    <div class="card">
        <h2>{{ __('Your trip') }}</h2>
        <div class="route">
            <span class="bullet b1"></span>
            <span class="line"></span>
            <span class="bullet b2"></span>
            <div class="leg">
                <div class="what">{{ __('Pick-up') }}</div>
                <div class="where">{{ $ride->pickup_address ?: __('Point on the map') }}</div>
            </div>
            <div class="leg">
                <div class="what">{{ __('Drop-off') }}</div>
                <div class="where">{{ $ride->dropoff_address ?: __('Point on the map') }}</div>
            </div>
        </div>

        <div style="margin-top:16px">
            <div class="kv"><span class="k">{{ __('Fare') }}</span><span class="v">{{ $currency }} {{ number_format($ride->fare, 0) }}</span></div>
            <div class="kv"><span class="k">{{ __('Distance') }}</span><span class="v">{{ $ride->distance_km }} km</span></div>
            <div class="kv"><span class="k">{{ __('Estimated time') }}</span><span class="v">{{ $ride->duration_min }} {{ __('min') }}</span></div>
            @if ($ride->refunded_amount > 0)
                <div class="kv"><span class="k">{{ __('Returned to your wallet') }}</span><span class="v">{{ $currency }} {{ number_format($ride->refunded_amount, 0) }}</span></div>
            @endif
            @if ($ride->cancellation_fee > 0)
                <div class="kv"><span class="k">{{ __('Cancellation fee') }}</span><span class="v">{{ $currency }} {{ number_format($ride->cancellation_fee, 0) }}</span></div>
            @endif
        </div>
    </div>

    {{-- Cancelling --}}
    <div id="cancelBox" style="{{ in_array($ride->status, [\App\Ride::SEARCHING, \App\Ride::ACCEPTED, \App\Ride::ARRIVED]) ? '' : 'display:none' }}">
        <div class="card">
            <h2>{{ __('Need to cancel?') }}</h2>
            <p class="muted" id="cancelNote">
                @if ($ride->isFreeToCancel())
                    {{ __('Nobody has accepted yet, so this costs you nothing.') }}
                @elseif ($settings['cancel_fee'] > 0)
                    {{ __('A rider is already on the way. :fee will be kept as a cancellation fee.', ['fee' => $currency . ' ' . number_format($settings['cancel_fee'], 0)]) }}
                @else
                    {{ __('A rider is already on the way.') }}
                @endif
            </p>
            <button type="button" class="btn btn-danger btn-sm" id="cancelBtn">{{ __('Cancel this trip') }}</button>
        </div>
    </div>

    {{-- Rating, once the trip is done --}}
    @if ($ride->status === \App\Ride::COMPLETED && $ride->rating === null)
        <div class="card" id="rateBox">
            <h2>{{ __('How was the ride?') }}</h2>
            <div class="stars" id="stars">
                @for ($i = 1; $i <= 5; $i++)
                    <button type="button" data-star="{{ $i }}" aria-label="{{ $i }}">★</button>
                @endfor
            </div>
            <textarea id="rateComment" rows="3" placeholder="{{ __('Anything you want to add? (optional)') }}"></textarea>
            <button type="button" class="btn" id="rateBtn" disabled>{{ __('Send rating') }}</button>
        </div>
    @endif

    @if ($ride->isClosed())
        <a href="{{ route('ride.index') }}" class="btn">{{ __('Book another ride') }}</a>
    @endif

    <div id="msg" class="alert alert-error" style="display:none; margin-top:16px"></div>

@endsection

@section('script')
@if (config('broadcasting.connections.pusher.key') && in_array((int) $ride->status, [0, 1, 2, 3], true))
    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>
@endif
<script>
(function () {
    'use strict';

    var T = {
        free:    @json(__('Nobody has accepted yet, so this costs you nothing.')),
        onWay:   @json(__('A rider is already on the way.')),
        failed:  @json(__('Something went wrong. Try again.')),
        sure:    @json(__('Cancel this trip?')),
        sending: @json(__('Sending…')),
        asking:  @json(__('We are asking riders near you.')),
        done:    @json(__('Hope it was a good trip.')),
        thanks:  @json(__('Thanks for the rating.')),
        trips:   @json(__(':count trips')),
        newRider: @json(__('New rider')),
        seenSecs: @json(__('Last seen :count seconds ago')),
        seenMins: @json(__('Last seen :count minutes ago — their phone may have stopped reporting')),
        choose:  @json(__('Choose')),
        cheapest: @json(__('cheapest')),
        etaMin:  @json(__(':min min away')),
        taken:   @json(__('That offer is no longer available.'))
    };

    var urls = {
        status: @json(route('ride.trip.status', $ride->id)),
        cancel: @json(route('ride.trip.cancel', $ride->id)),
        rate:   @json(route('ride.trip.rate', $ride->id))
    };

    var els = {
        pulse:  document.getElementById('pulse'),
        text:   document.getElementById('stageText'),
        sub:    document.getElementById('stageSub'),
        rider:  document.getElementById('riderCard'),
        rName:  document.getElementById('rName'),
        rMeta:  document.getElementById('rMeta'),
        rIcon:  document.getElementById('rIcon'),
        rStars: document.getElementById('rStars'),
        rCall:  document.getElementById('rCall'),
        cancel: document.getElementById('cancelBox'),
        cNote:  document.getElementById('cancelNote'),
        cBtn:   document.getElementById('cancelBtn'),
        offers: document.getElementById('offersCard'),
        oList:  document.getElementById('offersList'),
        msg:    document.getElementById('msg'),
        map:    document.getElementById('trackMap'),
        mapNote: document.getElementById('trackNote'),
        mapStale: document.getElementById('trackStale')
    };

    /* ------------------------------------------------- following the rider */

    /*
     * The trip's two ends never move, so they come from the page. The rider
     * does, so that marker is moved on every poll from the position their
     * phone last reported.
     */
    var PUSHER = {
        key:     @json(config('broadcasting.connections.pusher.key')),
        cluster: @json(config('broadcasting.connections.pusher.options.cluster'))
    };

    var TRIP = {
        pickup:  { lat: {{ (float) $ride->pickup_lat }},  lng: {{ (float) $ride->pickup_lng }} },
        dropoff: { lat: {{ (float) $ride->dropoff_lat }}, lng: {{ (float) $ride->dropoff_lng }} },
        live:    {{ in_array((int) $ride->status, \App\Ride::LIVE, true) ? 'true' : 'false' }}
    };

    var map = null, mk = {}, mapReady = false, followedOnce = false;

    function initTrack() {
        if (mapReady || !window.google || !google.maps) { return; }

        els.map.classList.remove('hidden');

        map = new google.maps.Map(els.map, {
            center: TRIP.pickup,
            zoom: 14,
            disableDefaultUI: true,
            zoomControl: true,
            gestureHandling: 'greedy'
        });

        mk.pickup = new google.maps.Marker({
            position: TRIP.pickup, map: map, label: 'A',
            title: @json(__('Pick-up'))
        });
        mk.dropoff = new google.maps.Marker({
            position: TRIP.dropoff, map: map, label: 'B',
            title: @json(__('Drop-off'))
        });

        mapReady = true;
        fitAll();
    }

    /** Take the map down once the trip is over: there is nobody left to follow. */
    function hideTrack() {
        if (!mapReady) { return; }

        els.map.classList.add('hidden');
        els.mapNote.classList.add('hidden');
        els.mapStale.classList.add('hidden');

        if (glide) { cancelAnimationFrame(glide); glide = null; }
    }

    function fitAll() {
        if (!map) { return; }

        var b = new google.maps.LatLngBounds();
        b.extend(mk.pickup.getPosition());
        b.extend(mk.dropoff.getPosition());
        if (mk.rider) { b.extend(mk.rider.getPosition()); }

        map.fitBounds(b, 50);
    }

    /*
     * The rider's marker.
     *
     * Positions arrive every few seconds, so setting them straight onto the
     * marker makes the rider teleport from one point to the next. Instead
     * each new fix is treated as a destination and the marker is walked
     * there over the time the next one is expected to take, which is what
     * turns a row of dots into something that reads as movement.
     *
     * The arrow also turns to face the way the rider is travelling, worked
     * out from the two points rather than asked for from the phone: a
     * browser only reports heading while moving fast enough, and on a
     * motorbike in traffic it mostly does not.
     */
    var glide = null, at = null, heading = 0;

    // Whatever the rider actually drives. The poll keeps this current, since
    // the trip has no rider at all when the page is first drawn.
    var riderGlyph = @json($ride->rider ? (optional($ride->rider->vehicleType)->icon() ?: 'las la-motorcycle') : 'las la-motorcycle');

    /*
     * A marker the passenger can read at a glance.
     *
     * This is drawn as a plain element over the map rather than as a map
     * marker, because a marker image cannot be turned: Google only rotates
     * its own vector symbols, and a motorbike is not one of them. An element
     * can be turned with CSS, which lets the vehicle sit upright and legible
     * while the pointer around it swings to face the way the rider is going.
     */
    function makeRiderPuck(position) {
        var o = new google.maps.OverlayView();

        var el = document.createElement('div');
        el.className = 'rider-puck';
        el.innerHTML = '<span class="dir"></span><span class="body"><i></i></span>';

        var dir   = el.querySelector('.dir');
        var glyph = el.querySelector('.body i');
        var shown = 0;

        o.__pos = new google.maps.LatLng(position.lat, position.lng);

        o.onAdd    = function () { this.getPanes().floatPane.appendChild(el); };
        o.onRemove = function () { if (el.parentNode) { el.parentNode.removeChild(el); } };

        o.draw = function () {
            var pr = this.getProjection();
            if (!pr) { return; }

            var pt = pr.fromLatLngToDivPixel(this.__pos);
            if (!pt) { return; }

            el.style.left = pt.x + 'px';
            el.style.top  = pt.y + 'px';
        };

        o.setPosition = function (ll) {
            this.__pos = new google.maps.LatLng(ll.lat, ll.lng);
            this.draw();
        };

        o.getPosition = function () { return this.__pos; };

        o.setGlyph = function (cls) {
            if (cls && glyph.className !== cls) { glyph.className = cls; }
        };

        /*
         * Turn the pointer the short way round. Going from 350 to 10 degrees
         * is twenty degrees of turn, but a transition told to animate between
         * those two numbers takes the long way and spins the pointer almost
         * the whole way back, which on screen looks like the rider span round.
         */
        o.setHeading = function (deg) {
            shown += ((deg - shown) % 360 + 540) % 360 - 180;

            el.classList.add('moving');
            dir.style.transform = 'translate(-50%, -50%) rotate(' + shown + 'deg)';
        };

        o.setGlyph(riderGlyph);

        return o;
    }

    /** Degrees clockwise from north, from one point to the next. */
    function bearing(a, b) {
        var r = Math.PI / 180;
        var y = Math.sin((b.lng - a.lng) * r) * Math.cos(b.lat * r);
        var x = Math.cos(a.lat * r) * Math.sin(b.lat * r)
              - Math.sin(a.lat * r) * Math.cos(b.lat * r) * Math.cos((b.lng - a.lng) * r);

        return (Math.atan2(y, x) / r + 360) % 360;
    }

    function showRiderAt(lat, lng) {
        if (!mapReady) { return; }

        var to = { lat: Number(lat), lng: Number(lng) };

        if (!mk.rider) {
            at = to;
            mk.rider = makeRiderPuck(to);
            mk.rider.setMap(map);

            // Widen to take the rider in the first time they appear, then
            // leave the view alone: a map that re-centres every few seconds
            // is one a passenger cannot read or pan.
            els.mapNote.classList.remove('hidden');

            if (!followedOnce) { followedOnce = true; fitAll(); }
            return;
        }

        var from = at || mk.rider.getPosition().toJSON();

        // The same fix again: nothing to walk, and turning the arrow on a
        // standing still rider would only make it spin.
        if (Math.abs(from.lat - to.lat) < 1e-7 && Math.abs(from.lng - to.lng) < 1e-7) {
            return;
        }

        heading = bearing(from, to);

        if (glide) { cancelAnimationFrame(glide); }

        var started = null;
        var SPAN = 4500;   // a little under the gap between fixes, so it
                           // arrives rather than still being on its way

        (function step(now) {
            if (started === null) { started = now; }

            var t = Math.min(1, (now - started) / SPAN);
            // Ease out: vehicles slow into a position rather than stopping dead.
            var e = 1 - Math.pow(1 - t, 3);

            at = {
                lat: from.lat + (to.lat - from.lat) * e,
                lng: from.lng + (to.lng - from.lng) * e
            };

            mk.rider.setPosition(at);
            mk.rider.setHeading(heading);

            if (t < 1) { glide = requestAnimationFrame(step); }
            else { glide = null; at = to; }
        })(performance.now());
    }

    /**
     * Say so when the rider's phone stops reporting.
     *
     * Without this a dot frozen because the rider locked their screen is
     * indistinguishable from a rider sitting in traffic, and the passenger
     * waits on a picture that stopped being true minutes ago.
     */
    function freshness(seconds) {
        if (seconds === null || seconds === undefined || seconds < 45) {
            els.mapStale.classList.add('hidden');
            return;
        }

        els.mapStale.classList.remove('hidden');
        els.mapStale.textContent = seconds < 120
            ? T.seenSecs.replace(':count', Math.round(seconds))
            : T.seenMins.replace(':count', Math.round(seconds / 60));
    }

    function post(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': window.RIDER.csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: JSON.stringify(body || {})
        }).then(function (r) {
            return r.json().then(function (d) { return { ok: r.ok, d: d }; });
        });
    }

    function esc(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    /*
     * Redraw the riders who have offered.
     *
     * Rebuilt from scratch on every poll rather than merged: offers come and
     * go as riders take other trips, and a stale row is worse than a flicker
     * when the thing being shown is a price somebody will be charged.
     */
    function paintOffers(list) {
        if (!list.length) {
            els.offers.style.display = 'none';
            els.oList.innerHTML = '';
            return;
        }

        els.offers.style.display = '';
        els.oList.innerHTML = '';

        list.forEach(function (o, i) {
            var row = document.createElement('div');
            row.className = 'ofr';

            var stars = o.rider.rating
                ? '<span class="st">\u2605</span> ' + Number(o.rider.rating).toFixed(1) + ' \u00b7 '
                : T.newRider + ' \u00b7 ';

            row.innerHTML =
                '<div class="who">'
                  + '<div class="nm">' + esc(o.rider.name)
                  + (i === 0 && list.length > 1 ? ' <span class="cheap">' + T.cheapest + '</span>' : '')
                  + '</div>'
                  + '<div class="dt">' + stars + T.trips.replace(':count', o.rider.trips)
                  + (o.eta ? ' \u00b7 ' + T.etaMin.replace(':min', o.eta) : '')
                  + '</div>'
                  + (o.note ? '<div class="note">' + esc(o.note) + '</div>' : '')
                + '</div>'
                + '<div class="pr">' + esc(o.fare) + '</div>';

            var go = document.createElement('div');
            go.className = 'go';

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn';
            btn.textContent = T.choose;
            btn.addEventListener('click', function () {
                btn.disabled = true;
                btn.textContent = T.sending;

                post(o.accept_url, {})
                    .then(function (res) {
                        if (!res.ok || !res.d.ok) { throw new Error(res.d.message || T.taken); }
                        say(res.d.message || '');
                        // Accepting changes the whole page: a rider is now
                        // assigned and the offers are gone. Let the next
                        // status answer redraw it.
                        check();
                    })
                    .catch(function (e) {
                        btn.disabled = false;
                        btn.textContent = T.choose;
                        say(e.message || T.taken);
                    });
            });

            go.appendChild(btn);
            row.appendChild(go);
            els.oList.appendChild(row);
        });
    }

    function say(text) {
        els.msg.style.display = text ? '' : 'none';
        els.msg.textContent = text || '';
    }

    /* --------------------------------------------------------- the waiting */

    var poll = null;
    var lastStatus = {{ (int) $ride->status }};

    function paint(d) {
        els.text.textContent = d.label;

        // The status the page was built with goes stale the moment the trip
        // moves on, so it is taken from the poll rather than trusted. Without
        // this a passenger who is already watching while riders bid keeps a
        // dead map long after their rider has been accepted.
        TRIP.live = !!d.live;

        if (TRIP.live) { initTrack(); } else { hideTrack(); }

        els.sub.innerHTML = d.status === 0 ? T.asking
            : (d.status === 4 ? T.done : '&nbsp;');

        els.pulse.classList.toggle('stop', !d.live);

        paintOffers(d.offers || []);

        if (d.rider) {
            els.rider.style.display = '';
            els.rName.textContent = d.rider.name || '';
            els.rMeta.textContent = [d.rider.plate, d.rider.model].filter(Boolean).join(' · ');

            if (d.rider.icon) {
                els.rIcon.className = d.rider.icon;

                riderGlyph = d.rider.icon;
                if (mk.rider) { mk.rider.setGlyph(riderGlyph); }
            }

            // A rider who has not reported a position yet leaves the map with
            // just the two ends on it, rather than a marker at nowhere.
            if (TRIP.live && d.rider.lat !== null && d.rider.lng !== null) {
                showRiderAt(d.rider.lat, d.rider.lng);
                freshness(d.rider.seen_ago);
            }

            if (d.rider.rating) {
                els.rStars.innerHTML = '<span class="st">'
                    + '\u2605'.repeat(Math.round(d.rider.rating)) + '</span> '
                    + Number(d.rider.rating).toFixed(1)
                    + ' \u00b7 ' + T.trips.replace(':count', d.rider.trips);
            } else {
                els.rStars.textContent = T.newRider;
            }
            if (d.rider.phone) {
                els.rCall.style.display = '';
                els.rCall.setAttribute('href', 'tel:' + d.rider.phone);
            }
        }

        if (d.can_cancel) {
            els.cancel.style.display = '';
            els.cNote.textContent = d.free_cancel ? T.free : T.onWay;
        } else {
            els.cancel.style.display = 'none';
        }

        // Anything final changes the page enough that a reload is simpler and
        // more honest than patching every section by hand.
        if (d.status !== lastStatus && d.closed) {
            clearInterval(poll);
            window.location.reload();
        }

        lastStatus = d.status;
    }

    function check() {
        fetch(urls.status, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (d) { if (d && d.ok) { paint(d); } })
        .catch(function () { /* one missed poll is not worth a message */ });
    }

    @if ($ride->isLive())
        poll = setInterval(check, 5000);
        check();
    @endif

    /* ------------------------------------------------------------ actions  */

    if (els.cBtn) {
        els.cBtn.addEventListener('click', function () {
            if (!window.confirm(T.sure)) { return; }

            els.cBtn.disabled = true;
            post(urls.cancel, {}).then(function (res) {
                if (!res.ok || !res.d.ok) { throw new Error(res.d.message || T.failed); }
                window.location.reload();
            }).catch(function (e) {
                say(e.message || T.failed);
                els.cBtn.disabled = false;
            });
        });
    }

    var starsBox = document.getElementById('stars');
    if (starsBox) {
        var chosen = 0;
        var rateBtn = document.getElementById('rateBtn');

        starsBox.addEventListener('click', function (e) {
            var btn = e.target.closest('button[data-star]');
            if (!btn) { return; }

            chosen = parseInt(btn.getAttribute('data-star'), 10);
            Array.prototype.forEach.call(starsBox.children, function (b, i) {
                b.classList.toggle('on', i < chosen);
            });
            rateBtn.disabled = false;
        });

        rateBtn.addEventListener('click', function () {
            rateBtn.disabled = true;
            rateBtn.textContent = T.sending;

            post(urls.rate, {
                rating: chosen,
                comment: document.getElementById('rateComment').value || null
            }).then(function (res) {
                if (!res.ok || !res.d.ok) { throw new Error(res.d.message || T.failed); }
                document.getElementById('rateBox').innerHTML =
                    '<p class="muted" style="margin:0">' + T.thanks + '</p>';
            }).catch(function (e) {
                say(e.message || T.failed);
                rateBtn.disabled = false;
            });
        });
    }

    /*
     * The Maps script loads on its own schedule, and the rider's last known
     * position is already on the page when it arrives. So the map is built
     * from whichever happens first -- the script loading, or the next poll.
     *
     * If it never loads, nothing here runs and the rest of the page is
     * exactly as it was: the trip, the fare and the rider's details do not
     * depend on a map.
     */
    /* ------------------------------------------------------ the live feed */

    /*
     * Pusher pushes each position the moment the rider's phone reports it,
     * instead of the passenger's screen asking every few seconds and being
     * up to that long behind.
     *
     * The poll is kept, slowed right down: it is what carries the rest of
     * the trip -- the status, the offers, the fare -- and it is also the
     * safety net for when the socket cannot connect at all. Nothing here is
     * required for the page to work.
     */
    function startLiveFeed() {
        if (!window.Pusher || !PUSHER.key) { return; }

        try {
            var pusher = new Pusher(PUSHER.key, {
                cluster: PUSHER.cluster,
                forceTLS: true,
                authEndpoint: @json(url('broadcasting/auth')),
                auth: { headers: { 'X-CSRF-TOKEN': window.RIDER.csrf } }
            });

            var channel = pusher.subscribe('private-ride.{{ $ride->id }}');

            channel.bind('rider.moved', function (d) {
                if (!d || d.lat === undefined || d.lng === undefined) { return; }
                initTrack();
                showRiderAt(d.lat, d.lng);
                freshness(0);
            });

            // Only once the socket is actually up: a subscription that was
            // refused must not slow the poll the page then depends on.
            channel.bind('pusher:subscription_succeeded', function () {
                if (poll) { clearInterval(poll); poll = setInterval(check, 15000); }
            });

            channel.bind('pusher:subscription_error', function () {
                /* the poll carries on at its normal pace */
            });
        } catch (e) {
            /* no live feed; the poll is the whole story, as before */
        }
    }

    window.__trackReady = function () {
        if (!TRIP.live) { return; }

        initTrack();

        @if ($ride->rider && $ride->rider->last_lat !== null && $ride->rider->last_lng !== null)
            showRiderAt({{ (float) $ride->rider->last_lat }}, {{ (float) $ride->rider->last_lng }});
        @endif
    };

    if (window.google && window.google.maps) { window.__trackReady(); }

    if (TRIP.live) { startLiveFeed(); }
})();
</script>

@php $mapKey = get_static_option('service_google_map_api_key'); @endphp
@if ($mapKey && in_array((int) $ride->status, \App\Ride::LIVE, true))
    {{-- For the whole life of the trip, not only once a rider is on it:
         the passenger is usually already watching this page when the
         acceptance lands, and a map that only arrives on the next reload
         is a map they never see. A finished or cancelled trip has nobody
         to follow, so there the script is not worth loading. --}}
    <script src="https://maps.googleapis.com/maps/api/js?key={{ $mapKey }}"
            onload="window.__trackReady && window.__trackReady()" async defer></script>
@endif
@endsection
