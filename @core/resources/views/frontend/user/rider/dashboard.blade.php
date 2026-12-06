@extends('frontend.ride.master')

@section('title', __('Rider'))

@section('topright')
    <a href="{{ route('rider.packages') }}" class="link">{{ __('Package') }}</a>
    <a href="{{ route('rider.earnings') }}" class="link">{{ __('Earnings') }}</a>
@endsection

@section('style')
<style>
    .duty {
        text-align: center;
        padding: 26px 18px;
        border-radius: var(--radius);
        border: 1px solid var(--line);
        background: var(--card);
        margin-bottom: 16px;
    }
    .duty.on  { border-color: rgba(34,197,94,.55); background: linear-gradient(180deg, rgba(34,197,94,.10), var(--card)); }
    .duty .state { font-size: 21px; font-weight: 700; margin-bottom: 4px; }
    .duty .sub   { color: var(--muted); font-size: 14px; margin-bottom: 20px; }

    .gps {
        display: flex; align-items: center; justify-content: center; gap: 8px;
        font-size: 13px; color: var(--muted); margin-top: 14px;
    }
    .dot { width: 9px; height: 9px; border-radius: 50%; background: var(--muted); }
    .dot.ok   { background: var(--accent); }
    .dot.bad  { background: var(--danger); }

    .stats { display: flex; gap: 12px; margin-bottom: 16px; }
    .stat {
        flex: 1; background: var(--card); border: 1px solid var(--line);
        border-radius: var(--radius); padding: 15px; text-align: center;
    }
    .stat .n { font-size: 22px; font-weight: 700; }
    .stat .l { font-size: 12px; color: var(--muted); }

    .fare-row { display: flex; justify-content: space-between; padding: 9px 0; border-bottom: 1px solid var(--line); }
    .fare-row:last-child { border-bottom: 0; }

    .req {
        border: 1px solid var(--line); border-radius: 12px;
        padding: 14px; margin-bottom: 12px; background: #0d1420;
    }
    .req .money { font-size: 20px; font-weight: 800; }
    .req .away  { color: var(--muted); font-size: 13px; }
    .req .leg   { font-size: 14px; margin-top: 8px; }
    .req .leg b { color: var(--muted); font-weight: 600; font-size: 12px; text-transform: uppercase; }
    .req button { margin-top: 12px; }
    .req .pax { font-size: 14px; margin-top: 10px; font-weight: 600; }
    .req .pax .st  { color: var(--warn); }
    .req .pax .new { color: var(--muted); font-weight: 400; font-size: 13px; }

    /* Naming your own price. Secondary to "take this trip": most riders will
       take the figure offered, and the ones who want more should have to
       type it rather than find it first. */
    .offer { margin-top: 10px; padding-top: 10px; border-top: 1px dashed rgba(125,125,125,.3); }
    .offer-row { display: flex; gap: 8px; }
    .offer-row input {
        flex: 1 1 0; min-width: 0; padding: 10px 11px;
        font-size: 16px; font-weight: 700; text-align: center;
        border-radius: 10px; border: 1px solid rgba(125,125,125,.35);
        background: transparent; color: inherit;
    }
    .offer-row .btn-ghost {
        flex: 0 0 auto; width: auto; margin-top: 0; padding: 10px 14px;
        background: transparent; color: var(--accent);
        border: 1px solid var(--accent); font-weight: 700;
    }
    .offer-hint { font-size: 12.5px; color: var(--muted); margin-top: 7px; text-align: center; }
    .offer-sent { font-size: 14px; font-weight: 700; color: var(--accent); text-align: center; }
</style>
@endsection

