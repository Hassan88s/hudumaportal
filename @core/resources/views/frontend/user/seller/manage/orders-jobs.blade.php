@extends('frontend.user.buyer.buyer-master')

@section('site-title')
    {{ __('Manage Orders & Jobs') }}
@endsection

@section('style')
<style>
    /*
     * Tiles rather than a list: each of these is a destination, and a tile
     * has room for the one line of explanation that stops a seller opening
     * three of them to find out which is which.
     */
    .mo_group { margin-bottom: 26px; }

    .mo_group__head {
        display: flex;
        align-items: baseline;
        gap: 10px;
        margin-bottom: 14px;
    }

    .mo_group__title {
        font-size: 15px;
        font-weight: 800;
        letter-spacing: .4px;
        text-transform: uppercase;
        color: #1f2733;
        margin: 0;
    }

    .mo_group__note { font-size: 13px; color: #8b94a3; }

    .mo_grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
        gap: 14px;
    }

    .mo_tile {
        display: flex;
        align-items: flex-start;
        gap: 13px;
        padding: 16px;
        border-radius: 12px;
        background: #fff;
        border: 1px solid #eef0f3;
        box-shadow: 0 2px 8px rgba(0, 0, 0, .03);
        text-decoration: none;
        transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
    }

    .mo_tile:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, .07);
        border-color: rgba(var(--mo-tone), .45);
    }

    .mo_tile__icon {
        flex: 0 0 auto;
        width: 42px;
        height: 42px;
        border-radius: 11px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 21px;
        color: #fff;
        background: rgb(var(--mo-tone));
    }

    .mo_tile__body { min-width: 0; }

    .mo_tile__name {
        display: block;
        font-weight: 700;
        font-size: 15px;
        color: #1f2733;
        line-height: 1.3;
    }

    .mo_tile__note {
        display: block;
        margin-top: 3px;
        font-size: 12.5px;
        line-height: 1.45;
        color: #8b94a3;
    }

    .mo_tile__count {
        display: inline-block;
        margin-left: 7px;
        padding: 1px 8px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        color: #fff;
        background: #ef4444;
        vertical-align: middle;
    }

    .mo-slate  { --mo-tone: 100, 116, 139; }
    .mo-blue   { --mo-tone:  59, 130, 246; }
    .mo-green  { --mo-tone:  29, 191, 115; }
    .mo-amber  { --mo-tone: 245, 158,  11; }
    .mo-red    { --mo-tone: 239,  68,  68; }
    .mo-purple { --mo-tone: 139,  92, 246; }
    .mo-teal   { --mo-tone:  20, 184, 166; }
    .mo-indigo { --mo-tone:  99, 102, 241; }
</style>
@endsection

