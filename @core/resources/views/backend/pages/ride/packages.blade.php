@extends('backend.admin-master')

@section('site-title')
    {{ __('Ride Packages') }}
@endsection

@section('content')
    @php
        $totalPackages = $categories->sum(fn ($c) => $c->packages->count());
        $livePackages  = $categories->sum(fn ($c) => $c->packages->where('status', 1)->count());
        $ridersOn      = array_sum($sold);
    @endphp

    <div class="col-lg-12 col-ml-12 padding-bottom-30">
        <div class="row">

            <div class="col-12 mt-5">
                @include('backend.pages.ride.partials.stat-cards', [
                    'cardCol' => 'col-xl-3 col-md-6 col-6',
                    'cards'   => [
                        ['value' => number_format($categories->count()), 'label' => __('Vehicle categories'), 'tone' => 'slate',  'icon' => 'car-side'],
                        ['value' => number_format($totalPackages),       'label' => __('Packages'),           'tone' => 'blue',   'icon' => 'box'],
                        ['value' => number_format($livePackages),        'label' => __('On sale'),            'tone' => 'green',  'icon' => 'tags'],
                        ['value' => number_format($ridersOn),            'label' => __('Riders subscribed'),  'tone' => 'purple', 'icon' => 'id-card'],
                    ],
                ])
            </div>

            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <x-msg.success/>
                        <x-msg.error/>

                        <h4 class="header-title mb-2">{{ __('What riders pay') }}</h4>
                        <p class="text-muted">
                            {{ __('Riders buy a package for the category they drive. A trip limit of 0 means no limit. Switching a package off takes it out of the shop without affecting anybody already on it.') }}
                        </p>

                        @if ($totalPackages === 0)
                            <div class="alert alert-warning mb-0">
                                {{ __('No packages yet. Run /system-upgrade to create the categories and their starting packages.') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- One form for every package on the page. The figures across the
                 categories get compared against each other far more often than
                 any one of them is edited alone, so they save together. --}}
            <form method="post" action="{{ route('admin.ride.packages.update') }}" id="packageForm" class="col-12">
                @csrf

                @foreach ($categories as $category)
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h4 class="header-title mb-0">
                                    {{ __($category->name) }}
                                    @if (! $category->status)
                                        <span class="badge badge-secondary ml-2">{{ __('category off') }}</span>
                                    @endif
                                </h4>
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                        data-toggle="collapse" data-target="#addPackage{{ $category->id }}">
                                    {{ __('Add a package') }}
                                </button>
                            </div>

                            <div class="table-wrap table-responsive">
                                <table class="table">
                                    <thead class="text-capitalize">
                                    <tr>
                                        <th style="min-width:160px">{{ __('Name') }}</th>
                                        <th style="min-width:130px">{{ __('Price') }} ({{ $currency }})</th>
                                        <th style="min-width:120px">{{ __('Trip limit') }}</th>
                                        <th style="min-width:110px">
                                            {{ __('Lasts (days)') }}
                                            {{-- Packages now end when their trips are used up, so this
                                                 is kept for the record rather than acted on. --}}
                                            <span class="text-muted d-block small" style="font-weight:400;text-transform:none">
                                                {{ __('not enforced') }}
                                            </span>
                                        </th>
                                        <th style="min-width:200px">{{ __('Note for riders') }}</th>
                                        <th class="text-center">{{ __('On sale') }}</th>
                                        <th class="text-center">{{ __('Riders') }}</th>
                                        <th></th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse ($category->packages as $package)
                                        @php $on = $sold[$package->id] ?? 0; @endphp
                                        <tr>
                                            <td>
                                                <input type="text" class="form-control"
                                                       name="packages[{{ $package->id }}][name]"
                                                       value="{{ old('packages.' . $package->id . '.name', $package->name) }}" required>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" min="0" class="form-control"
                                                       name="packages[{{ $package->id }}][price]"
                                                       value="{{ old('packages.' . $package->id . '.price', $package->price) }}" required>
                                            </td>
                                            <td>
                                                <input type="number" min="0" step="1" class="form-control"
                                                       name="packages[{{ $package->id }}][ride_limit]"
                                                       value="{{ old('packages.' . $package->id . '.ride_limit', $package->ride_limit) }}" required>
                                                <small class="text-muted">
                                                    {{ $package->isUnlimited() ? __('0 = no limit') : '' }}
                                                </small>
                                            </td>
                                            <td>
                                                <input type="number" min="1" step="1" class="form-control"
                                                       name="packages[{{ $package->id }}][duration_days]"
                                                       value="{{ old('packages.' . $package->id . '.duration_days', $package->duration_days) }}" required>
                                                <small class="text-muted">{{ __('kept, not applied') }}</small>
                                            </td>
                                            <td>
                                                <input type="text" class="form-control"
                                                       name="packages[{{ $package->id }}][description]"
                                                       value="{{ old('packages.' . $package->id . '.description', $package->description) }}"
                                                       placeholder="{{ __('optional') }}">
                                            </td>
                                            <td class="text-center align-middle">
                                                <input type="checkbox" name="packages[{{ $package->id }}][status]" value="1"
                                                       {{ $package->status ? 'checked' : '' }}>
                                            </td>
                                            <td class="text-center align-middle">
                                                @if ($on)
                                                    <span class="badge badge-info">{{ $on }}</span>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td class="text-center align-middle">
                                                {{-- Outside this form, so it cannot submit the edits with it. --}}
                                                <button type="submit" form="deletePackage{{ $package->id }}"
                                                        class="btn btn-sm btn-outline-danger"
                                                        @if ($on) disabled title="{{ __('Riders are on this package') }}" @endif
                                                        onclick="return confirm('{{ __('Delete this package?') }}')">
                                                    {{ __('Delete') }}
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-muted text-center py-4">
                                                {{ __('No packages in this category yet.') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>

                            {{-- The inputs belong to a form further down the page,
                                 because a form cannot be nested inside another. --}}
                            <div class="collapse mt-3" id="addPackage{{ $category->id }}">
                                <div class="row">
                                    <div class="col-md-3 mb-2">
                                        <input type="text" class="form-control" form="addPackageForm{{ $category->id }}"
                                               name="name" placeholder="{{ __('Name') }}">
                                    </div>
                                    <div class="col-md-2 mb-2">
                                        <input type="number" step="0.01" min="0" class="form-control" form="addPackageForm{{ $category->id }}"
                                               name="price" placeholder="{{ __('Price') }}">
                                    </div>
                                    <div class="col-md-2 mb-2">
                                        <input type="number" min="0" step="1" class="form-control" form="addPackageForm{{ $category->id }}"
                                               name="ride_limit" placeholder="{{ __('Trip limit') }}">
                                    </div>
                                    <div class="col-md-2 mb-2">
                                        <input type="number" min="1" step="1" class="form-control" form="addPackageForm{{ $category->id }}"
                                               name="duration_days" value="30" placeholder="{{ __('Days') }}">
                                    </div>
                                    <div class="col-md-3 mb-2">
                                        <button type="submit" form="addPackageForm{{ $category->id }}"
                                                class="btn btn-primary btn-block">{{ __('Add') }}</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                @if ($totalPackages > 0)
                    <div class="mb-5">
                        <button type="submit" class="btn btn-primary">{{ __('Save packages') }}</button>
                    </div>
                @endif
            </form>

            {{-- Kept out of the edit form above: HTML has no nested forms, so
                 these sit here and the buttons point at them by id. --}}
            @foreach ($categories as $category)
                <form method="post" action="{{ route('admin.ride.package.store') }}" id="addPackageForm{{ $category->id }}">
                    @csrf
                    <input type="hidden" name="vehicle_type_id" value="{{ $category->id }}">
                </form>
            @endforeach

            @foreach ($categories as $category)
                @foreach ($category->packages as $package)
                    <form method="post" action="{{ route('admin.ride.package.delete', $package->id) }}"
                          id="deletePackage{{ $package->id }}">
                        @csrf
                    </form>
                @endforeach
            @endforeach

        </div>
    </div>
@endsection
