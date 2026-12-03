@extends('frontend.ride.master')

@section('title', __('Packages'))
@section('back', route('rider.dashboard'))

@section('style')
<style>
    .now { text-align: center; padding: 22px 18px; }
    .now .n { font-size: 26px; font-weight: 800; letter-spacing: -.5px; }
    .now .l { color: var(--muted); font-size: 14px; margin-top: 2px; }
    .now .left { margin-top: 12px; font-size: 15px; font-weight: 600; }

    /* The bar is the honest version of "how much have I got left": a rider
       reads it in a second, where a fraction has to be worked out. */
    .bar { height: 8px; border-radius: 99px; background: rgba(125,125,125,.25); overflow: hidden; margin-top: 10px; }
    .bar > i { display: block; height: 100%; background: var(--accent); }

    .pkg .top { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; }
    .pkg .nm { font-weight: 700; font-size: 17px; }
    .pkg .pr { font-weight: 800; white-space: nowrap; color: var(--accent); }
    .pkg .meta { color: var(--muted); font-size: 14px; margin-top: 4px; }
    .pkg .note { font-size: 14px; margin-top: 8px; }
    .pkg form { margin-top: 14px; }
    .pkg button { width: 100%; }
    .pkg button[disabled] { opacity: .5; }

    .warn { background: rgba(245,158,11,.12); border: 1px solid rgba(245,158,11,.3); }
    .good { background: rgba(29,191,115,.12); border: 1px solid rgba(29,191,115,.32); }

    /* Prices. Two fields side by side, because they are read together:
       what a trip starts at, and what each kilometre adds. */
    .price-row { display: flex; gap: 12px; margin-top: 12px; }
    .price-row > label { flex: 1 1 0; min-width: 0; }
    .price-row span { display: block; font-size: 13px; color: var(--muted); margin-bottom: 5px; }
    .price-row input {
        width: 100%; padding: 11px 12px; font-size: 16px; font-weight: 600;
        border-radius: 10px; border: 1px solid rgba(125,125,125,.35);
        background: transparent; color: inherit;
    }
    .hint { font-size: 13px; color: var(--muted); margin-top: 8px; line-height: 1.5; }
    .pkg .price-row { margin-top: 10px; }
</style>
@endsection

