@extends('frontend.ride.master')

@section('title', __('Book a ride'))

@section('topright')
    <a href="{{ route('ride.history') }}" class="link">{{ __('My trips') }}</a>
@endsection

@section('style')
<link rel="stylesheet" href="{{ asset('assets/frontend/css/leaflet-1.9.4.css') }}">
<style>
    #map { height: 260px; border-radius: var(--radius); border: 1px solid var(--line); margin-bottom: 16px; background: #0d1420; }
    #map.hidden { display: none; }

    /* Leaflet ships light chrome. Only the furniture is darkened -- the tiles
       themselves are left alone, because an inverted map is a map nobody can
       read street names on. */
    .leaflet-container { background: #0d1420; font: inherit; }
    .leaflet-bar a, .leaflet-bar a:hover {
        background: var(--card); color: var(--text); border-bottom-color: var(--line);
    }
    .leaflet-bar a.leaflet-disabled { background: var(--card); color: var(--line); }
    .leaflet-control-attribution {
        background: rgba(15,22,35,.82); color: var(--muted); font-size: 10px;
    }
    .leaflet-control-attribution a { color: var(--muted); }

    /* A and B rather than two identical pins: which end is which has to be
       readable at a glance, on a small screen, outdoors. */
    .pin {
        width: 26px; height: 26px; border-radius: 50% 50% 50% 2px;
        transform: rotate(-45deg);
        display: grid; place-items: center;
        font-size: 12px; font-weight: 800; color: #04140a;
        box-shadow: 0 2px 6px rgba(0,0,0,.5);
        border: 2px solid rgba(255,255,255,.85);
    }
    .pin span { transform: rotate(45deg); }
    .pin-pick { background: var(--accent); }
    .pin-drop { background: var(--danger); color: #fff; }

    /* Address suggestions, under whichever box is being typed in. */
    .point { position: relative; }
    .sugg {
        position: absolute; z-index: 1000; left: 0; right: 0; top: 52px;
        background: var(--card); border: 1px solid var(--line); border-radius: 10px;
        overflow: hidden; box-shadow: 0 12px 28px rgba(0,0,0,.45);
    }
    .sugg button {
        display: block; width: 100%; text-align: left;
        padding: 11px 13px; border: 0; border-bottom: 1px solid var(--line);
        background: transparent; color: var(--text);
        font: inherit; font-size: 14px; cursor: pointer;
    }
    .sugg button:last-child { border-bottom: 0; }
    .sugg button:hover, .sugg button:focus { background: rgba(34,197,94,.12); }
    .sugg .sub { display: block; color: var(--muted); font-size: 12.5px; margin-top: 2px; }
    .sugg .none { padding: 11px 13px; color: var(--muted); font-size: 13.5px; }

    .point { position: relative; }
    .point .ico {
        position: absolute; left: 13px; top: 13px; font-size: 18px;
    }
    .point input { padding-left: 40px; }
    .ico-pick { color: var(--accent); }
    .ico-drop { color: var(--danger); }

    .locate {
        background: transparent; border: 1px solid var(--line); color: var(--muted);
        border-radius: 10px; padding: 9px 12px; font-size: 13px; cursor: pointer;
        margin: -8px 0 16px;
    }

    .quote .fare { font-size: 30px; font-weight: 800; letter-spacing: -.5px; }
    .quote .meta { color: var(--muted); font-size: 14px; margin-top: 2px; }

    .spin { color: var(--muted); font-size: 14px; }

    .trip-chip {
        display: flex; justify-content: space-between; gap: 10px;
        padding: 11px 0; border-bottom: 1px solid var(--line); font-size: 14px;
    }
    .trip-chip:last-child { border-bottom: 0; }
</style>
@endsection

@section('content')

    @if (! $settings['enabled'])
        <div class="alert alert-warn">{{ __('Ride booking is switched off at the moment.') }}</div>
    @endif

    <div id="map" class="hidden"></div>

    <div class="card">
        <h2>{{ __('Where to?') }}</h2>

        <div class="point">
            <i class="las la-dot-circle ico ico-pick"></i>
            <label for="pickup" class="sr-only" style="display:none">{{ __('Pick-up') }}</label>
            <input type="text" id="pickup" placeholder="{{ __('Pick-up point') }}" autocomplete="off">
        </div>

        <button type="button" class="locate" id="locateBtn">
            <i class="las la-crosshairs"></i> {{ __('Use my current location') }}
        </button>

        <div class="point">
            <i class="las la-map-marker ico ico-drop"></i>
            <input type="text" id="dropoff" placeholder="{{ __('Where are you going?') }}" autocomplete="off">
        </div>

        {{-- Shown only when the map could not load, so the page still works
             on a phone with no map tiles and a passenger can still be found. --}}
        <div id="manual" style="display:none">
            <div class="row">
                <div><label>{{ __('Pick-up latitude') }}</label><input type="number" step="any" id="plat"></div>
                <div><label>{{ __('Pick-up longitude') }}</label><input type="number" step="any" id="plng"></div>
            </div>
            <div class="row">
                <div><label>{{ __('Drop-off latitude') }}</label><input type="number" step="any" id="dlat"></div>
                <div><label>{{ __('Drop-off longitude') }}</label><input type="number" step="any" id="dlng"></div>
            </div>
        </div>

        <div id="hint" class="muted">{{ __('Set both points to see the price.') }}</div>
    </div>

    <div class="card quote" id="quoteCard" style="display:none">
        <h2>{{ __('Your fare') }}</h2>
        <div class="fare" id="fareText">—</div>
        <div class="meta" id="fareMeta"></div>

        <div style="margin-top:14px">
            <div class="kv">
                <span class="k">{{ __('Wallet balance') }}</span>
                <span class="v" id="balText">{{ $currency }} {{ number_format($balance, 0) }}</span>
            </div>
        </div>

        <div id="shortMsg" class="alert alert-error" style="display:none; margin-top:14px"></div>

        <button type="button" class="btn" id="bookBtn" style="margin-top:16px" disabled>
            {{ __('Book this ride') }}
        </button>

        <p class="muted" style="margin:12px 0 0">
            {{ __('The fare is taken from your wallet now and held until the trip ends. If no rider accepts, it comes straight back.') }}
        </p>
    </div>

    <div class="card">
        <h2>{{ __('How the price is worked out') }}</h2>
        <div class="kv"><span class="k">{{ __('Base fare') }}</span><span class="v">{{ $currency }} {{ number_format($settings['base']) }}</span></div>
        <div class="kv"><span class="k">{{ __('Per km') }}</span><span class="v">{{ $currency }} {{ number_format($settings['per_km']) }}</span></div>
        <div class="kv"><span class="k">{{ __('Per minute') }}</span><span class="v">{{ $currency }} {{ number_format($settings['per_minute']) }}</span></div>
        <div class="kv"><span class="k">{{ __('Minimum fare') }}</span><span class="v">{{ $currency }} {{ number_format($settings['minimum']) }}</span></div>
        @if ($settings['cancel_fee'] > 0)
            <div class="kv"><span class="k">{{ __('Cancelling after a rider accepts') }}</span><span class="v">{{ $currency }} {{ number_format($settings['cancel_fee']) }}</span></div>
        @endif
    </div>

    @if (count($recent))
        <div class="card">
            <h2>{{ __('Recent trips') }}</h2>
            @foreach ($recent as $old)
                <div class="trip-chip">
                    <span class="muted">{{ \Illuminate\Support\Str::limit($old->dropoff_address ?: __('Trip #:id', ['id' => $old->id]), 28) }}</span>
                    <span>{{ $currency }} {{ number_format($old->fare, 0) }}</span>
                </div>
            @endforeach
            <a href="{{ route('ride.history') }}" class="btn btn-ghost btn-sm" style="margin-top:14px">{{ __('See all trips') }}</a>
        </div>
    @endif

@endsection

@section('script')
<script src="{{ asset('assets/frontend/js/leaflet-1.9.4.js') }}"></script>
<script>
(function () {
    'use strict';

    @php
        /*
         * OpenStreetMap's own tiles by default. They are fine for the traffic
         * this has now, but their terms are written for light use: when ride
         * bookings grow, point this at a tile provider or a cache of your own
         * without touching the page.
         */
        $tileUrl = get_static_option('ride_map_tile_url')
            ?: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
        $tileAttr = get_static_option('ride_map_tile_attribution')
            ?: '&copy; OpenStreetMap contributors';
    @endphp

    var TILES = {
        url:         @json($tileUrl),
        attribution: @json($tileAttr),
        maxZoom:     19
    };

    var T = {
        both:      @json(__('Set both points to see the price.')),
        pricing:   @json(__('Working out the price…')),
        locating:  @json(__('Finding your location…')),
        denied:    @json(__('We could not get your location. Type the pick-up point instead.')),
        here:      @json(__('My location')),
        booking:   @json(__('Booking…')),
        book:      @json(__('Book this ride')),
        failed:    @json(__('Something went wrong. Try again.')),
        short:     @json(__('You need :amount more in your wallet.')),
        topup:     @json(__('Top up your wallet')),
        same:      @json(__('Pick-up and drop-off are the same place.')),
        noPlace:   @json(__('No place found by that name.')),
        searching: @json(__('Searching…'))
    };

    var urls = {
        quote:  @json(route('ride.quote')),
        book:   @json(route('ride.book')),
        wallet: @json($walletUrl)
    };

    var state  = { pickup: null, dropoff: null, quote: null };
    var els = {
        pickup:  document.getElementById('pickup'),
        dropoff: document.getElementById('dropoff'),
        hint:    document.getElementById('hint'),
        card:    document.getElementById('quoteCard'),
        fare:    document.getElementById('fareText'),
        meta:    document.getElementById('fareMeta'),
        bal:     document.getElementById('balText'),
        short:   document.getElementById('shortMsg'),
        book:    document.getElementById('bookBtn'),
        locate:  document.getElementById('locateBtn'),
        map:     document.getElementById('map'),
        manual:  document.getElementById('manual')
    };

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

    /* ------------------------------------------------------------- quoting */

    var quoteTimer = null;

    function scheduleQuote() {
        clearTimeout(quoteTimer);
        // A dragged marker fires constantly; one request after things settle
        // is both kinder to the server and less flickery to read.
        quoteTimer = setTimeout(getQuote, 350);
    }

    function getQuote() {
        if (!state.pickup || !state.dropoff) {
            els.card.style.display = 'none';
            els.hint.textContent = T.both;
            return;
        }

        els.hint.textContent = T.pricing;
        els.card.style.display = '';
        els.book.disabled = true;

        post(urls.quote, {
            pickup_lat:  state.pickup.lat,
            pickup_lng:  state.pickup.lng,
            dropoff_lat: state.dropoff.lat,
            dropoff_lng: state.dropoff.lng
        }).then(function (res) {
            if (!res.ok || !res.d.ok) { throw new Error(T.failed); }

            state.quote = res.d.quote;
            els.hint.textContent = '';

            els.fare.textContent = res.d.quote.currency + ' '
                + Number(res.d.quote.fare).toLocaleString();
            els.meta.textContent = res.d.quote.distance_km + ' km · '
                + res.d.quote.duration_min + ' min';
            els.bal.textContent  = res.d.quote.currency + ' '
                + Number(res.d.balance).toLocaleString();

            if (res.d.affords) {
                els.short.style.display = 'none';
                els.book.disabled = false;
            } else {
                els.short.style.display = '';
                els.short.innerHTML = T.short.replace(':amount',
                    res.d.quote.currency + ' ' + Number(res.d.shortfall).toLocaleString())
                    + ' <a href="' + urls.wallet + '" style="color:inherit;text-decoration:underline">'
                    + T.topup + '</a>';
                els.book.disabled = true;
            }
        }).catch(function (e) {
            els.hint.textContent = e.message || T.failed;
            els.card.style.display = 'none';
        });
    }

    /* ------------------------------------------------------------- booking */

    els.book.addEventListener('click', function () {
        if (!state.pickup || !state.dropoff) { return; }

        els.book.disabled = true;
        els.book.textContent = T.booking;

        post(urls.book, {
            pickup_lat:      state.pickup.lat,
            pickup_lng:      state.pickup.lng,
            pickup_address:  els.pickup.value || null,
            dropoff_lat:     state.dropoff.lat,
            dropoff_lng:     state.dropoff.lng,
            dropoff_address: els.dropoff.value || null
        }).then(function (res) {
            if (!res.ok || !res.d.ok) { throw new Error(res.d.message || T.failed); }
            window.location = res.d.redirect;
        }).catch(function (e) {
            els.short.style.display = '';
            els.short.textContent = e.message || T.failed;
            els.book.disabled = false;
            els.book.textContent = T.book;
        });
    });

    /* ------------------------------------------------------------ location */

    function currentPosition() {
        return new Promise(function (resolve, reject) {
            if (!navigator.geolocation) { reject(new Error('unsupported')); return; }
            navigator.geolocation.getCurrentPosition(resolve, reject, {
                enableHighAccuracy: true, timeout: 15000, maximumAge: 30000
            });
        });
    }

    els.locate.addEventListener('click', function () {
        els.hint.textContent = T.locating;

        currentPosition().then(function (p) {
            setPickup(p.coords.latitude, p.coords.longitude, T.here, true);
        }).catch(function () {
            els.hint.textContent = T.denied;
        });
    });

    /* ----------------------------------------------------------- the map   */

    /*
     * Leaflet over OpenStreetMap tiles, in place of the Google Maps SDK.
     *
     * No key to hold and no per-load billing, which is what a map a
     * passenger opens on every booking needs. Leaflet itself is served from
     * this site, so the only third party in the page is the tile server.
     */

    var map = null, markers = {};

    function pin(which) {
        return L.divIcon({
            className: '',
            html: '<div class="pin ' + (which === 'pickup' ? 'pin-pick' : 'pin-drop')
                + '"><span>' + (which === 'pickup' ? 'A' : 'B') + '</span></div>',
            iconSize: [26, 26],
            iconAnchor: [13, 26]
        });
    }

    function setPickup(lat, lng, label, recentre) {
        state.pickup = { lat: lat, lng: lng };
        if (label) { els.pickup.value = label; }
        if (document.getElementById('plat')) {
            document.getElementById('plat').value = lat;
            document.getElementById('plng').value = lng;
        }
        placeMarker('pickup', lat, lng, recentre);
        scheduleQuote();
    }

    function setDropoff(lat, lng, label, recentre) {
        state.dropoff = { lat: lat, lng: lng };
        if (label) { els.dropoff.value = label; }
        if (document.getElementById('dlat')) {
            document.getElementById('dlat').value = lat;
            document.getElementById('dlng').value = lng;
        }
        placeMarker('dropoff', lat, lng, recentre);
        scheduleQuote();
    }

    function placeMarker(which, lat, lng, recentre) {
        if (!map) { return; }

        var pos = [Number(lat), Number(lng)];

        if (markers[which]) {
            markers[which].setLatLng(pos);
        } else {
            markers[which] = L.marker(pos, { draggable: true, icon: pin(which) }).addTo(map);
            markers[which].on('dragend', function (e) {
                var at = e.target.getLatLng();
                var fn = which === 'pickup' ? setPickup : setDropoff;
                // Dragged by hand, so the address that was there is no longer
                // the address: it is looked up again rather than left lying.
                fn(at.lat, at.lng, null, false);
                describe(at.lat, at.lng, which === 'pickup' ? els.pickup : els.dropoff, true);
            });
        }

        if (recentre) { map.panTo(pos); }

        if (markers.pickup && markers.dropoff) {
            map.fitBounds(
                L.latLngBounds(markers.pickup.getLatLng(), markers.dropoff.getLatLng()),
                { padding: [40, 40], maxZoom: 16 }
            );
        }
    }

    function initMap() {
        els.map.classList.remove('hidden');

        map = L.map(els.map, {
            center: [-6.7924, 39.2083],   // a sensible first view
            zoom: 12,
            zoomControl: true,
            attributionControl: true
        });

        L.tileLayer(TILES.url, {
            maxZoom: TILES.maxZoom,
            attribution: TILES.attribution
        }).addTo(map);

        // The container was display:none a moment ago, so Leaflet measured
        // nothing. One more measurement once it is on screen.
        setTimeout(function () { map.invalidateSize(); }, 50);

        // Tapping the map fills whichever point is still empty, then moves on
        // to the drop-off — the order people actually enter them in.
        map.on('click', function (e) {
            var lat = e.latlng.lat, lng = e.latlng.lng;
            var toPickup = !state.pickup;

            if (toPickup) { setPickup(lat, lng, null, false); }
            else { setDropoff(lat, lng, null, false); }

            describe(lat, lng, toPickup ? els.pickup : els.dropoff, false);
        });

        suggest(els.pickup, setPickup);
        suggest(els.dropoff, setDropoff);

        currentPosition().then(function (p) {
            map.setView([p.coords.latitude, p.coords.longitude], 15);
        }).catch(function () { /* the default view will do */ });
    }

    /* ---------------------------------------------------------- geocoding */

    /*
     * Nominatim, OpenStreetMap's own geocoder.
     *
     * Free and keyless, and in return its terms ask for no more than about a
     * request a second: the search box waits for a pause in typing and will
     * not look up a scrap of a word, and nothing here fires on a timer.
     */
    var NOMINATIM = 'https://nominatim.openstreetmap.org';

    /** The current view, so results near the passenger come first. */
    function viewbox() {
        if (!map) { return ''; }
        var b = map.getBounds();
        return '&viewbox=' + [b.getWest(), b.getNorth(), b.getEast(), b.getSouth()].join(',');
    }

    function ask(path) {
        return fetch(NOMINATIM + path, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : []; })
            .catch(function () { return []; });
    }

    /**
     * Turn a point into words, so the rider is sent somewhere with a name.
     *
     * `force` is for a marker that was dragged: the box holds the old
     * address, which is now wrong, so it is overwritten rather than kept.
     */
    function describe(lat, lng, input, force) {
        if (!input || (input.value && !force)) { return; }

        ask('/reverse?format=jsonv2&zoom=18&lat=' + lat + '&lon=' + lng)
            .then(function (hit) {
                // Nothing came back, or something else was typed while we
                // waited: the point still works, it just has no name, and a
                // name the passenger did not choose is worse than none.
                if (!hit || !hit.display_name) { return; }
                if (input.value && !force) { return; }

                input.value = hit.display_name;
            });
    }

    function suggest(input, choose) {
        var box = document.createElement('div');
        box.className = 'sugg';
        box.style.display = 'none';
        input.parentNode.appendChild(box);

        var timer = null, seq = 0;

        function close() { box.style.display = 'none'; box.innerHTML = ''; }

        function show(html) { box.innerHTML = html; box.style.display = ''; }

        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();

            // Two letters is not a place, and asking about it only spends
            // somebody else's rate limit.
            if (q.length < 3) { close(); return; }

            timer = setTimeout(function () {
                var mine = ++seq;
                show('<div class="none">' + T.searching + '</div>');

                ask('/search?format=jsonv2&addressdetails=1&limit=5&q='
                    + encodeURIComponent(q) + viewbox())
                    .then(function (list) {
                        if (mine !== seq) { return; }          // a later keystroke won
                        if (!list.length) {
                            show('<div class="none">' + T.noPlace + '</div>');
                            return;
                        }

                        box.innerHTML = '';
                        box.style.display = '';

                        list.forEach(function (hit) {
                            var parts = String(hit.display_name).split(', ');
                            var b = document.createElement('button');
                            b.type = 'button';
                            b.innerHTML = escapeHtml(parts.shift())
                                + '<span class="sub">' + escapeHtml(parts.join(', ')) + '</span>';
                            b.addEventListener('click', function () {
                                close();
                                choose(parseFloat(hit.lat), parseFloat(hit.lon), hit.display_name, true);
                            });
                            box.appendChild(b);
                        });
                    });
            }, 600);
        });

        // Clicking away closes it; the click on a result lands first.
        input.addEventListener('blur', function () { setTimeout(close, 180); });
    }

    function escapeHtml(v) {
        var d = document.createElement('div');
        d.textContent = v == null ? '' : String(v);
        return d.innerHTML;
    }

    if (window.L) {
        try { initMap(); } catch (e) { noMap(); }
    } else {
        // Leaflet did not load, so the coordinate boxes carry the page.
        noMap();
    }
})();
</script>
@endsection
