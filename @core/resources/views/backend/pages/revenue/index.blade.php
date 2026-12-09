@extends('backend.admin-master')
@section('site-title')
    {{ __('Revenue Breakdown') }}
@endsection

@section('style')
    <style>
        .hp-rev__filter .form-group { margin-bottom: 12px; }
        .hp-rev__presets { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
        .hp-rev__preset {
            padding: 6px 14px;
            border: 1px solid rgba(255, 255, 255, .18);
            border-radius: 20px;
            font-size: 13px;
            white-space: nowrap;
        }
        .hp-rev__preset.is-active {
            background: var(--main-color-one, #FF6B2C);
            border-color: var(--main-color-one, #FF6B2C);
            color: #fff;
        }
        .hp-rev__total { font-size: 30px; font-weight: 700; line-height: 1.2; }
        .hp-rev__total-label { font-size: 13px; opacity: .7; }
        /* The source cards read as a league table, so give the leader a tint
           rather than making every card look equally important. */
        .hp-rev__card { height: 100%; border-left: 3px solid rgba(255, 255, 255, .12); }
        .hp-rev__card.is-top { border-left-color: var(--main-color-one, #FF6B2C); }
        .hp-rev__card-amount { font-size: 20px; font-weight: 600; }
        .hp-rev__card-label { font-size: 13px; font-weight: 600; margin-bottom: 2px; }
        .hp-rev__card-note { font-size: 12px; opacity: .65; }
        .hp-rev__bar { height: 6px; border-radius: 3px; background: rgba(255, 255, 255, .1); margin-top: 10px; overflow: hidden; }
        .hp-rev__bar span { display: block; height: 100%; background: var(--main-color-one, #FF6B2C); }
        .hp-rev__muted { opacity: .55; }
        .hp-rev__gap { font-size: 13px; }
        .hp-rev__chart { position: relative; height: 340px; }
    </style>
@endsection

@section('content')
    <div class="col-lg-12 col-ml-12 padding-bottom-30">
        <div class="row">
            <div class="col-lg-12">
                <div class="margin-top-40"></div>
                <x-msg.success/>
                <x-msg.error/>
            </div>

            {{-- Period picker --}}
            <div class="col-lg-12 mt-4">
                <div class="card">
                    <div class="card-body">
                        <h4 class="header-title">{{ __('Revenue Breakdown') }}</h4>
                        <p class="hp-rev__card-note mb-3">
                            {{ __('Every way the platform earns money, over the period you choose.') }}
                        </p>

                        <div class="hp-rev__presets">
                            @foreach ([
                                'all'        => __('All time'),
                                'this_month' => __('This month'),
                                'last_month' => __('Last month'),
                                'this_year'  => __('This year'),
                                'last_year'  => __('Last year'),
                            ] as $key => $label)
                                <a class="hp-rev__preset {{ $preset === $key ? 'is-active' : '' }}"
                                   href="{{ route('admin.revenue.report', ['preset' => $key]) }}">{{ $label }}</a>
                            @endforeach
                        </div>

                        <form action="{{ route('admin.revenue.report') }}" method="get" class="hp-rev__filter">
                            <div class="row align-items-end">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="from">{{ __('From') }}</label>
                                        <input type="date" id="from" name="from" class="form-control"
                                               value="{{ $preset === 'custom' && $from ? $from->format('Y-m-d') : '' }}">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="to">{{ __('To') }}</label>
                                        <input type="date" id="to" name="to" class="form-control"
                                               value="{{ $preset === 'custom' && $to ? $to->format('Y-m-d') : '' }}">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <button type="submit" class="btn btn-primary">{{ __('Apply') }}</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Headline --}}
            <div class="col-lg-12 mt-4">
                <div class="card">
                    <div class="card-body">
                        <div class="hp-rev__total-label">
                            {{ __('Total revenue') }}
                            @if($from && $to)
                                — {{ $from->format('d M Y') }} {{ __('to') }} {{ $to->format('d M Y') }}
                            @elseif($from)
                                — {{ __('from') }} {{ $from->format('d M Y') }}
                            @elseif($to)
                                — {{ __('up to') }} {{ $to->format('d M Y') }}
                            @else
                                — {{ __('all time') }}
                            @endif
                        </div>
                        <div class="hp-rev__total">{{ float_amount_with_currency_symbol($total) }}</div>

                        {{-- The dashboard tile only counts order commission. Say by how
                             much that understates the business rather than leaving the
                             two numbers to disagree in silence. --}}
                        @if(! $from && ! $to && $total > $order_total)
                            <p class="hp-rev__gap mt-3 mb-0">
                                {{ __('The dashboard shows') }}
                                <strong>{{ float_amount_with_currency_symbol($order_total) }}</strong>
                                {{ __('as Total Earning — that figure counts order commission only, and leaves out') }}
                                <strong>{{ float_amount_with_currency_symbol($total - $order_total) }}</strong>
                                {{ __('earned elsewhere.') }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Source cards --}}
            @foreach($sources as $i => $source)
                <div class="col-lg-4 col-md-6 mt-4">
                    <div class="card hp-rev__card {{ $i === 0 && $source['amount'] > 0 ? 'is-top' : '' }}">
                        <div class="card-body">
                            <div class="hp-rev__card-label">{{ $source['label'] }}</div>
                            <div class="hp-rev__card-note">{{ $source['note'] }}</div>
                            <div class="hp-rev__card-amount mt-2 {{ $source['amount'] > 0 ? '' : 'hp-rev__muted' }}">
                                {{ float_amount_with_currency_symbol($source['amount']) }}
                            </div>
                            <div class="hp-rev__card-note">
                                {{ $source['share'] }}% {{ __('of total') }} ·
                                {{ $source['entries'] }} {{ __('entries') }}
                            </div>
                            <div class="hp-rev__bar"><span style="width: {{ min(100, $source['share']) }}%"></span></div>
                            @if($source['route'])
                                <a class="hp-rev__card-note d-inline-block mt-2" href="{{ $source['route'] }}">
                                    {{ __('View records') }} &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach

            {{-- Table --}}
            <div class="col-lg-12 mt-4">
                <div class="card">
                    <div class="card-body">
                        <h4 class="header-title">{{ __('Side by side') }}</h4>
                        <div class="table-wrap table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>{{ __('Source') }}</th>
                                        <th class="text-right">{{ __('Entries') }}</th>
                                        <th class="text-right">{{ __('Amount') }}</th>
                                        <th class="text-right">{{ __('Share') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($sources as $source)
                                        <tr class="{{ $source['amount'] > 0 ? '' : 'hp-rev__muted' }}">
                                            <td>
                                                {{ $source['label'] }}
                                                <div class="hp-rev__card-note">{{ $source['note'] }}</div>
                                            </td>
                                            <td class="text-right">{{ $source['entries'] }}</td>
                                            <td class="text-right">{{ float_amount_with_currency_symbol($source['amount']) }}</td>
                                            <td class="text-right">{{ $source['share'] }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th>{{ __('Total') }}</th>
                                        <th class="text-right"></th>
                                        <th class="text-right">{{ float_amount_with_currency_symbol($total) }}</th>
                                        <th class="text-right">100%</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Trend. Fixed to the last twelve months regardless of the filter
                 above, so the shape of the business is always comparable. --}}
            <div class="col-lg-12 mt-4">
                <div class="card">
                    <div class="card-body">
                        <h4 class="header-title">{{ __('Last 12 months by source') }}</h4>
                        <div class="hp-rev__chart">
                            <canvas id="revenue-chart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script src="{{ asset('assets/backend/js/chart.js') }}"></script>
    <script>
        (function () {
            var canvas = document.getElementById('revenue-chart');
            if (!canvas || typeof Chart === 'undefined') { return; }

            /* This card is dark like the dashboard's, so Chart.js's black
               default text would be unreadable on it. */
            Chart.defaults.color = '#c7ccd8';
            Chart.defaults.borderColor = 'rgba(255, 255, 255, .12)';

            var palette = ['#FF6B2C', '#36A2EB', '#4BC0C0', '#FFCD56', '#9966FF', '#FF6384', '#8BC34A'];
            var series = @json($series);

            new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: @json($months),
                    datasets: series.map(function (s, i) {
                        return {
                            label: s.label,
                            data: s.data,
                            backgroundColor: palette[i % palette.length]
                        };
                    })
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    /* Stacked, so each bar's height is that month's total
                       revenue and each band is where it came from. */
                    scales: {
                        x: { stacked: true },
                        y: { stacked: true, beginAtZero: true }
                    },
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });
        })();
    </script>
@endsection
