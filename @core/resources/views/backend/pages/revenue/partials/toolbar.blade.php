{{--
    Title, the tabs between the two revenue reports, and the period picker.
    Shared so both pages read as one section and a link from one to the
    other keeps the period the admin had chosen.
--}}
<div class="hp-rep__head">
    <div>
        <h3 class="hp-rep__title">{{ __('Revenue') }}</h3>
        <p class="hp-rep__sub">{{ $subtitle }}</p>
    </div>
    <div class="hp-rep__sub hp-rep__num">
        @if($from && $to)
            {{ $from->format('d M Y') }} &ndash; {{ $to->format('d M Y') }}
        @elseif($from)
            {{ __('From') }} {{ $from->format('d M Y') }}
        @elseif($to)
            {{ __('Up to') }} {{ $to->format('d M Y') }}
        @else
            {{ __('All time') }}
        @endif
    </div>
</div>

<div class="hp-rep__tabs">
    <a class="hp-rep__tab {{ $tab === 'breakdown' ? 'is-active' : '' }}"
       href="{{ route('admin.revenue.report', $range_query) }}">{{ __('By source') }}</a>
    <a class="hp-rep__tab {{ $tab === 'sellers' ? 'is-active' : '' }}"
       href="{{ route('admin.revenue.sellers', $range_query) }}">{{ __('By seller') }}</a>
</div>

<div class="hp-rep__bar">
    <div class="hp-rep__pills">
        @foreach ([
            'all'        => __('All time'),
            'this_month' => __('This month'),
            'last_month' => __('Last month'),
            'this_year'  => __('This year'),
            'last_year'  => __('Last year'),
        ] as $key => $label)
            <a class="hp-rep__pill {{ $preset === $key ? 'is-active' : '' }}"
               href="{{ route($route, ['preset' => $key]) }}">{{ $label }}</a>
        @endforeach
    </div>

    <form action="{{ route($route) }}" method="get" class="hp-rep__dates">
        {{-- Keep whatever else the page is showing when the dates change. --}}
        @foreach ($keep ?? [] as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <label for="from">{{ __('From') }}</label>
        <input type="date" id="from" name="from" class="form-control"
               value="{{ $preset === 'custom' && $from ? $from->format('Y-m-d') : '' }}">
        <label for="to">{{ __('To') }}</label>
        <input type="date" id="to" name="to" class="form-control"
               value="{{ $preset === 'custom' && $to ? $to->format('Y-m-d') : '' }}">
        <button type="submit" class="btn btn-primary btn-sm">{{ __('Apply') }}</button>
    </form>
</div>
