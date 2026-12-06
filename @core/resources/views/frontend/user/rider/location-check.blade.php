@extends('frontend.ride.master')

@section('title', __('Location check'))
@section('back', route('rider.dashboard'))

@section('style')
<style>
    .verdict { text-align: center; padding: 26px 18px; }
    .verdict .mark { font-size: 44px; line-height: 1; margin-bottom: 12px; }
    .verdict .big  { font-size: 20px; font-weight: 700; margin-bottom: 6px; }
    .verdict .sub  { color: var(--muted); font-size: 14px; line-height: 1.5; }

    .verdict.good .mark, .verdict.good .big { color: var(--accent); }
    .verdict.bad  .mark, .verdict.bad  .big { color: var(--warn); }

    .rows .r {
        display: flex; gap: 12px; align-items: baseline;
        padding: 11px 0; border-top: 1px solid rgba(125,125,125,.2);
        font-size: 14px;
    }
    .rows .r:first-child { border-top: 0; }
    .rows .r .k { flex: 1 1 auto; color: var(--muted); }
    .rows .r .v { font-weight: 700; text-align: right; }
    .rows .r .v.ok  { color: var(--accent); }
    .rows .r .v.bad { color: var(--warn); }
</style>
@endsection

@section('content')

    <div class="card verdict" id="verdict">
        <div class="mark" id="vMark">…</div>
        <div class="big"  id="vBig">{{ __('Checking') }}</div>
        <div class="sub"  id="vSub">{{ __('Allow location if your phone asks.') }}</div>
    </div>

    <div class="card rows">
        <div class="r"><span class="k">{{ __('Permission') }}</span><span class="v" id="rPerm">—</span></div>
        <div class="r"><span class="k">{{ __('Position from your phone') }}</span><span class="v" id="rFix">—</span></div>
        <div class="r"><span class="k">{{ __('Moved since you opened this') }}</span><span class="v" id="rMoved">—</span></div>
        <div class="r"><span class="k">{{ __('Reaching our server') }}</span><span class="v" id="rSent">—</span></div>
        <div class="r"><span class="k">{{ __('Keeps the screen awake') }}</span><span class="v" id="rWake">—</span></div>
    </div>

    <div class="card">
        <p class="muted" style="margin:0 0 10px; font-size:13.5px">
            {{ __('Walk a few steps with this screen open. If the position changes and keeps reaching our server, a passenger will see you moving on their map.') }}
        </p>
        <p class="muted" style="margin:0; font-size:13.5px">
            {{ __('This sends your position the same way a trip does. It does not put you on duty and no passenger can see it.') }}
        </p>
    </div>

@endsection