@section('content')

    @if ($active)
        <div class="card" style="border-color: rgba(245,158,11,.5)">
            <h2>{{ __('You are on a trip') }}</h2>
            <p class="muted">{{ $active->pickup_address ?: __('Point on the map') }}
                &rarr; {{ $active->dropoff_address ?: __('Point on the map') }}</p>
            <a href="{{ route('rider.trip') }}" class="btn">{{ __('Open the trip') }}</a>
        </div>
    @endif

    <div class="duty {{ $rider->is_online ? 'on' : '' }}" id="duty">
        <div class="state" id="dutyState">
            {{ $rider->is_online ? __('You are online') : __('You are offline') }}
        </div>
        <div class="sub" id="dutySub">
            {{ $rider->is_online
                ? __('Trip requests will come to this screen.')
                : __('Go online to start receiving trips.') }}
        </div>

        <button type="button" id="dutyBtn"
                class="btn {{ $rider->is_online ? 'btn-danger' : '' }}">
            {{ $rider->is_online ? __('Go offline') : __('Go online') }}
        </button>

        <div class="gps">
            <span class="dot" id="gpsDot"></span>
            <span id="gpsText">{{ __('Location not started') }}</span>
        </div>

        {{-- Reachable without a trip running, because a rider who finds out
             mid-trip that their phone is not reporting has a passenger
             already waiting on them. --}}
        <a href="{{ route('rider.location.check') }}" class="link"
           style="display:inline-block;margin-top:10px;font-size:13px">{{ __('Check my location is working') }}</a>
    </div>

    {{-- A rider works on free trips first, then on a package. The banner
         says which, and warns before either runs out. --}}
    @if ($entitlement && $entitlement['via'] === 'trial')
        <div class="card" style="background:rgba(29,191,115,.12);border:1px solid rgba(29,191,115,.32)">
            <strong>{{ trans_choice('{1} :count free trip left|[2,*] :count free trips left',
                $entitlement['free_left'], ['count' => $entitlement['free_left']]) }}</strong>
            <div style="margin-top:6px">
                {{ __('Nothing to pay yet — carry passengers and keep the whole fare. Subscribe to a package when these run out.') }}
            </div>
            <a href="{{ route('rider.packages') }}" class="link" style="display:inline-block;margin-top:8px">
                {{ __('See packages') }} &rsaquo;
            </a>
        </div>
    @elseif (! $subscription)
        <div class="card" style="background:rgba(245,158,11,.12);border:1px solid rgba(245,158,11,.3)">
            <strong>{{ __('Your free trips are used up.') }}</strong>
            <div style="margin-top:6px">
                {{ __('You keep the whole fare on every trip. The package is what puts you back on the map.') }}
            </div>
            <a href="{{ route('rider.packages') }}" class="btn" style="margin-top:12px;display:block;text-align:center">
                {{ __('See packages') }}
            </a>
        </div>
    @elseif (! $subscription->isUnlimited() && $subscription->ridesLeft() <= 5)
        <div class="card" style="background:rgba(245,158,11,.12);border:1px solid rgba(245,158,11,.3)">
            @php $left = $subscription->ridesLeft(); @endphp
            <strong>{{ trans_choice('{0} No trips left on :name|{1} :count trip left on :name|[2,*] :count trips left on :name', $left, ['count' => $left, 'name' => $subscription->package_name]) }}</strong>
            <a href="{{ route('rider.packages') }}" class="link" style="display:inline-block;margin-top:8px">
                {{ __('Top up') }} &rsaquo;
            </a>
        </div>
    @endif

    <div class="stats">
        <div class="stat">
            <div class="n">{{ $rider->total_trips }}</div>
            <div class="l">{{ __('Trips') }}</div>
        </div>
        <a class="stat" href="{{ route('rider.ratings') }}" style="text-decoration:none;color:inherit">
            <div class="n">{{ $rider->rating_count ? number_format($rider->averageRating(), 1) : '—' }}</div>
            <div class="l">{{ __('Rating') }} &rsaquo;</div>
        </a>
    </div>

    @if ($offers->isNotEmpty())
        {{-- Prices this rider has put to passengers who have not chosen yet.
             Without this a rider forgets what they offered and offers again
             somewhere else at a different figure. --}}
        <div class="card">
            <h2>{{ __('Prices you have offered') }}</h2>
            @php $cur0 = get_static_option('currency_symbol') ?: 'TZS'; @endphp
            @foreach ($offers as $offer)
                <div class="fare-row">
                    <span class="muted">
                        {{ \Illuminate\Support\Str::limit(optional($offer->ride)->pickup_address ?: __('Pick-up point'), 26) }}
                        &rarr;
                        {{ \Illuminate\Support\Str::limit(optional($offer->ride)->dropoff_address ?: __('Drop-off'), 26) }}
                    </span>
                    <span>{{ $cur0 }} {{ number_format($offer->fare, 0) }}</span>
                </div>
            @endforeach
            <p class="muted" style="font-size:13px;margin:10px 0 0">
                {{ __('The passenger picks one of the riders who offered. Yours is still in the running until they do.') }}
            </p>
        </div>
    @endif

    <div class="card">
        <h2>{{ __("Today's fares") }}</h2>
        @php $cur = get_static_option('currency_symbol') ?: 'TZS'; @endphp
        <div class="fare-row"><span class="muted">{{ __('Base fare') }}</span><span>{{ $cur }} {{ number_format($fare['base']) }}</span></div>
        <div class="fare-row"><span class="muted">{{ __('Per km') }}</span><span>{{ $cur }} {{ number_format($fare['per_km']) }}</span></div>
        <div class="fare-row"><span class="muted">{{ __('Per minute') }}</span><span>{{ $cur }} {{ number_format($fare['per_minute']) }}</span></div>
        <div class="fare-row"><span class="muted">{{ __('Minimum fare') }}</span><span>{{ $cur }} {{ number_format($fare['minimum']) }}</span></div>
    </div>

    <div class="card" id="reqCard">
        <h2>{{ __('Trip requests') }}</h2>
        <div id="reqList"></div>
        <p class="muted" id="reqEmpty" style="margin:0{{ $waiting->isNotEmpty() ? ';display:none' : '' }}">
            {{ $rider->is_online
                ? __('Nothing yet. New requests appear here on their own.')
                : __('Go online to start receiving trips.') }}
        </p>
    </div>