@section('content')

    @if ($current)
        <div class="card now">
            <div class="n">{{ $current->package_name }}</div>
            <div class="l">
                {{-- Packages end when the trips run out, so there is no date
                     to show. The ones sold with a date still carry it. --}}
                @if ($current->ends_at)
                    {{ __('Runs until :date', ['date' => $current->ends_at->format('d M Y')]) }}
                @else
                    {{ __('Yours until the trips run out') }}
                @endif
            </div>

            @if ($current->isUnlimited())
                <div class="left">{{ __('No trip limit') }}</div>
            @else
                @php
                    $left = $current->ridesLeft();
                    $used = min(100, $current->ride_limit > 0 ? round($current->rides_used / $current->ride_limit * 100) : 100);
                @endphp
                <div class="left">
                    {{ trans_choice('{1} :count trip left|[2,*] :count trips left', $left, ['count' => $left]) }}
                </div>
                <div class="bar"><i style="width: {{ $used }}%"></i></div>
                <div class="l" style="margin-top:6px">
                    {{ __(':used of :total used', ['used' => $current->rides_used, 'total' => $current->ride_limit]) }}
                </div>
            @endif
        </div>
    @elseif ($entitlement && $entitlement['via'] === 'trial')
        {{-- Riding on the free trips, so nothing needs buying yet. --}}
        <div class="card good">
            <strong>{{ trans_choice('{1} :count free trip left|[2,*] :count free trips left',
                $entitlement['free_left'], ['count' => $entitlement['free_left']]) }}</strong>
            <div style="margin-top:6px">
                {{ __('You can start carrying passengers now, with nothing to pay. Once your free trips are gone you subscribe to a package below to keep going.') }}
            </div>
        </div>
    @else
        <div class="card warn">
            <strong>{{ __('Your free trips are used up.') }}</strong>
            <div style="margin-top:6px">
                {{ __('Subscribe to a package below to keep taking trips. You keep the whole fare on every trip you carry.') }}
            </div>
        </div>
    @endif

    <div class="card">
        <div class="kv">
            <span class="k">{{ __('Your vehicle') }}</span>
            <span class="v">{{ $category ? __($category->name) : __('Not set') }}</span>
        </div>
        <div class="kv">
            <span class="k">{{ __('In your wallet') }}</span>
            <span class="v">{{ $currency }} {{ number_format($balance, 0) }}</span>
        </div>
    </div>

    @forelse ($packages as $package)
        @php $affordable = $balance + 0.001 >= (float) $package->price; @endphp
        <div class="card pkg">
            <div class="top">
                <span class="nm">{{ $package->name }}</span>
                <span class="pr">{{ $currency }} {{ number_format($package->price, 0) }}</span>
            </div>
            <div class="meta">
                {{ $package->limitLabel() }}
                @unless ($package->isUnlimited())
                    · {{ __('no time limit') }}
                @endunless
            </div>

            @if ($package->description)
                <div class="note">{{ $package->description }}</div>
            @endif

            <form method="POST" action="{{ route('rider.packages.buy', $package->id) }}"
                  onsubmit="return confirm('{{ __('Subscribe to :name for :price?', ['name' => $package->name, 'price' => $currency . ' ' . number_format($package->price, 0)]) }}')">
                @csrf

                @if ($pricing_open)
                    {{-- Picking a package and deciding what to charge are the
                         same decision, so they are made together. Blank keeps
                         whatever the rider already had. --}}
                    <div class="price-row">
                        <label>
                            <span>{{ __('Your base price') }}</span>
                            <input type="number" step="0.01" min="0" name="base_fare"
                                   value="{{ $rider->base_fare }}"
                                   placeholder="{{ number_format($platform['base'], 0) }}">
                        </label>
                        <label>
                            <span>{{ __('Per kilometre') }}</span>
                            <input type="number" step="0.01" min="0" name="per_km"
                                   value="{{ $rider->per_km }}"
                                   placeholder="{{ number_format($platform['per_km'], 0) }}">
                        </label>
                    </div>
                @endif

                <button type="submit" class="btn" @unless ($affordable) disabled @endunless>
                    @if ($affordable)
                        {{ $current ? __('Switch to this') : __('Subscribe') }}
                    @else
                        {{ __('Not enough in your wallet') }}
                    @endif
                </button>
            </form>
        </div>
    @empty
        <div class="card">
            <strong>{{ __('Nothing on sale yet.') }}</strong>
            <div class="muted" style="margin-top:6px">
                {{ __('There are no packages for your vehicle at the moment. Check back shortly.') }}
            </div>
        </div>
    @endforelse

    @if ($current && $packages->count())
        <p class="muted" style="text-align:center; font-size:13px; margin-top:4px">
            {{ __('Subscribing to another package replaces the one you are on. Any trips left on it are not carried over.') }}
        </p>
    @endif

    @if ($pricing_open)
        {{-- The same two figures on their own, for a rider changing what they
             charge without buying anything. --}}
        <form method="POST" action="{{ route('rider.pricing.save') }}" class="card">
            @csrf
            <strong>{{ __('What you charge') }}</strong>
            <div class="hint">
                {{ __('This fills in the price you offer passengers. You can still change the figure on any single trip before you send it.') }}
            </div>

            <div class="price-row">
                <label>
                    <span>{{ __('Base price') }}</span>
                    <input type="number" step="0.01" min="0" name="base_fare" value="{{ $rider->base_fare }}"
                           placeholder="{{ number_format($platform['base'], 0) }}">
                </label>
                <label>
                    <span>{{ __('Per kilometre') }}</span>
                    <input type="number" step="0.01" min="0" name="per_km" value="{{ $rider->per_km }}"
                           placeholder="{{ number_format($platform['per_km'], 0) }}">
                </label>
            </div>

            <div class="hint">
                {{ __('Standard rates are :base to start and :km each kilometre. Leave both empty to go back to those.', [
                    'base' => $currency . ' ' . number_format($platform['base'], 0),
                    'km'   => $currency . ' ' . number_format($platform['per_km'], 0),
                ]) }}
            </div>

            <button type="submit" class="btn" style="width:100%; margin-top:12px">
                {{ __('Save my prices') }}
            </button>
        </form>
    @endif

@endsection
