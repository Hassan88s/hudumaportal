@extends('backend.admin-master')
@section('site-title')
    {{ __('Revenue by Source') }}
@endsection

@section('style')
    @include('backend.pages.revenue.partials.styles')
@endsection

@php
    // One palette drives the donut, the swatches beside each source and the
    // bands of the trend chart, so a colour means the same thing everywhere
    // on the page.
    $palette = ['#FF6B2C', '#4C8DFF', '#3FD0C9', '#FFC24B', '#A78BFA', '#FF6B9A', '#8BC34A'];
    $colourFor = [];
    foreach ($series as $i => $s) {
        $colourFor[$s['label']] = $palette[$i % count($palette)];
    }
    $delta = ($previous !== null && $previous > 0) ? (($total - $previous) / $previous) * 100 : null;
@endphp

@section('content')
    <div class="col-lg-12 col-ml-12 padding-bottom-30 hp-rep">
        <div class="row">
            <div class="col-lg-12">
                <div class="margin-top-40"></div>
                <x-msg.success/>
                <x-msg.error/>
            </div>

            <div class="col-lg-12 mt-4">
                <div class="card">
                    <div class="card-body">
                        @include('backend.pages.revenue.partials.toolbar', [
                            'route'    => 'admin.revenue.report',
                            'subtitle' => __('Every way the platform earns money, over the period you choose.'),
                        ])
                    </div>
                </div>
            </div>

            {{-- Headline figures --}}
            <div class="col-lg-12 mt-4">
                <div class="card">
                    <div class="card-body">
                        <div class="hp-rep__stats">
                            <div class="hp-rep__stat">
                                <div class="hp-rep__stat-label">{{ __('Total revenue') }}</div>
                                <div class="hp-rep__stat-value is-lead hp-rep__num">
                                    {{ float_amount_with_currency_symbol($total) }}
                                </div>
                                @if($delta !== null)
                                    <div class="hp-rep__stat-foot">
                                        <span class="hp-rep__delta {{ $delta >= 0 ? 'is-up' : 'is-down' }}">
                                            {{ $delta >= 0 ? '▲' : '▼' }} {{ number_format(abs($delta), 1) }}%
                                        </span>
                                        {{ __('vs the period before') }}
                                    </div>
                                @else
                                    <div class="hp-rep__stat-foot">{{ __('Across all sources') }}</div>
                                @endif
                            </div>

                            <div class="hp-rep__stat">
                                <div class="hp-rep__stat-label">{{ __('Largest source') }}</div>
                                <div class="hp-rep__stat-value">
                                    {{ $sources[0]['amount'] > 0 ? $sources[0]['label'] : '—' }}
                                </div>
                                <div class="hp-rep__stat-foot hp-rep__num">
                                    @if($sources[0]['amount'] > 0)
                                        {{ $sources[0]['share'] }}% {{ __('of everything earned') }}
                                    @else
                                        {{ __('Nothing earned in this period') }}
                                    @endif
                                </div>
                            </div>

                            <div class="hp-rep__stat">
                                <div class="hp-rep__stat-label">{{ __('Active sources') }}</div>
                                <div class="hp-rep__stat-value hp-rep__num">
                                    {{ $earning_count }} <span class="hp-rep__stat-foot">/ {{ count($sources) }}</span>
                                </div>
                                <div class="hp-rep__stat-foot">{{ __('Streams that earned anything') }}</div>
                            </div>

                            <div class="hp-rep__stat">
                                <div class="hp-rep__stat-label">{{ __('Previous period') }}</div>
                                <div class="hp-rep__stat-value hp-rep__num">
                                    {{ $previous !== null ? float_amount_with_currency_symbol($previous) : '—' }}
                                </div>
                                <div class="hp-rep__stat-foot">
                                    {{ $previous !== null ? __('Same length, immediately before') : __('Pick a period to compare') }}
                                </div>
                            </div>
                        </div>

                        {{-- The dashboard tile and this page read the same service now.
                             While the gap is still worth naming on an all-time view,
                             because the old tile is what people remember. --}}
                        @if(! $from && ! $to && $total > $order_total)
                            <div class="hp-rep__note">
                                <i class="las la-info-circle"></i>
                                <div>
                                    {{ __('Order commission alone comes to') }}
                                    <strong class="hp-rep__num">{{ float_amount_with_currency_symbol($order_total) }}</strong>.
                                    {{ __('The other') }}
                                    <strong class="hp-rep__num">{{ float_amount_with_currency_symbol($total - $order_total) }}</strong>
                                    {{ __('is earned through the sources below — subscriptions, promotions and rides.') }}
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Composition: the same numbers as a shape and as a ranking --}}
            <div class="col-xl-5 col-lg-12 mt-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h4 class="header-title">{{ __('Composition') }}</h4>
                        @if($total > 0)
                            <div class="hp-rep__donut mt-3">
                                <canvas id="revenue-donut"></canvas>
                            </div>
                        @else
                            <div class="hp-rep__empty">
                                <i class="las la-chart-pie"></i>
                                <p class="mb-0">{{ __('Nothing was earned in this period.') }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-xl-7 col-lg-12 mt-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h4 class="header-title">{{ __('Sources, largest first') }}</h4>
                        <ul class="hp-rep__rank mt-2">
                            @foreach($sources as $source)
                                <li class="{{ $source['amount'] > 0 ? '' : 'is-idle' }}">
                                    <div class="hp-rep__rank-top">
                                        <span class="hp-rep__rank-name">
                                            <span class="hp-rep__swatch"
                                                  style="background: {{ $colourFor[$source['label']] ?? '#555' }}"></span>
                                            {{ $source['label'] }}
                                        </span>
                                        <span class="hp-rep__rank-value hp-rep__num">
                                            {{ float_amount_with_currency_symbol($source['amount']) }}
                                        </span>
                                    </div>
                                    <div class="hp-rep__rank-note">
                                        {{ $source['share'] }}% ·
                                        {{ $source['entries'] }} {{ trans_choice('entry|entries', $source['entries']) }}
                                        @if($source['route'])
                                            · <a href="{{ $source['route'] }}">{{ __('view records') }}</a>
                                        @endif
                                        <span class="d-block">{{ $source['note'] }}</span>
                                    </div>
                                    <div class="hp-rep__track">
                                        <span style="width: {{ min(100, $source['share']) }}%;
                                                     background: {{ $colourFor[$source['label']] ?? '#555' }}"></span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Trend. Fixed to the last twelve months regardless of the filter
                 above, so the shape of the business is always comparable. --}}
            <div class="col-lg-12 mt-4">
                <div class="card">
                    <div class="card-body">
                        <h4 class="header-title">{{ __('Last 12 months') }}</h4>
                        <p class="hp-rep__sub mb-0">
                            {{ __('Each bar is one month of revenue; the bands are where it came from.') }}
                        </p>
                        <div class="hp-rep__trend mt-3">
                            <canvas id="revenue-trend"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Detail --}}
            <div class="col-lg-12 mt-4">
                <div class="card">
                    <div class="card-body">
                        <h4 class="header-title">{{ __('Detail') }}</h4>
                        <div class="table-responsive mt-3">
                            <table class="table hp-rep__table">
                                <thead>
                                    <tr>
                                        <th>{{ __('Source') }}</th>
                                        <th class="is-num">{{ __('Entries') }}</th>
                                        <th class="is-num">{{ __('Amount') }}</th>
                                        <th class="is-num">{{ __('Share') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($sources as $source)
                                        <tr class="{{ $source['amount'] > 0 ? '' : 'is-idle' }}">
                                            <td>
                                                <span class="hp-rep__rank-name">
                                                    <span class="hp-rep__swatch"
                                                          style="background: {{ $colourFor[$source['label']] ?? '#555' }}"></span>
                                                    {{ $source['label'] }}
                                                </span>
                                                <div class="hp-rep__person-sub">{{ $source['note'] }}</div>
                                            </td>
                                            <td class="is-num">{{ number_format($source['entries']) }}</td>
                                            <td class="is-num">{{ float_amount_with_currency_symbol($source['amount']) }}</td>
                                            <td class="is-num">{{ $source['share'] }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th>{{ __('Total') }}</th>
                                        <th class="is-num">{{ number_format(array_sum(array_column($sources, 'entries'))) }}</th>
                                        <th class="is-num">{{ float_amount_with_currency_symbol($total) }}</th>
                                        <th class="is-num">{{ $total > 0 ? '100%' : '—' }}</th>
                                    </tr>
                                </tfoot>
                            </table>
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
            if (typeof Chart === 'undefined') { return; }

            /* These cards are dark, so Chart.js's black default text would be
               unreadable on them. */
            Chart.defaults.color = '#c7ccd8';
            Chart.defaults.borderColor = 'rgba(255, 255, 255, .08)';
            Chart.defaults.font.family = 'inherit';

            var series  = @json($series);
            var colours = @json(array_values($colourFor));
            var currency = @json(site_currency_symbol());

            function money(value) {
                return currency + ' ' + Number(value).toLocaleString(undefined, {
                    minimumFractionDigits: 0, maximumFractionDigits: 2
                });
            }

            /* ---- composition ---- */
            var donut = document.getElementById('revenue-donut');
            if (donut) {
                var sources = @json(array_values(array_filter($sources, fn ($s) => $s['amount'] > 0)));
                new Chart(donut, {
                    type: 'doughnut',
                    data: {
                        labels: sources.map(function (s) { return s.label; }),
                        datasets: [{
                            data: sources.map(function (s) { return s.amount; }),
                            backgroundColor: sources.map(function (s) {
                                return (@json($colourFor))[s.label] || '#555';
                            }),
                            borderWidth: 0,
                            /* A ring rather than a pie: the hole keeps the eye on
                               the proportions instead of the centre point. */
                            cutout: '62%'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, padding: 14 } },
                            tooltip: {
                                callbacks: {
                                    label: function (ctx) { return ctx.label + ': ' + money(ctx.parsed); }
                                }
                            }
                        }
                    }
                });
            }

            /* ---- trend ---- */
            var trend = document.getElementById('revenue-trend');
            if (trend) {
                new Chart(trend, {
                    type: 'bar',
                    data: {
                        labels: @json($months),
                        datasets: series.map(function (s, i) {
                            return {
                                label: s.label,
                                data: s.data,
                                backgroundColor: colours[i % colours.length],
                                borderRadius: 2,
                                borderSkipped: false
                            };
                        })
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        /* Stacked, so each bar's height is that month's total
                           revenue and each band is where it came from. */
                        scales: {
                            x: { stacked: true, grid: { display: false } },
                            y: {
                                stacked: true,
                                beginAtZero: true,
                                border: { display: false },
                                ticks: {
                                    callback: function (value) {
                                        return value >= 1000000 ? (value / 1000000) + 'M'
                                             : value >= 1000 ? (value / 1000) + 'k'
                                             : value;
                                    }
                                }
                            }
                        },
                        plugins: {
                            legend: { position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, padding: 14 } },
                            tooltip: {
                                callbacks: {
                                    label: function (ctx) { return ctx.dataset.label + ': ' + money(ctx.parsed.y); }
                                },
                                /* Months where nothing was earned would otherwise
                                   list seven zero rows. */
                                filter: function (ctx) { return ctx.parsed.y > 0; }
                            }
                        }
                    }
                });
            }
        })();
    </script>
@endsection