@section('script')
<script>
(function () {
    'use strict';

    var T = {
        allowed:  @json(__('Allowed')),
        blocked:  @json(__('Blocked')),
        asking:   @json(__('Waiting for you')),
        none:     @json(__('Not supported')),
        waiting:  @json(__('Waiting…')),
        yes:      @json(__('Yes')),
        no:       @json(__('No')),
        notYet:   @json(__('Not yet')),
        working:  @json(__('Live location is working')),
        workSub:  @json(__('A passenger would see you moving on their map.')),
        broken:   @json(__('Live location is not working')),
        blockSub: @json(__('Location is blocked for this site. Allow it in your browser settings for this page, then reload.')),
        quietSub: @json(__('Your phone has not given a position yet. Check that location is switched on.')),
        netSub:   @json(__('Your position is not reaching our server. Check your connection.')),
        checking: @json(__('Checking')),
        checkSub: @json(__('Allow location if your phone asks.')),
        held:     @json(__('Held')),
        notHeld:  @json(__('Not supported on this phone'))
    };

    var el = {
        box:   document.getElementById('verdict'),
        mark:  document.getElementById('vMark'),
        big:   document.getElementById('vBig'),
        sub:   document.getElementById('vSub'),
        perm:  document.getElementById('rPerm'),
        fix:   document.getElementById('rFix'),
        moved: document.getElementById('rMoved'),
        sent:  document.getElementById('rSent'),
        wake:  document.getElementById('rWake')
    };

    var first = null, latest = null, sentOk = 0, sentFail = 0, blocked = false, lastOkAt = 0;

    function set(node, text, cls) {
        node.textContent = text;
        node.className = 'v' + (cls ? ' ' + cls : '');
    }

    /** Metres between two points, so "moved" means moved and not GPS jitter. */
    function metres(a, b) {
        var r = Math.PI / 180, R = 6371000;
        var dLat = (b.lat - a.lat) * r, dLng = (b.lng - a.lng) * r;
        var x = Math.sin(dLat / 2) * Math.sin(dLat / 2)
              + Math.cos(a.lat * r) * Math.cos(b.lat * r)
                * Math.sin(dLng / 2) * Math.sin(dLng / 2);

        return Math.round(R * 2 * Math.atan2(Math.sqrt(x), Math.sqrt(1 - x)));
    }

    function verdict(kind, big, sub, mark) {
        el.box.className = 'card verdict ' + kind;
        el.mark.textContent = mark;
        el.big.textContent  = big;
        el.sub.textContent  = sub;
    }

    function paint() {
        if (!navigator.geolocation) {
            set(el.perm, T.none, 'bad');
            verdict('bad', T.broken, T.blockSub, '\u2715');
            return;
        }

        set(el.perm, blocked ? T.blocked : (latest ? T.allowed : T.asking), blocked ? 'bad' : (latest ? 'ok' : ''));

        if (latest) {
            set(el.fix, latest.lat.toFixed(5) + ', ' + latest.lng.toFixed(5), 'ok');
            var d = metres(first, latest);
            set(el.moved, d > 0 ? d + ' m' : T.notYet, d > 5 ? 'ok' : '');
        } else {
            set(el.fix, T.waiting, '');
            set(el.moved, T.notYet, '');
        }

        if (sentOk) {
            set(el.sent, T.yes + ' (' + sentOk + ')', 'ok');
        } else if (sentFail) {
            set(el.sent, T.no + ' (' + sentFail + ')', 'bad');
        } else {
            set(el.sent, T.waiting, '');
        }

        // The verdict is only as good as the weakest link, so it reads them in
        // the order a rider would have to fix them.
        if (blocked)       { verdict('bad', T.broken, T.blockSub, '\u2715'); }
        else if (!latest)  { verdict('', T.checking, T.quietSub, '\u2026'); }
        else if (!sentOk && sentFail) { verdict('bad', T.broken, T.netSub, '\u2715'); }
        else if (sentOk)   { verdict('good', T.working, T.workSub, '\u2713'); }
        else               { verdict('', T.checking, T.checkSub, '\u2026'); }
    }

    if (navigator.geolocation) {
        navigator.geolocation.watchPosition(
            function (p) {
                latest = { lat: p.coords.latitude, lng: p.coords.longitude };
                if (!first) { first = latest; }
                blocked = false;
                paint();
            },
            function (e) { blocked = !!(e && e.code === 1); paint(); },
            { enableHighAccuracy: true, timeout: 20000, maximumAge: 2000 }
        );
    }

    // The same endpoint a trip uses, so this proves the real path rather than
    // a version of it that only exists on this page.
    setInterval(function () {
        if (!latest) { return; }

        fetch(@json(route('rider.ping')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': window.RIDER.csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: JSON.stringify({ lat: latest.lat, lng: latest.lng })
        }).then(function (r) {
            if (r.ok) { sentOk++; lastOkAt = Date.now(); } else { sentFail++; }
            paint();
        }).catch(function () { sentFail++; paint(); });
    }, 5000);

    if ('wakeLock' in navigator) {
        navigator.wakeLock.request('screen')
            .then(function () { set(el.wake, T.held, 'ok'); })
            .catch(function () { set(el.wake, T.no, 'bad'); });
    } else {
        set(el.wake, T.notHeld, 'bad');
    }

    paint();
})();
</script>
@endsection
