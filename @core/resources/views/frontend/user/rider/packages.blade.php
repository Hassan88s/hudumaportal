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
</style>
@endsection

@section('content')

    @if ($current)
        <div class="card now">
            <div class="n">{{ $current->package_name }}</div>
            <div class="l">
                {{ __('Runs until :date', ['date' => optional($current->ends_at)->format('d M Y')]) }}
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
    @else
        <div class="card warn">
            <strong>{{ __('You have no package.') }}</strong>
            <div style="margin-top:6px">
                {{ __('Buy one below to go online and start taking trips. You keep the whole fare on every trip you carry.') }}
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
                ·
                {{ trans_choice('{1} :count day|[2,*] :count days', $package->duration_days, ['count' => $package->duration_days]) }}
            </div>

            @if ($package->description)
                <div class="note">{{ $package->description }}</div>
            @endif

            <form method="POST" action="{{ route('rider.packages.buy', $package->id) }}"
                  onsubmit="return confirm('{{ __('Buy :name for :price?', ['name' => $package->name, 'price' => $currency . ' ' . number_format($package->price, 0)]) }}')">
                @csrf
                <button type="submit" class="btn" @unless ($affordable) disabled @endunless>
                    @if ($affordable)
                        {{ $current ? __('Switch to this') : __('Buy this') }}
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
            {{ __('Buying another package replaces the one you are on. Any trips left on it are not carried over.') }}
        </p>
    @endif

@endsection
