<div class="dashboard__left dashboard-left-content">
    <div class="dashboard__left__main">
        <div class="dashboard__left__close close-bars"> <i class="fa-solid fa-times"></i> </div>
        <div class="dashboard__top">
            <div class="dashboard__top__logo">
                <a href="{{ route('homepage') }}" class="logo" target="_blank">
                    {!! render_image_markup_by_attachment_id(get_static_option('site_logo')) !!}
                </a>
            </div>
        </div>
        <div class="dashboard__bottom mt-5">
            <ul class="dashboard__bottom__list dashboard-list">
                    <li class="dashboard__bottom__list__item ">
                    <a href="{{ route('homepage') }}"><i class="las la-home"></i> {{ __('HomePage') }}</a>
                </li>
                <li class="dashboard__bottom__list__item @if(request()->is('seller/dashboard*')) active @endif">
                    <a href="{{ route('seller.dashboard') }}"><i class="las la-chart-bar"></i> {{ __('Dashboard') }}</a>
                </li>



                @if((int) (Auth::guard('web')->user()->user_type ?? 1) === 0)
                <li class="dashboard__bottom__list__item @if(request()->is('seller/getting-started*')) active @endif">
                    <a href="{{ route('seller.onboarding') }}"><i class="las la-gift"></i> {{ __('Rewards') }}</a>
                </li>
                @endif

                <li class="dashboard__bottom__list__item @if(request()->is('seller/profile*')) active @endif">
                    <a href="{{ route('seller.profile')}}"><i class="las la-user-alt"></i> {{ __('Profile') }}</a>
                </li>

                @if(moduleExists('LiveChat'))
                    <li class="dashboard__bottom__list__item @if(request()->is('seller/live-chat*')) active @endif ">
                        <a href="{{ route('seller.live.chat') }}"><i class="las la-sms"></i> {{__('Chat Inbox')}}  </a>
                    </li>
                @endif

                @if(moduleExists('Subscription') && $commissionGlobal->system_type === 'subscription' && Route::has('seller.subscription.all'))
                    <li class="dashboard__bottom__list__item @if(request()->is('seller/subscription*')) active @endif">
                        <a href="{{ route('seller.subscription.all') }}"> <i class="las la-th"></i> {{__('Subscriptions')}} </a>
                    </li>
                @endif


                <li class="dashboard__bottom__list__item @if(request()->is('seller/services*') || request()->is('seller/add-services*') || request()->is('seller/service-attributes*') || request()->is('seller/edit-services*') || request()->is('seller/edit-service-attributes*') || request()->is('seller/add-service-attributes-by-id*')) active @endif">
                    <a href="{{ route('seller.services') }}"> <i class="las la-cogs"></i>{{ __('Services') }} </a>
                </li>

                {{--
                    TEMPORARILY HIDDEN. The page links to four order screens
                    that still render the old seller-master layout, so it is
                    kept out of the nav until those are converted. Restore by
                    deleting this comment wrapper. The page itself still works
                    at /seller/manage-orders-jobs.
                --}}
                {{--
                @php
                    $pendingJobCount = 0;
                    if (moduleExists('JobPost')) {
                        $pendingJobCount = \Modules\JobPost\Entities\BuyerJob::where('status', 1)
                            ->where('is_job_on', 1)
                            ->where('dead_line', '>=', date('Y-m-d H:i:s'))
                            ->whereDoesntHave('sellerViewJobs', function ($list) {
                                $list->where('seller_id', Auth::guard('web')->user()->id);
                            })
                            ->count();
                    }
                @endphp
                <li class="dashboard__bottom__list__item @if(request()->is('seller/manage-orders-jobs*')) active @endif">
                    <a href="{{ route('seller.manage.orders.jobs') }}"> <i class="las la-clipboard-list"></i> {{ __('Manage Orders & Jobs') }}
                        @if ($pendingJobCount)
                            <span class="badge badge-danger" style="color: #2163b3; border: solid 2px">{{ $pendingJobCount }}</span>
                        @endif
                    </a>
                </li>
                --}}

                <li class="dashboard__bottom__list__item @if(request()->is('seller/notification/all-notifications*')) active @endif">
                    <a href="{{ route('seller.notification.all') }}"><i class="las la-bell"></i> {{ __('All Notifications') }}</a>
                </li>

                <li class="dashboard__bottom__list__item @if(request()->is('seller/payout-request*')) active @endif">
                    <a href="{{ route('seller.payout') }}"> <i class="las la-dollar-sign"></i>{{ __('Payout History') }} </a>
                </li>

                <li class="dashboard__bottom__list__item @if(request()->is('seller/all-tickets*')) active @endif">
                    <a href="{{ route('seller.support.ticket') }}"><i class="las la-ticket-alt"></i> {{ __('Support Ticket') }}</a>
                </li>
                
                
                <li class="dashboard__bottom__list__item @if(request()->is('seller/start-stream*')) active @endif">
                    <a href="{{ route('seller.start.stream') }}"><i class="las la-video"></i> {{ __('Start Streaming') }}</a>
                </li>


                


                @if(moduleExists('Wallet'))
                    <li class="dashboard__bottom__list__item @if(request()->is('seller/wallet-history*')) active @endif ">
                        <a href="{{ route('seller.wallet.history') }}"><i class="las la-wallet"></i> {{__('Wallet')}}  </a>
                    </li>
                @endif

                @include('frontend.partials.ride-nav', ['listClass' => 'dashboard__bottom__list__item'])

                 
                    
                
               

                <li class="dashboard__bottom__list__item">
                    <a href="{{ route('seller.logout')}}"> <i class="las la-sign-out-alt"></i> {{__('Log Out' )}} </a>
                </li>

            </ul>
        </div>
    </div>
</div>