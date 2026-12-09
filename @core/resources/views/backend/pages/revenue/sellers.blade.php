@extends('backend.admin-master')
@section('site-title')
    {{ __('Revenue by Seller') }}
@endsection

@section('style')
    @include('backend.pages.revenue.partials.styles')
@endsection

@php
    // Column headings double as sort controls; this keeps the period and the
    // search box intact while only the ordering changes.
    $sortLink = fn ($column) => route('admin.revenue.sellers', array_merge(
        $range_query,
        array_filter(['search' => $search]),
        ['sort' => $column]
    ));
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
                            'route'    => 'admin.revenue.sellers',
                            'subtitle' => __('What each seller sold, what the platform kept, and what they are still owed.'),
                            'keep'     => array_filter(['search' => $search, 'sort' => $sort]),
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
                                <div class="hp-rep__stat-label">{{ __('Platform commission') }}</div>
                                <div class="hp-rep__stat-value is-lead hp-rep__num">
                                    {{ float_amount_with_currency_symbol($totals['commission']) }}
                                </div>
                                <div class="hp-rep__stat-foot hp-rep__num">
                                    {{ __('from') }} {{ number_format($totals['orders']) }}
                                    {{ trans_choice('completed order|completed orders', $totals['orders']) }}
                                </div>
                            </div>

                            <div class="hp-rep__stat">
                                <div class="hp-rep__stat-label">{{ __('Gross sales') }}</div>
                                <div class="hp-rep__stat-value hp-rep__num">
                                    {{ float_amount_with_currency_symbol($totals['gross']) }}
                                </div>
                                <div class="hp-rep__stat-foot">{{ __('What buyers paid in total') }}</div>
                            </div>

                            <div class="hp-rep__stat">
                                <div class="hp-rep__stat-label">{{ __('Seller earnings') }}</div>
                                <div class="hp-rep__stat-value hp-rep__num">
                                    {{ float_amount_with_currency_symbol($totals['earned']) }}
                                </div>
                                <div class="hp-rep__stat-foot hp-rep__num">
                                    {{ number_format($totals['sellers']) }}
                                    {{ trans_choice('seller|sellers', $totals['sellers']) }} {{ __('with sales') }}
                                </div>
                            </div>

                            <div class="hp-rep__stat">
                                <div class="hp-rep__stat-label">{{ __('Still held') }}</div>
                                <div class="hp-rep__stat-value hp-rep__num">
                                    {{ float_amount_with_currency_symbol($totals['owing']) }}
                                </div>
                                <div class="hp-rep__stat-foot hp-rep__num">
                                    {{ float_amount_with_currency_symbol($totals['pending']) }} {{ __('requested') }}
                                </div>
                            </div>
                        </div>

                        <div class="hp-rep__note">
                            <i class="las la-info-circle"></i>
                            <div>
                                {{ __('A seller earns what buyers paid, less tax, less the platform commission, plus anything released early on a partial payment — the same sum their own dashboard shows.') }}
                                <strong>{{ __('Still held') }}</strong>
                                {{ __('is what they have earned but not yet been paid out.') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- The table --}}
            <div class="col-lg-12 mt-4">
                <div class="card">
                    <div class="card-body">
                        <div class="header-wrap d-flex flex-wrap justify-content-between align-items-center" style="gap: 14px;">
                            <h4 class="header-title mb-0">{{ __('Sellers') }}</h4>
                            <form action="{{ route('admin.revenue.sellers') }}" method="get" class="hp-rep__search">
                                @foreach ($range_query as $name => $value)
                                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                @endforeach
                                <input type="hidden" name="sort" value="{{ $sort }}">
                                <input type="search" name="search" class="form-control" value="{{ $search }}"
                                       placeholder="{{ __('Search name, username or email') }}">
                                <button type="submit" class="btn btn-primary btn-sm">{{ __('Search') }}</button>
                                @if($search)
                                    <a class="hp-rep__pill" href="{{ route('admin.revenue.sellers', $range_query) }}">{{ __('Clear') }}</a>
                                @endif
                            </form>
                        </div>

                        @if($rows->total() === 0)
                            <div class="hp-rep__empty">
                                <i class="las la-user-slash"></i>
                                <p class="mb-0">
                                    @if($search)
                                        {{ __('No seller matches that search in this period.') }}
                                    @else
                                        {{ __('No seller completed an order in this period.') }}
                                    @endif
                                </p>
                            </div>
                        @else
                            <div class="table-responsive mt-3">
                                <table class="table hp-rep__table">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Seller') }}</th>
                                            <th class="is-num">
                                                <a class="hp-rep__sort {{ $sort === 'orders' ? 'is-active' : '' }}"
                                                   href="{{ $sortLink('orders') }}">{{ __('Orders') }}</a>
                                            </th>
                                            <th class="is-num">
                                                <a class="hp-rep__sort {{ $sort === 'gross' ? 'is-active' : '' }}"
                                                   href="{{ $sortLink('gross') }}">{{ __('Gross sales') }}</a>
                                            </th>
                                            <th class="is-num">
                                                <a class="hp-rep__sort {{ $sort === 'commission' ? 'is-active' : '' }}"
                                                   href="{{ $sortLink('commission') }}">{{ __('Our commission') }}</a>
                                            </th>
                                            <th class="is-num">
                                                <a class="hp-rep__sort {{ $sort === 'earned' ? 'is-active' : '' }}"
                                                   href="{{ $sortLink('earned') }}">{{ __('Seller earned') }}</a>
                                            </th>
                                            <th class="is-num">{{ __('Paid out') }}</th>
                                            <th class="is-num">
                                                <a class="hp-rep__sort {{ $sort === 'owing' ? 'is-active' : '' }}"
                                                   href="{{ $sortLink('owing') }}">{{ __('Still held') }}</a>
                                            </th>
                                            <th class="is-num">
                                                <a class="hp-rep__sort {{ $sort === 'subscriptions' ? 'is-active' : '' }}"
                                                   href="{{ $sortLink('subscriptions') }}">{{ __('Subscriptions') }}</a>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($rows as $row)
                                            <tr>
                                                <td>
                                                    <div class="hp-rep__person">
                                                        <img class="hp-rep__avatar"
                                                             src="{{ $row->avatar ? asset('assets/uploads/media-uploader/'.$row->avatar) : asset('assets/frontend/img/static/user_profile.png') }}"
                                                             alt="">
                                                        <div>
                                                            <div class="hp-rep__person-name">{{ $row->name }}</div>
                                                            <div class="hp-rep__person-sub">
                                                                {{ $row->username ? '@'.$row->username : $row->email }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="is-num">{{ number_format($row->orders) }}</td>
                                                <td class="is-num">{{ float_amount_with_currency_symbol($row->gross) }}</td>
                                                <td class="is-num">{{ float_amount_with_currency_symbol($row->commission) }}</td>
                                                <td class="is-num">{{ float_amount_with_currency_symbol($row->earned) }}</td>
                                                <td class="is-num">
                                                    {{ float_amount_with_currency_symbol($row->paid) }}
                                                    @if($row->pending > 0)
                                                        <div class="hp-rep__person-sub">
                                                            {{ float_amount_with_currency_symbol($row->pending) }} {{ __('requested') }}
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="is-num">{{ float_amount_with_currency_symbol($row->owing) }}</td>
                                                <td class="is-num">{{ float_amount_with_currency_symbol($row->subscriptions) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th>
                                                {{ __('All sellers') }}
                                                @if($rows->hasPages())
                                                    <div class="hp-rep__person-sub">{{ __('every row, not just this page') }}</div>
                                                @endif
                                            </th>
                                            <th class="is-num">{{ number_format($totals['orders']) }}</th>
                                            <th class="is-num">{{ float_amount_with_currency_symbol($totals['gross']) }}</th>
                                            <th class="is-num">{{ float_amount_with_currency_symbol($totals['commission']) }}</th>
                                            <th class="is-num">{{ float_amount_with_currency_symbol($totals['earned']) }}</th>
                                            <th class="is-num">{{ float_amount_with_currency_symbol($totals['paid']) }}</th>
                                            <th class="is-num">{{ float_amount_with_currency_symbol($totals['owing']) }}</th>
                                            <th class="is-num">{{ float_amount_with_currency_symbol($totals['subscriptions']) }}</th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            @if($rows->hasPages())
                                <div class="mt-3">{{ $rows->links() }}</div>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
