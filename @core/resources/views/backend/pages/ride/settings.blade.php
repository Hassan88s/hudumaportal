@extends('backend.admin-master')

@section('site-title')
    {{ __('Ride Settings') }}
@endsection

@section('content')
    <div class="col-lg-12 col-ml-12 padding-bottom-30">
        <div class="row">
            <div class="col-12 mt-5">
                <div class="card">
                    <div class="card-body">
                        <x-msg.success/>
                        <x-msg.error/>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="header-title mb-0">{{ __('Ride Settings') }}</h4>
                            @can('ride-rider-list')
                                <a href="{{ route('admin.ride.riders') }}" class="btn btn-secondary">{{ __('Riders') }}</a>
                            @endcan
                        </div>

                        <form method="POST" action="{{ route('admin.ride.settings.update') }}">
                            @csrf

                            <div class="custom-control custom-switch mb-4">
                                <input type="checkbox" class="custom-control-input" id="ride_enabled"
                                       name="ride_enabled" value="1"
                                       {{ old('ride_enabled', $settings['ride_enabled']) == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="ride_enabled">
                                    {{ __('Ride booking is switched on') }}
                                </label>
                                <div class="text-muted small mt-1">
                                    {{ __('While this is off, the rider pages return a 404 and no trip can be booked.') }}
                                </div>
                            </div>

                            <div class="custom-control custom-switch mb-4">
                                <input type="checkbox" class="custom-control-input" id="ride_show_rider_link"
                                       name="ride_show_rider_link" value="1"
                                       {{ old('ride_show_rider_link', $settings['ride_show_rider_link']) == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="ride_show_rider_link">
                                    {{ __('Invite sellers to sign up as riders') }}
                                </label>
                                <div class="text-muted small mt-1">
                                    {{ __('Shows the rider link in the seller dashboard. Turn it off to stop recruiting without affecting anyone already approved — they keep their link and their trips.') }}
                                </div>
                            </div>

                            <h5 class="mb-3">{{ __('Fare') }}</h5>
                            <div class="row">
                                @php
                                    $money = [
                                        'ride_base_fare'        => [__('Base fare'), __('Charged on every trip before distance and time.')],
                                        'ride_price_per_km'     => [__('Price per km'), ''],
                                        'ride_price_per_minute' => [__('Price per minute'), ''],
                                        'ride_minimum_fare'     => [__('Minimum fare'), __('No trip costs less than this, however short.')],
                                        'ride_cancellation_fee' => [__('Cancellation fee'), __('Set 0 to charge nothing for a cancelled trip.')],
                                    ];
                                @endphp
                                @foreach ($money as $name => [$label, $hint])
                                    <div class="col-md-6 mb-3">
                                        <label for="{{ $name }}">{{ $label }}</label>
                                        <input type="number" step="0.01" min="0" class="form-control"
                                               id="{{ $name }}" name="{{ $name }}"
                                               value="{{ old($name, $settings[$name]) }}" required>
                                        @if ($hint)<div class="text-muted small">{{ $hint }}</div>@endif
                                        @error($name)<div class="text-danger small">{{ $message }}</div>@enderror
                                    </div>
                                @endforeach
                            </div>

                            <h5 class="mb-3 mt-3">{{ __('Commission and dispatch') }}</h5>
                            <div class="row">
                                @php
                                    $other = [
                                        'ride_search_radius_km'   => [__('Search radius (km)'), __('How far to look for a free rider.'), '0.1', 0.5, 100],
                                        'ride_request_timeout'    => [__('Seconds to accept'), __('How long a request stays open before it expires and the fare is returned.'), '1', 5, 300],
                                    ];
                                @endphp
                                @foreach ($other as $name => [$label, $hint, $step, $min, $max])
                                    <div class="col-md-4 mb-3">
                                        <label for="{{ $name }}">{{ $label }}</label>
                                        <input type="number" step="{{ $step }}" min="{{ $min }}" max="{{ $max }}"
                                               class="form-control" id="{{ $name }}" name="{{ $name }}"
                                               value="{{ old($name, $settings[$name]) }}" required>
                                        <div class="text-muted small">{{ $hint }}</div>
                                        @error($name)<div class="text-danger small">{{ $message }}</div>@enderror
                                    </div>
                                @endforeach
                            </div>

                            <h5 class="mb-3 mt-3">{{ __('Starting out, and rider pricing') }}</h5>
                            <p class="text-muted small">
                                {{ __('A rider takes a few trips before they have to buy anything. After that they ride on a package, which lasts until its trips are used up rather than until a date.') }}
                            </p>

                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="ride_free_trial_rides">{{ __('Free trips for a new rider') }}</label>
                                    <input type="number" step="1" min="0" max="50"
                                           class="form-control" id="ride_free_trial_rides" name="ride_free_trial_rides"
                                           value="{{ old('ride_free_trial_rides', $settings['ride_free_trial_rides']) }}" required>
                                    <div class="text-muted small">
                                        {{ __('Counted in trips completed. Set 0 to require a package from the first trip.') }}
                                    </div>
                                    @error('ride_free_trial_rides')<div class="text-danger small">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label for="ride_offer_min_multiplier">{{ __('Lowest a rider may offer') }}</label>
                                    <input type="number" step="0.05" min="0.05" max="1"
                                           class="form-control" id="ride_offer_min_multiplier" name="ride_offer_min_multiplier"
                                           value="{{ old('ride_offer_min_multiplier', $settings['ride_offer_min_multiplier']) }}" required>
                                    <div class="text-muted small">
                                        {{ __('As a share of the estimate. 0.6 means a rider cannot offer below 60% of it.') }}
                                    </div>
                                    @error('ride_offer_min_multiplier')<div class="text-danger small">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-4 mb-3">
                                    <label for="ride_offer_max_multiplier">{{ __('Highest a rider may offer') }}</label>
                                    <input type="number" step="0.05" min="1" max="5"
                                           class="form-control" id="ride_offer_max_multiplier" name="ride_offer_max_multiplier"
                                           value="{{ old('ride_offer_max_multiplier', $settings['ride_offer_max_multiplier']) }}" required>
                                    <div class="text-muted small">
                                        {{ __('1.6 means a rider cannot ask more than 60% above the estimate. This also caps the prices a rider may set for themselves.') }}
                                    </div>
                                    @error('ride_offer_max_multiplier')<div class="text-danger small">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <div class="custom-control custom-switch mb-4">
                                <input type="checkbox" class="custom-control-input" id="ride_rider_pricing_enabled"
                                       name="ride_rider_pricing_enabled" value="1"
                                       {{ old('ride_rider_pricing_enabled', $settings['ride_rider_pricing_enabled']) == '1' ? 'checked' : '' }}>
                                <label class="custom-control-label" for="ride_rider_pricing_enabled">
                                    {{ __('Riders may set their own prices and offer them to passengers') }}
                                </label>
                                <div class="text-muted small mt-1">
                                    {{ __('With this on, a passenger asking for a ride is shown the prices riders offer and picks one. With it off, every trip is carried at the fare worked out above.') }}
                                </div>
                            </div>

                            <h5 class="mb-3 mt-3">{{ __('How a trip is estimated') }}</h5>
                            <p class="text-muted small">
                                {{ __('A fare is worked out before the trip happens, so distance and time have to be estimated. These three numbers are those estimates.') }}
                            </p>
                            <div class="row">
                                @php
                                    $est = [
                                        'ride_road_factor'   => [__('Road factor'), __('Streets are longer than a straight line. 1.35 adds 35% to the direct distance.'), '0.01', 1, 3],
                                        'ride_avg_speed_kmh' => [__('Average speed (km/h)'), __('Used to turn distance into minutes for the per-minute charge.'), '1', 5, 120],
                                        'ride_fare_rounding' => [__('Round fares up to'), __('Set 100 and every fare is a round 100. Set 1 for no rounding.'), '1', 1, 10000],
                                        'ride_low_rating_threshold' => [__('Flag riders rated below'), __('A rider averaging less than this, over at least five ratings, is flagged for a look.'), '0.1', 1, 5],
                                    ];
                                @endphp
                                @foreach ($est as $name => [$label, $hint, $step, $min, $max])
                                    <div class="col-md-4 mb-3">
                                        <label for="{{ $name }}">{{ $label }}</label>
                                        <input type="number" step="{{ $step }}" min="{{ $min }}" max="{{ $max }}"
                                               class="form-control" id="{{ $name }}" name="{{ $name }}"
                                               value="{{ old($name, $settings[$name]) }}" required>
                                        <div class="text-muted small">{{ $hint }}</div>
                                        @error($name)<div class="text-danger small">{{ $message }}</div>@enderror
                                    </div>
                                @endforeach
                            </div>

                            <button type="submit" class="btn btn-primary mt-3">{{ __('Save settings') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