@endsection

@section('script')
<script>
(function () {
    'use strict';

    var btn     = document.getElementById('dutyBtn');
    var duty    = document.getElementById('duty');
    var state   = document.getElementById('dutyState');
    var sub     = document.getElementById('dutySub');
    var gpsDot  = document.getElementById('gpsDot');
    var gpsText = document.getElementById('gpsText');

    var online   = {{ $rider->is_online ? 'true' : 'false' }};
    var watchId  = null;
    var lastFix  = null;
    var pingTimer = null;

    var T = {
        on:        @json(__('You are online')),
        off:       @json(__('You are offline')),
        onSub:     @json(__('Trip requests will come to this screen.')),
        offSub:    @json(__('Go online to start receiving trips.')),
        goOn:      @json(__('Go online')),
        goOff:     @json(__('Go offline')),
        locating:  @json(__('Finding your location…')),
        located:   @json(__('Location sharing on')),
        locOff:    @json(__('Location not started')),
        denied:    @json(__('Location is blocked. Allow it to go online.')),
        noGps:     @json(__('This phone cannot share location.')),
        failed:    @json(__('Could not change your status. Try again.'))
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
        });
    }

    function paint() {
        duty.classList.toggle('on', online);
        state.textContent = online ? T.on : T.off;
        sub.textContent   = online ? T.onSub : T.offSub;
        btn.textContent   = online ? T.goOff : T.goOn;
        btn.classList.toggle('btn-danger', online);
    }

    function gps(cls, text) {
        gpsDot.className = 'dot' + (cls ? ' ' + cls : '');
        gpsText.textContent = text;
    }

    /*
     * Going online needs a position first: a rider on the map with no location
     * is worse than one who is simply offline, because the dispatcher would
     * offer them trips it cannot route.
     */
    function currentPosition() {
        return new Promise(function (resolve, reject) {
            if (!navigator.geolocation) { reject(new Error('unsupported')); return; }
            navigator.geolocation.getCurrentPosition(
                function (p) { resolve(p); },
                function (e) { reject(e); },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 10000 }
            );
        });
    }

    function startWatching() {
        if (!navigator.geolocation || watchId !== null) { return; }

        watchId = navigator.geolocation.watchPosition(
            function (p) {
                lastFix = p.coords;
                gps('ok', T.located);
            },
            function () { gps('bad', T.denied); },
            { enableHighAccuracy: true, timeout: 20000, maximumAge: 5000 }
        );

        // The browser fires watchPosition as often as the hardware allows, which
        // would be far more traffic than the dispatcher needs. The server is told
        // on a fixed interval instead, from whatever the latest fix happens to be.
        pingTimer = setInterval(function () {
            if (!online || !lastFix) { return; }
            post(@json(route('rider.ping')), {
                lat: lastFix.latitude,
                lng: lastFix.longitude
            }).catch(function () { /* a dropped ping is not worth bothering the rider about */ });
        }, 10000);
    }

    function stopWatching() {
        if (watchId !== null) { navigator.geolocation.clearWatch(watchId); watchId = null; }
        if (pingTimer) { clearInterval(pingTimer); pingTimer = null; }
        gps('', T.locOff);
    }

    btn.addEventListener('click', function () {
        btn.disabled = true;
        var going = !online;

        var step = going
            ? (gps('', T.locating), currentPosition())
            : Promise.resolve(null);

        step.then(function (pos) {
            return post(@json(route('rider.online')), {
                online: going ? 1 : 0,
                lat: pos ? pos.coords.latitude  : null,
                lng: pos ? pos.coords.longitude : null
            });
        })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
        .then(function (res) {
            if (!res.ok || !res.d.ok) { throw new Error(res.d.message || T.failed); }
            online = res.d.online;
            paint();
            if (online) { startWatching(); startPolling(); }
            else { stopWatching(); stopPolling(); }
        })
        .catch(function (e) {
            // A refused location permission is the common case and deserves its
            // own wording rather than a generic failure.
            if (e && typeof e.code !== 'undefined') {
                gps('bad', e.code === 1 ? T.denied : T.noGps);
            } else {
                gps('bad', e.message || T.failed);
            }
        })
        .then(function () { btn.disabled = false; });
    });

    /* ---------------------------------------------------------- trip work */

    var reqList  = document.getElementById('reqList');
    var reqEmpty = document.getElementById('reqEmpty');
    var hadTrip  = {{ $active ? 'true' : 'false' }};
    var reqTimer = null;
    // Rendered by the server with the page, so the first paint is not empty.
    var waiting  = @json($waiting);

    var R = {
        none:    @json(__('Nothing yet. New requests appear here on their own.')),
        offline: @json(__('Go online to start receiving trips.')),
        take:    @json(__('Take this trip')),
        taking:  @json(__('Taking…')),
        gone:    @json(__('That trip has already been taken.')),
        away:    @json(__(':km km away')),
        newPax:  @json(__('first ride')),
        offer:   @json(__('Offer my price')),
        sending: @json(__('Sending…')),
        sent:    @json(__('Price sent — waiting')),
        yours:   @json(__('You offered :amount')),
        waitPax: @json(__('Waiting for the passenger to choose.')),
        pull:    @json(__('Take my offer back')),
        pulling: @json(__('Taking it back…')),
        range:   @json(__('Between :min and :max')),
        bad:     @json(__('That price is outside the range for this trip.'))
    };

    function card(r) {
        var el = document.createElement('div');
        el.className = 'req';

        var head = document.createElement('div');
        head.innerHTML = '<div class="money">' + r.earning + '</div>'
            + '<div class="away">' + R.away.replace(':km', r.away_km)
            + ' · ' + r.trip_km + ' km · ' + r.minutes + ' min</div>';

        // A rider deciding whether to take a trip should know who is in it.
        var who = document.createElement('div');
        who.className = 'pax';
        who.innerHTML = escapeHtml(r.passenger || '')
            + (r.standing && r.standing.count
                ? ' <span class="st">\u2605</span> ' + Number(r.standing.average).toFixed(1)
                : ' <span class="new">' + R.newPax + '</span>');

        var legs = document.createElement('div');
        legs.innerHTML = '<div class="leg"><b>' + @json(__('Pick up')) + '</b><br>'
            + escapeHtml(r.pickup) + '</div>'
            + '<div class="leg"><b>' + @json(__('Drop off')) + '</b><br>'
            + escapeHtml(r.dropoff) + '</div>';

        /*
         * Taking the trip outright, at the price the platform worked out.
         *
         * A rider who has already named their own price is out of this
         * route: the trip is with the passenger, who is choosing between
         * the riders who offered. Leaving the button there let a rider
         * undercut their own offer by one tap, and read as though the
         * offer had not been sent.
         */
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn take';
        btn.textContent = R.take;
        btn.addEventListener('click', function () {
            btn.disabled = true;
            btn.textContent = R.taking;

            post(r.accept_url, {})
                .then(function (res) { return res.json().then(function (d) { return { ok: res.ok, d: d }; }); })
                .then(function (res) {
                    if (!res.ok || !res.d.ok) { throw new Error(res.d.message || R.gone); }
                    window.location = res.d.redirect;
                })
                .catch(function (e) {
                    btn.textContent = e.message || R.gone;
                    // The trip is gone, so take it off the screen rather than
                    // leaving a button that cannot work.
                    setTimeout(function () { el.remove(); pollRequests(); }, 1200);
                });
        });

        el.appendChild(head);
        el.appendChild(who);
        el.appendChild(legs);
        if (!r.my_offer) { el.appendChild(btn); }
        el.appendChild(offerRow(r, el));

        return el;
    }

    /*
     * Naming a price instead of taking the platform's.
     *
     * The trip stays open and the passenger chooses between the riders who
     * offered, so this does not navigate anywhere: the row turns into a line
     * saying what was sent, and the rider carries on looking at other trips.
     */
    function offerRow(r, cardEl) {
        var wrap = document.createElement('div');
        wrap.className = 'offer';

        if (r.my_offer) {
            showSent(wrap, cardEl, r.my_offer);
            return wrap;
        }

        var input = document.createElement('input');
        input.type = 'number';
        input.step = '1';
        input.min = r.bounds.min;
        input.max = r.bounds.max;
        input.value = r.suggested;
        input.setAttribute('aria-label', R.offer);

        var send = document.createElement('button');
        send.type = 'button';
        send.className = 'btn btn-ghost';
        send.textContent = R.offer;

        var hint = document.createElement('div');
        hint.className = 'offer-hint';
        hint.textContent = R.range
            .replace(':min', r.bounds.min)
            .replace(':max', r.bounds.max);

        send.addEventListener('click', function () {
            var fare = parseFloat(input.value);

            if (!(fare >= r.bounds.min && fare <= r.bounds.max)) {
                hint.textContent = R.bad;
                return;
            }

            send.disabled = true;
            input.disabled = true;
            send.textContent = R.sending;

            post(r.offer_url, { fare: fare })
                .then(function (res) { return res.json().then(function (d) { return { ok: res.ok, d: d }; }); })
                .then(function (res) {
                    if (!res.ok || !res.d.ok) { throw new Error(res.d.message || R.gone); }

                    // The trip is now with the passenger, so the outright
                    // take goes with the input it replaces.
                    var take = cardEl.querySelector('.take');
                    if (take) { take.remove(); }

                    showSent(wrap, cardEl, res.d.offer);
                })
                .catch(function (e) {
                    send.disabled = false;
                    input.disabled = false;
                    send.textContent = R.offer;
                    hint.textContent = e.message || R.bad;
                });
        });

        var row = document.createElement('div');
        row.className = 'offer-row';
        row.appendChild(input);
        row.appendChild(send);

        wrap.appendChild(row);
        wrap.appendChild(hint);

        return wrap;
    }

    /*
     * What a trip looks like once this rider has named a price: the figure
     * they sent, who it is with, and the one way out of it.
     *
     * Withdrawing repaints from the server rather than putting the input
     * back by hand -- by then the trip may be gone or already given to
     * somebody else, and the server is the only thing that knows.
     */
    function showSent(wrap, cardEl, offer) {
        wrap.innerHTML = '';

        var line = document.createElement('div');
        line.className = 'offer-sent';
        line.textContent = R.yours.replace(':amount', offer.label || offer.fare);

        var note = document.createElement('div');
        note.className = 'offer-hint';
        note.textContent = R.waitPax;

        wrap.appendChild(line);
        wrap.appendChild(note);

        if (!offer.withdraw_url) { return; }

        var pull = document.createElement('button');
        pull.type = 'button';
        pull.className = 'btn btn-ghost btn-sm';
        pull.style.marginTop = '10px';
        pull.textContent = R.pull;

        pull.addEventListener('click', function () {
            pull.disabled = true;
            pull.textContent = R.pulling;

            post(offer.withdraw_url, {})
                .then(function (res) { return res.json().then(function (d) { return { ok: res.ok, d: d }; }); })
                .then(function (res) {
                    if (!res.ok || !res.d.ok) { throw new Error(res.d.message || R.gone); }
                    pollRequests();
                })
                .catch(function (e) {
                    note.textContent = e.message || R.gone;
                    setTimeout(function () { cardEl.remove(); pollRequests(); }, 1200);
                });
        });

        wrap.appendChild(pull);
    }

    function escapeHtml(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function paintRequests(list, isOnline) {
        reqList.innerHTML = '';

        if (!list || !list.length) {
            reqEmpty.style.display = '';
            reqEmpty.textContent = isOnline ? R.none : R.offline;
            return;
        }

        reqEmpty.style.display = 'none';
        list.forEach(function (r) { reqList.appendChild(card(r)); });
    }

    function pollRequests() {
        fetch(@json(route('rider.requests')), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            if (!d || !d.ok) { return; }

            // A trip taken on another device should pull this screen along
            // with it, but a rider who already knew is left where they are.
            if (d.active && !hadTrip) { window.location = d.redirect; return; }

            paintRequests(d.requests, d.online);
        })
        .catch(function () { /* a missed poll just means the next one */ });
    }

    function startPolling() {
        if (reqTimer) { return; }
        pollRequests();
        reqTimer = setInterval(pollRequests, 8000);
    }

    function stopPolling() {
        if (reqTimer) { clearInterval(reqTimer); reqTimer = null; }
        reqList.innerHTML = '';
        reqEmpty.style.display = '';
        reqEmpty.textContent = R.offline;
    }

    paint();
    if (waiting.length) { paintRequests(waiting, true); }
    if (online) { startWatching(); startPolling(); }
})();
</script>
@endsection