@section('content')
    <x-frontend.seller-buyer-preloader/>
    @include('frontend.user.seller.partials.sidebar-two')

    <div class="dashboard__right">
        @include('frontend.user.buyer.header.buyer-header')

        <div class="dashboard__body">
            <div class="dashboard__inner">
                <x-msg.error/>
                <x-msg.success/>

                <div class="mo_group">
                    <div class="mo_group__head">
                        <h4 class="mo_group__title">{{ __('Service Orders') }}</h4>
                        <span class="mo_group__note">{{ __('Work bought from your service listings') }}</span>
                    </div>

                    <div class="mo_grid">
                        <a class="mo_tile mo-blue" href="{{ route('seller.orders') }}">
                            <span class="mo_tile__icon"><i class="las la-list-alt"></i></span>
                            <span class="mo_tile__body">
                                <span class="mo_tile__name">{{ __('All Service Orders') }}</span>
                                <span class="mo_tile__note">{{ __('Every order, whatever its stage') }}</span>
                            </span>
                        </a>

                        <a class="mo_tile mo-amber" href="{{ route('seller.pending.orders') }}">
                            <span class="mo_tile__icon"><i class="las la-hourglass-half"></i></span>
                            <span class="mo_tile__body">
                                <span class="mo_tile__name">{{ __('Order Pending') }}</span>
                                <span class="mo_tile__note">{{ __('Waiting on you to accept or decline') }}</span>
                            </span>
                        </a>

                        <a class="mo_tile mo-teal" href="{{ route('seller.active.orders') }}">
                            <span class="mo_tile__icon"><i class="las la-play-circle"></i></span>
                            <span class="mo_tile__body">
                                <span class="mo_tile__name">{{ __('Active Orders') }}</span>
                                <span class="mo_tile__note">{{ __('Accepted and still being worked on') }}</span>
                            </span>
                        </a>

                        <a class="mo_tile mo-purple" href="{{ route('seller.deliver.orders') }}">
                            <span class="mo_tile__icon"><i class="las la-truck"></i></span>
                            <span class="mo_tile__body">
                                <span class="mo_tile__name">{{ __('Delivered Orders') }}</span>
                                <span class="mo_tile__note">{{ __('Handed over, awaiting the buyer') }}</span>
                            </span>
                        </a>

                        <a class="mo_tile mo-green" href="{{ route('seller.complete.orders') }}">
                            <span class="mo_tile__icon"><i class="las la-check-circle"></i></span>
                            <span class="mo_tile__body">
                                <span class="mo_tile__name">{{ __('Completed Orders') }}</span>
                                <span class="mo_tile__note">{{ __('Finished and paid') }}</span>
                            </span>
                        </a>

                        <a class="mo_tile mo-red" href="{{ route('seller.cancel.orders') }}">
                            <span class="mo_tile__icon"><i class="las la-times-circle"></i></span>
                            <span class="mo_tile__body">
                                <span class="mo_tile__name">{{ __('Cancelled Orders') }}</span>
                                <span class="mo_tile__note">{{ __('Called off by either side') }}</span>
                            </span>
                        </a>

                        <a class="mo_tile mo-slate" href="{{ route('seller.order.report.list') }}">
                            <span class="mo_tile__icon"><i class="las la-file-alt"></i></span>
                            <span class="mo_tile__body">
                                <span class="mo_tile__name">{{ __('Reports List') }}</span>
                                <span class="mo_tile__note">{{ __('Disputes you have raised or received') }}</span>
                            </span>
                        </a>
                    </div>
                </div>

                @if (moduleExists('JobPost'))
                    <div class="mo_group">
                        <div class="mo_group__head">
                            <h4 class="mo_group__title">{{ __('Jobs') }}</h4>
                            <span class="mo_group__note">{{ __('Work buyers posted for you to bid on') }}</span>
                        </div>

                        <div class="mo_grid">
                            <a class="mo_tile mo-indigo" href="{{ route('seller.new.jobs') }}">
                                <span class="mo_tile__icon"><i class="las la-bullhorn"></i></span>
                                <span class="mo_tile__body">
                                    <span class="mo_tile__name">
                                        {{ __('New Jobs') }}
                                        @if (! empty($newJobs))
                                            <span class="mo_tile__count">{{ $newJobs }}</span>
                                        @endif
                                    </span>
                                    <span class="mo_tile__note">{{ __('Open jobs you have not looked at yet') }}</span>
                                </span>
                            </a>

                            <a class="mo_tile mo-blue" href="{{ route('seller.all.jobs.request') }}">
                                <span class="mo_tile__icon"><i class="las la-paper-plane"></i></span>
                                <span class="mo_tile__body">
                                    <span class="mo_tile__name">{{ __('All Jobs Request') }}</span>
                                    <span class="mo_tile__note">{{ __('Proposals you have sent') }}</span>
                                </span>
                            </a>

                            <a class="mo_tile mo-slate" href="{{ route('seller.job.orders') }}">
                                <span class="mo_tile__icon"><i class="las la-bars"></i></span>
                                <span class="mo_tile__body">
                                    <span class="mo_tile__name">{{ __('All Job Orders') }}</span>
                                    <span class="mo_tile__note">{{ __('Jobs you won, whatever their stage') }}</span>
                                </span>
                            </a>

                            <a class="mo_tile mo-teal" href="{{ route('seller.job.active.orders') }}">
                                <span class="mo_tile__icon"><i class="las la-play-circle"></i></span>
                                <span class="mo_tile__body">
                                    <span class="mo_tile__name">{{ __('Active Job Orders') }}</span>
                                    <span class="mo_tile__note">{{ __('Jobs still being worked on') }}</span>
                                </span>
                            </a>

                            <a class="mo_tile mo-purple" href="{{ route('seller.job.deliver.orders') }}">
                                <span class="mo_tile__icon"><i class="las la-truck"></i></span>
                                <span class="mo_tile__body">
                                    <span class="mo_tile__name">{{ __('Delivered Job Orders') }}</span>
                                    <span class="mo_tile__note">{{ __('Handed over, awaiting the buyer') }}</span>
                                </span>
                            </a>

                            <a class="mo_tile mo-green" href="{{ route('seller.job.complete.orders') }}">
                                <span class="mo_tile__icon"><i class="las la-check-circle"></i></span>
                                <span class="mo_tile__body">
                                    <span class="mo_tile__name">{{ __('Completed Job Orders') }}</span>
                                    <span class="mo_tile__note">{{ __('Finished and paid') }}</span>
                                </span>
                            </a>

                            <a class="mo_tile mo-red" href="{{ route('seller.job.cancel.orders') }}">
                                <span class="mo_tile__icon"><i class="las la-times-circle"></i></span>
                                <span class="mo_tile__body">
                                    <span class="mo_tile__name">{{ __('Cancelled Job Orders') }}</span>
                                    <span class="mo_tile__note">{{ __('Called off by either side') }}</span>
                                </span>
                            </a>

                            <a class="mo_tile mo-amber" href="{{ route('seller.job.alert.subscribe') }}">
                                <span class="mo_tile__icon"><i class="las la-bell"></i></span>
                                <span class="mo_tile__body">
                                    <span class="mo_tile__name">{{ __('Job Alert Subscription') }}</span>
                                    <span class="mo_tile__note">{{ __('Choose what you are told about') }}</span>
                                </span>
                            </a>
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </div>
@endsection
