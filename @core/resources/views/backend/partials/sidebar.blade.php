<div class="sidebar-menu">
    <div class="sidebar-header">
        <div class="logo">
            <a href="{{ route('admin.home') }}">
                @if (get_static_option('site_admin_dark_mode') == 'off')
                    {!! render_image_markup_by_attachment_id(get_static_option('site_logo')) !!}
                @else
                    {!! render_image_markup_by_attachment_id(get_static_option('site_white_logo')) !!}
                @endif
            </a>
        </div>
    </div>

    <div class="main-menu">
        <div class="menu-inner">
            <nav>
                <ul class="metismenu" id="menu">
                    <li class="{{ active_menu('admin-home') }}">
                        <a href="{{ route('admin.home') }}" aria-expanded="true">
                            <i class="ti-dashboard"></i>
                            <span>@lang('dashboard')</span>
                        </a>
                    </li>

                    {{-- The detail behind the dashboard's Total Earning tile, so it
                         sits next to it rather than buried under a settings menu. --}}
                    @can('dashboard-finance')
                        <li class="{{ active_menu('admin-home/revenue') }}">
                            <a href="{{ route('admin.revenue.report') }}" aria-expanded="true">
                                <i class="ti-stats-up"></i>
                                <span>{{ __('Revenue') }}</span>
                            </a>
                        </li>
                    @endcan

                    @can('public-chat')
                        @if(moduleExists("LiveChat"))
                            <li class="{{ active_menu('admin-home/chat-users/seller') }}
                            @if (request()->is('admin-home/chat-users/*')) active @endif">
                                <a href="javascript:void(0)" aria-expanded="true"><i class="ti-comment-alt"></i>
                                    <span>{{ __('Live Chat') }} <small class="badge badge-danger"></small></span>
                                </a>
                                <ul class="collapse">
                                    <li class="{{ active_menu('admin-home/seller') }} @if (request()->is('admin-home/seller/*')) active @endif">
                                        <a href="{{ route('admin.chat.seller') }}">{{ __('Chat Users') }}</a>
                                    </li>
                                    <li class="{{ active_menu('admin-home/chat-users/login/text/show-hide') }} @if (request()->is('admin-home/chat-users/login/text/show-hide/*')) active @endif">
                                        <a href="{{ route('admin.chat.login.text.show.hide') }}">{{ __('Chat Login Text') }}</a>
                                    </li>
                                </ul>
                            </li>
                        @endif
                    @endcan

                    @if(Route::has('admin.subscription.all'))
                        @canany(['subscription-list','seller-subscription-list','subscription-coupon-list','subscription-reminder'])
                            @if(moduleExists("Subscription"))
                                <li class="{{ active_menu('admin-home/subscription/all') }}
                                @if (request()->is('admin-home/subscription/*')) active @endif">
                                    <a href="javascript:void(0)" aria-expanded="true"><i class="ti-layout-list-thumb"></i>
                                        <span>{{ __('Subscription') }}</span> </a>
                                    <ul class="collapse">
                                        @can('subscription-list')
                                            <li class="{{ active_menu('admin-home/subscription/all') }} @if (request()->is('admin-home/subscription/edit-subscription/*')) active @endif"><a
                                                 href="{{ route('admin.subscription.all') }}">{{ __('All Subscription') }}</a></li>
                                        @endcan
                                        @can('seller-subscription-list')
                                            <li class="{{ active_menu('admin-home/subscription/seller-subscription') }} @if (request()->is('admin-home/subscription/seller-subscription/*')) active @endif"><a
                                                 href="{{ route('admin.seller.subscription') }}">{{ __('Seller Subscription') }}</a></li>
                                        @endcan
                                        @can('subscription-coupon-list')
                                            <li class="{{ active_menu('admin-home/subscription/coupon') }} @if (request()->is('admin-home/subscription/coupon/*')) active @endif"><a
                                                href="{{ route('admin.subscription.coupon') }}">{{ __('Subscription Coupons') }}</a></li>
                                        @endcan
                                        @can('subscription-reminder')
                                            <li class="{{ active_menu('admin-home/subscription/settings') }} @if (request()->is('admin-home/subscription/settings/*')) active @endif"><a
                                                href="{{ route('admin.subscription.settings') }}">{{ __('Email Alert Settings') }}</a></li>
                                        @endcan
                                    </ul>
                                </li>
                            @endif
                        @endcan
                    @endif

                    @if(Route::has('admin.jobs.all'))
                        @canany(['job-list'])
                            @if(moduleExists("JobPost"))
                                <li class="{{ active_menu('admin-home/jobs/all') }}
                                @if (request()->is('admin-home/jobs/*')) active @endif">
                                    <a href="javascript:void(0)" aria-expanded="true"><i class="ti-bag"></i>
                                        <span>{{ __('Jobs') }}</span> </a>
                                    <ul class="collapse">
                                        @can('job-list')
                                            <li class="{{ active_menu('admin-home/jobs/all') }} @if (request()->is('admin-home/subscription/edit-subscription/*')) active @endif"><a
                                                 href="{{ route('admin.jobs.all') }}">{{ __('All Jobs') }}</a>
                                            </li>
                                        @endcan
                                        @can('job-list')
                                            <li class="{{ active_menu('admin-home/jobs/settings') }}">
                                                <a href="{{ route('admin.job.settings') }}">{{ __('Job Settings') }}</a>
                                            </li>
                                            
                                              <li class="{{ active_menu('admin-home/jobs/job-packages') }}">
                                                <a href="{{ route('admin.job.packages') }}">{{ __('Job Packages') }}</a>
                                            </li>
                                        @endcan
{{--                                            @can('service-create-setting')--}}
{{--               <li class="{{ active_menu('admin-home/services/service-create-settings') }}"><a--}}
{{--                                                            href="{{ route('admin.service.create.settings') }}">{{ __('Service Create Settings') }}</a></li>--}}
{{--                                            @endcan--}}

                                    </ul>
                                </li>
                            @endif
                        @endcan
                    @endif

                    @if(Route::has('admin.wallet.lists'))
                        @canany(['wallet-list', 'wallet-history'])
                            @if(moduleExists("Wallet"))
                                <li class="{{ active_menu('admin-home/wallet/lists') }}
                                @if (request()->is('admin-home/wallet/*')) active @endif">
                                    <a href="javascript:void(0)" aria-expanded="true"><i class="ti-wallet"></i>
                                        <span>{{ __('Wallet') }}</span>
                                    </a>
                                    <ul class="collapse">
                                        @can('wallet-list')
                                            <li class="{{ active_menu('admin-home/wallet/lists') }} @if (request()->is('admin-home/wallet/lists')) active @endif">
                                                <a href="{{ route('admin.wallet.lists') }}">{{ __('Wallet Lists') }}</a>
                                            </li>
                                        @endcan
                                        @can('wallet-history')
                                            <li class="{{ active_menu('admin-home/wallet/history/records') }} @if (request()->is('admin-home/wallet/history/records')) active @endif">
                                                <a href="{{ route('admin.wallet.history') }}">{{ __('Wallet History') }}</a>
                                            </li>
                                        @endcan
                                    </ul>
                                </li>
                            @endif
                        @endcan
                    @endif

                    {{-- ═══ Referral Program ═══ --}}
                    @can('referral-manage')
                    <li class="@if (request()->is('admin-home/general-settings/RefferalSetting*')
                                 || request()->is('admin-home/general-settings/referrals*')
                                 || request()->is('admin-home/general-settings/referral-rewards*')
                                 || request()->is('admin-home/general-settings/referral-clicks*')
                                 || request()->is('admin-home/general-settings/referrer-leaderboard*')) active @endif">
                        <a href="javascript:void(0)" aria-expanded="true"><i class="ti-gift"></i>
                            <span>{{ __('Referral') }}</span>
                        </a>
                        <ul class="collapse">
                            <li class="{{ active_menu('admin-home/general-settings/RefferalSetting') }}">
                                <a href="{{ route('admin.general.RefferalSetting') }}">{{ __('Referral Settings') }}</a>
                            </li>
                            <li class="{{ active_menu('admin-home/general-settings/referrals') }}">
                                <a href="{{ route('admin.referrals.index') }}">{{ __('All Referrals') }}</a>
                            </li>
                            <li class="{{ active_menu('admin-home/general-settings/referral-rewards') }}">
                                <a href="{{ route('admin.referrals.rewards') }}">{{ __('Rewards Ledger') }}</a>
                            </li>
                            <li class="{{ active_menu('admin-home/general-settings/referral-clicks') }}">
                                <a href="{{ route('admin.referrals.clicks') }}">{{ __('Click Analytics') }}</a>
                            </li>
                            <li class="{{ active_menu('admin-home/general-settings/referrer-leaderboard') }}">
                                <a href="{{ route('admin.referrals.leaderboard') }}">{{ __('Leaderboard') }}</a>
                            </li>
                        </ul>
                    </li>
                    @endcan

                    {{-- ═══ Huduma Champions ═══ --}}
                    @can('champions-manage')
                    <li class="@if(request()->is('admin-home/general-settings/champions*')) active @endif">
                        <a href="javascript:void(0)" aria-expanded="true"><i class="ti-cup"></i>
                            <span>{{ __('Huduma Champions') }}</span>
                        </a>
                        <ul class="collapse">
                            <li class="{{ active_menu('admin-home/general-settings/champions') }}">
                                <a href="{{ route('admin.champions.index') }}">{{ __('Seasons & Winners') }}</a>
                            </li>
                            <li class="{{ active_menu('admin-home/general-settings/champions/points') }}">
                                <a href="{{ route('admin.champions.points') }}">{{ __('Points & Rules') }}</a>
                            </li>
                            <li class="{{ active_menu('admin-home/general-settings/champions/emails') }}">
                                <a href="{{ route('admin.champions.emails') }}">{{ __('Email Alerts') }}</a>
                            </li>
                            <li class="{{ active_menu('admin-home/general-settings/champions/rewards') }}">
                                <a href="{{ route('admin.champions.rewards') }}">{{ __('Prizes & Budget') }}</a>
                            </li>
                            <li class="{{ active_menu('admin-home/general-settings/champions/missions') }}">
                                <a href="{{ route('admin.champions.missions') }}">{{ __('Missions & Bonuses') }}</a>
                            </li>
                            <li class="{{ active_menu('admin-home/general-settings/champions/manual-hp') }}">
                                <a href="{{ route('admin.champions.adjust.page') }}">{{ __('Manual HP') }}</a>
                            </li>
                            <li class="{{ active_menu('admin-home/general-settings/champions/penalties') }}">
                                <a href="{{ route('admin.champions.penalties') }}">{{ __('Penalties') }}</a>
                            </li>
                            <li class="{{ active_menu('admin-home/general-settings/champions/disqualifications') }}">
                                <a href="{{ route('admin.champions.disqualifications') }}">{{ __('Disqualifications') }}</a>
                            </li>
                            <li class="{{ active_menu('admin-home/general-settings/champions/settings') }}">
                                <a href="{{ route('admin.champions.settings.page') }}">{{ __('Program Settings') }}</a>
                            </li>
                            <li class="{{ active_menu('admin-home/general-settings/champions/analytics') }}">
                                <a href="{{ route('admin.champions.analytics') }}">{{ __('Analytics') }}</a>
                            </li>
                        </ul>
                    </li>
                    @endcan

                    {{-- ═══ Spin & Win ═══ --}}
                    @can('spin-wheel-manage')
                    <li class="{{ active_menu('admin-home/general-settings/spin-wheel') }}">
                        <a href="{{ route('admin.spin.wheel') }}"><i class="ti-target"></i>
                            <span>{{ __('Spin & Win') }}</span>
                        </a>
                    </li>
                    @endcan

                    @if(auth()->guard('admin')->user()->hasRole('Super Admin'))
                        <li class="{{ active_menu('admin-home/activity-log') }}">
                            <a href="{{ route('admin.activity.log') }}"><i class="ti-list"></i>
                                <span>{{ __('Admin Activity Log') }}</span>
                            </a>
                        </li>
                    @endif

                    @if(auth()->guard('admin')->user()->hasRole('Super Admin'))
                        <li class="{{ active_menu('admin-home/general-settings/database-update') }}">
                            <a href="{{ route('admin.database.update') }}"><i class="ti-reload"></i>
                                <span>{{ __('Database Update') }}</span>
                            </a>
                        </li>
                    @endif

                    @if (auth()->guard('admin')->user()->hasRole('Super Admin'))
                        <li
                            class="
                        {{ active_menu('admin-home/admin/new') }}
                        {{ active_menu('admin-home/admin/role') }}
                        {{ active_menu('admin-home/admin/all') }}">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-user"></i>
                                <span>{{ __('Admin Role Manage') }}</span></a>
                            <ul class="collapse">
                                <li class="{{ active_menu('admin-home/admin/all') }}"><a
                                        href="{{ route('admin.all.user') }}">{{ __('All Admin') }}</a></li>
                                <li class="{{ active_menu('admin-home/admin/new') }}"><a
                                        href="{{ route('admin.new.user') }}">{{ __('Add New Admin') }}</a></li>
                                <li class="{{ active_menu('admin-home/admin/role') }} "><a
                                        href="{{ route('admin.all.admin.role') }}">{{ __('All Admin Role') }}</a></li>
                            </ul>
                        </li>
                    @endif

                    @canany(['user-list', 'user-create', 'enterprise-manage'])
                        <li class="main_dropdown
                        @if (request()->is(['admin-home/frontend/new-user', 'admin-home/frontend/all-user', 'admin-home/frontend/all-user/role','admin-home/frontend/deactive-users','admin-home/frontend/seller-profile-view*'])) active @endif
                        ">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-user"></i>
                                <span>{{ __('Users Manage') }}</span></a>
                            <ul class="collapse">
                                @can('user-list')
                                    <li class="{{ active_menu('admin-home/frontend/all-user') }}"><a
                                            href="{{ route('admin.all.frontend.user') }}">{{ __('All Users') }}</a></li>
                                @endcan
                                @can('user-list')
                                    <li class="{{ active_menu('admin-home/frontend/deactive-users') }}">
                                        <a href="{{ route('admin.all.frontend.deactive.user') }}">{{ __('Delete/Deactive Users') }}</a>
                                    </li>
                                @endcan
                                
                                
                                @can('enterprise-manage')
                                 <li class="{{ active_menu('admin-home/enterprise/index') }}">
                                        <a href="{{ route('admin.enterprise.index') }}">{{ __('Company Manage') }}</a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endcanany

                    @canany(['blog-list', 'blog-tag-list', 'blog-create', 'blog-trashed-list',
                        'blog-detail-setting', 'blog-single-settings'])
                        <li
                            class=" {{ active_menu('admin-home/blog') }}
                            @if (request()->is(['admin-home/blog/*', 'admin-home/blog-tags'])) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-comment-alt"></i>
                                <span>{{ __('Blogs') }}</span></a>
                            <ul class="collapse">
                                @can('blog-list')
                                    <li class="{{ active_menu('admin-home/blog') }} @if (request()->is('admin-home/blog-edit/*')) active @endif"><a
                                            href="{{ route('admin.blog') }}">{{ __('All Blogs') }}</a></li>
                                @endcan
                                @can('blog-tag-list')
                                    <li class="{{ active_menu('admin-home/blog-tags') }}"><a
                                            href="{{ route('admin.blog.tags') }}">{{ __('Tags') }}</a></li>
                                @endcan

                                @can('blog-create')
                                    <li class="{{ active_menu('admin-home/blog/new') }}">
                                        <a href="{{ route('admin.blog.new') }}">{{ __('Add New Post') }}</a>
                                    </li>
                                @endcan

                                @can('blog-trashed-list')
                                    <li class="{{ active_menu('admin-home/blog/trashed') }}"><a
                                            href="{{ route('admin.blog.trashed') }}">{{ __('All Trashed Items') }}</a></li>
                                @endcan

                                @can('blog-detail-setting')
                                    <li class="{{ active_menu('admin-home/blog/blog-details-settings') }}"><a
                                        href="{{ route('admin.blog.details.settings') }}">{{ __('Blog Details Settings') }}</a></li>
                                @endcan
                            </ul>
                        </li>
                    @endcanany

                    @canany(['pages-list', 'pages-create'])
                        <li
                            class="{{ active_menu('admin-home/dynamic-page') }}
                        {{ active_menu('admin-home/dynamic-page/new') }}
                        @if (request()->is('admin-home/page-edit/*')) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-write"></i>
                                <span>{{ __('Pages') }}</span></a>
                            <ul class="collapse">
                                @can('pages-list')
                                    <li class="{{ active_menu('admin-home/dynamic-page') }} @if (request()->is('admin-home/dynamic-page/edit/*')) active @endif"><a
                                            href="{{ route('admin.page') }}">{{ __('All Pages') }}</a></li>
                                @endcan
                                @can('pages-create')
                                    <li class="{{ active_menu('admin-home/dynamic-page/new') }}"><a
                                            href="{{ route('admin.page.new') }}">{{ __('Add New Page') }}</a></li>
                                @endcan
                            </ul>
                        </li>
                    @endcanany

                    @canany(['slider-list'])
                        <li class="{{ active_menu('admin-home/category') }}
                        @if (request()->is('admin-home/slider/*')) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-mobile"></i>
                                <span>{{ __('Mobile Settings') }}</span></a>
                            <ul class="collapse">
                                @can('slider-list')
                                    <li class="{{ active_menu('admin-home/slider/add-new-slider') }} @if (request()->is('admin-home/slider/edit-slider/*')) active @endif"><a
                                         href="{{ route('admin.slider.new') }}">{{ __('Slider Settings') }}</a></li>
                                @endcan
                            </ul>
                        </li>
                    @endcan

                    @canany(['category-list', 'category-create'])
                        <li class="{{ active_menu('admin-home/category') }}
                    @if (request()->is('admin-home/category/*')) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-view-list"></i>
                                <span>{{ __('Categories') }}</span></a>
                            <ul class="collapse">
                                @can('category-list')
                                    <li class="{{ active_menu('admin-home/category') }} @if (request()->is('admin-home/category/edit/*')) active @endif"><a
                                            href="{{ route('admin.category') }}">{{ __('All Categories') }}</a></li>
                                @endcan
                                @can('category-create')
                                    <li class="{{ active_menu('admin-home/category/new') }}"><a
                                            href="{{ route('admin.category.new') }}">{{ __('Add New Category') }}</a></li>
                                @endcan
                            </ul>
                        </li>
                    @endcan

                    @canany(['subcategory-list', 'subcategory-create'])
                        <li
                            class="{{ active_menu('admin-home/subcategory') }}
                    @if (request()->is('admin-home/subcategory/*')) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-layout-cta-right"></i>
                                <span>{{ __('Sub Category') }}</span></a>
                            <ul class="collapse">
                                @can('subcategory-list')
                                    <li class="{{ active_menu('admin-home/subcategory') }} @if (request()->is('admin-home/location/edit/*')) active @endif"><a
                                            href="{{ route('admin.subcategory') }}">{{ __('All Sub Category') }}</a></li>
                                @endcan
                                @can('subcategory-create')
                                    <li class="{{ active_menu('admin-home/subcategory/new') }}"><a
                                            href="{{ route('admin.subcategory.new') }}">{{ __('Add New Subcategory') }}</a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endcan


                    @canany(['category-list', 'category-create'])
                    <!--    <li-->
                    <!--        class="{{ active_menu('admin-home/child-category') }}-->
                    <!--@if (request()->is('admin-home/child-category/*')) active @endif">-->
                    <!--        <a href="javascript:void(0)" aria-expanded="true"><i class="ti-layout-cta-right"></i>-->
                    <!--            <span>{{ __('Child Categories') }}</span></a>-->
                    <!--        <ul class="collapse">-->
                    <!--            @can('child-category-list')-->
                    <!--                <li class="{{ active_menu('admin-home/child-category') }} @if (request()->is('admin-home/location/edit/*')) active @endif"><a-->
                    <!--                        href="{{ route('admin.child.category') }}">{{ __('All Child Category') }}</a></li>-->
                    <!--            @endcan-->
                    <!--            @can('child-category-create')-->
                    <!--                <li class="{{ active_menu('admin-home/subcategory/new') }}"><a-->
                    <!--                        href="{{ route('admin.child.category.new') }}">{{ __('Add New Child Category') }}</a>-->
                    <!--                </li>-->
                    <!--            @endcan-->
                    <!--        </ul>-->
                    <!--    </li>-->
                    @endcan


                    @canany(['brand-list', 'brand-create'])
                        <li class="{{ active_menu('admin-home/brand') }}
                    @if (request()->is('admin-home/brand/*')) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-dropbox"></i>
                                <span>{{ __('Brands') }}</span></a>
                            <ul class="collapse">
                                @can('brand-list')
                                    <li class="@if (request()->is('admin-home/brand')) active @endif"><a
                                            href="{{ route('admin.brand') }}">{{ __('All Brands') }}</a>
                                    </li>
                                @endcan

                                @can('brand-create')
                                    <li class="{{ active_menu('admin-home/brand/add') }} @if (request()->is('admin-home/brand/add')) active @endif"><a
                                            href="{{ route('admin.brand.add') }}">{{ __('Add New Brand') }}</a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endcanany

                    @canany(['country-list', 'country-create'])
                        <li class="{{ active_menu('admin-home/country') }}
                    @if (request()->is('admin-home/country/*')) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-flag-alt"></i>
                                <span>{{ __('Service Country') }}</span></a>
                            <ul class="collapse">
                                @can('country-list')
                                    <li class="{{ active_menu('admin-home/city') }} @if (request()->is('admin-home/country')) active @endif"><a
                                            href="{{ route('admin.country') }}">{{ __('All Country') }}</a>
                                    </li>
                                @endcan

                                @can('country-create')
                                    <li class="{{ active_menu('admin-home/country/add') }} @if (request()->is('admin-home/country/add')) active @endif"><a
                                            href="{{ route('admin.country.add') }}">{{ __('Add New country') }}</a>
                                    </li>
                                @endcan

                                @can('country-create')
                                    <li class="{{ active_menu('admin-home/country/csv/import') }} @if (request()->is('admin-home/country/csv/import')) active @endif"><a
                                         href="{{ route('admin.import.csv.settings') }}">{{ __('Import country') }}</a>
                                    </li>
                                @endcan

                               @can('country-list')
                                    <li class="{{ active_menu('admin-home/country/settings') }} @if (request()->is('admin-home/country/settings')) active @endif"><a
                                         href="{{ route('admin.country.settings') }}">{{ __('Country Settings') }}</a>
                                    </li>
                                @endcan

                            </ul>
                        </li>
                    @endcanany

                    @canany(['city-list', 'city-create'])
                        <li class="{{ active_menu('admin-home/city') }}
                    @if (request()->is('admin-home/city/*')) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-arrow-circle-right"></i>
                                <span>{{ __('Service City') }}</span></a>
                            <ul class="collapse">
                                @can('city-list')
                                    <li class="{{ active_menu('admin-home/city') }} @if (request()->is('admin-home/city')) active @endif"><a
                                            href="{{ route('admin.city') }}">{{ __('All Cities') }}</a>
                                    </li>
                                @endcan

                                @can('city-create')
                                    <li class="{{ active_menu('admin-home/city/add') }} @if (request()->is('admin-home/city/add')) active @endif"><a
                                            href="{{ route('admin.city.add') }}">{{ __('Add New City') }}</a>
                                    </li>
                                @endcan
                                @can('city-create')
                                    <li class="{{ active_menu('admin-home/city/csv/import') }} @if (request()->is('admin-home/city/csv/import')) active @endif"><a
                                         href="{{ route('admin.import.city.csv.settings') }}">{{ __('Import City') }}</a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endcanany

                    @canany(['area-list', 'area-create'])
                        <li class="{{ active_menu('admin-home/area') }}
                            @if (request()->is('admin-home/area/*')) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-back-right"></i>
                                <span>{{ __('Service Area') }}</span></a>
                            <ul class="collapse">
                                @can('area-list')
                                    <li class="{{ active_menu('admin-home/area') }} @if (request()->is('admin-home/area')) active @endif"><a
                                            href="{{ route('admin.area') }}">{{ __('All Areas') }}</a>
                                    </li>
                                @endcan

                                @can('area-create')
                                    <li class="{{ active_menu('admin-home/area/add') }} @if (request()->is('admin-home/area/add')) active @endif"><a
                                            href="{{ route('admin.area.add') }}">{{ __('Add New Area') }}</a>
                                    </li>
                                @endcan

                                @can('area-create')
                                    <li class="{{ active_menu('admin-home/area/csv/import') }} @if (request()->is('admin-home/area/csv/import')) active @endif"><a
                                        href="{{ route('admin.import.area.csv.settings') }}">{{ __('Import Area') }}</a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endcanany

                    @can('tax-manage')
                    <li class="{{ active_menu('admin-home/country/tax/all') }}">
                        <a href="{{ route('admin.country.tax') }}" aria-expanded="true">
                            <i class="ti-dashboard"></i>
                            <span>{{ __('Tax') }}</span>
                        </a>
                    </li>
                    @endcanany

                    @canany(['admin-service-list', 'admin-service-add', 'coupon-list'])
                        <li class=" {{ active_menu('admin-home/services/admin-services') }}
                                @if (request()->is(['admin-home/services/admin-services/*',
                                                    'admin-home/services/admin-service/add-new-service',
                                                    'admin-home/services/admin-service/edit-service/*',
                                                    'admin-home/services/admin-service/add-service-attributes',
                                                    'admin-home/services/admin-service/add-service-attributes-by-id/*',
                                                    'admin-home/services/admin-service/edit-service-attributes-by-id/*',
                                                    'admin-home/services/admin-service/show-service-attributes-by-id/*',
                                                    ])) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-list-ol"></i>
                                <span>{{ __('Admin Services') }}</span></a>
                            <ul class="collapse">

                                @can('admin-service-list')
                                    <li class="{{ active_menu('admin-home/services/admin-services') }} @if (request()->is([
                                                    'admin-home/services/admin-services/*',
                                                    'admin-home/services/admin-service/edit-service/*',
                                                    'admin-home/services/admin-service/add-service-attributes',
                                                    'admin-home/services/admin-service/add-service-attributes-by-id/*',
                                                    'admin-home/services/admin-service/edit-service-attributes-by-id/*',
                                                    'admin-home/services/admin-service/show-service-attributes-by-id/*',
                                                    ])) active @endif">
                                        <a href="{{ route('admin.all.services') }}">{{ __('Admin Services') }}</a></li>
                                @endcan
                                @can('admin-service-add')
                                    <li class="{{ active_menu('admin-home/services/admin-service/add-new-service') }} @if (request()->is('admin-home/services/admin-service/add-new-service')) active @endif">
                                        <a href="{{ route('admin.add.service') }}">{{ __('Add Service') }}</a></li>
                                @endcan

                                @can('coupon-list')
                                    <li class="{{ active_menu('admin-home/services/coupons/all') }} @if (request()->is('admin-home/services/coupons/all')) active @endif">
                                        <a href="{{ route('admin.service.coupons') }}">{{ __('Service Coupons') }}</a></li>
                                @endcan

                            </ul>
                        </li>
                    @endcanany

                    @canany(['service-list', 'coupon-list', 'service-promote-manage', 'service-review-manage',
                        'service-book-setting', 'service-detail-setting', 'service-create-setting', 'order-create-setting'])
                        <li
                            class=" {{ active_menu('admin-home/services') }}
                            @if (request()->is(['admin-home/services/*','admin-home/services/service-book-settings','admin-home/services/service-details-settings','admin-home/services/service-create-settings'])) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-list-ol"></i>
                                <span>{{ __('Services') }}</span></a>
                            <ul class="collapse">
                                @can('service-list')
                                    <li class="{{ active_menu('admin-home/services') }} @if (request()->is('admin-home/services')) active @endif">
                                        <a href="{{ route('admin.services') }}">{{ __('All Services') }}</a></li>
                                @endcan
                                 
                                @can('service-promote-manage')
                                    <li class="{{ active_menu('admin-home/promotedservices') }} @if (request()->is('admin-home/promotedservices')) active @endif">
                                        <a href="{{ route('admin.promotedservices') }}">{{ __('All Feature Services') }}</a></li>
                                @endcan
                              

                                @can('coupon-list')
                                    <li class="{{ active_menu('admin-home/services/seller-service-coupons') }} @if (request()->is('admin-home/services/seller-service-coupons')) active @endif">
                                        <a href="{{ route('admin.service.all.coupon.list') }}">{{ __('Seller Service Coupons') }}</a>
                                    </li>
                                @endcan

                                @can('service-book-setting')
                                   <li class="{{ active_menu('admin-home/services/login-register-settings') }}"><a
                                    href="{{ route('admin.service.login.register.settings') }}">{{ __('Login Register Settings') }}</a></li>
                                @endcan

                                @can('service-detail-setting')
                                <li class="{{ active_menu('admin-home/services/service-details-settings') }}"><a
                                href="{{ route('admin.service.details.settings') }}">{{ __('Service Details Settings') }}</a></li>
                                @endcan
                                @can('service-create-setting')
                                     <li class="{{ active_menu('admin-home/services/service-create-settings') }}"><a
                                     href="{{ route('admin.service.create.settings') }}">{{ __('Service Create Settings') }}</a></li>
                                @endcan
                                <li class="{{ active_menu('admin-home/services/service-book-settings') }}"><a
                                                href="{{ route('admin.service.book.settings') }}">{{ __('Service Book Settings') }}</a></li>
                                @can('order-create-setting')
                                    <li class="{{ active_menu('admin-home/services/order-create-settings') }}"><a
                                      href="{{ route('admin.order.create.settings') }}">{{ __('Order Create Settings') }}</a></li>
                                @endcan

                               @can('order-create-setting')
                                    <li class="{{ active_menu('admin-home/services/load-more-category-settings') }}"><a
                                      href="{{ route('admin.service.load.more.category.settings') }}">{{ __('Load More Settings') }}</a></li>
                                @endcan

                                @can('order-create-setting')
                                    <!--service zone set -->
                                    {{--  <li class="{{ active_menu('admin-home/zone/create') }}"><a  href="{{ route('admin.service.zone') }}">{{ __('Service Zone Add') }}</a></li>--}}
                                   <li class="{{ active_menu('admin-home/services/zones-settings') }}"><a  href="{{ route('admin.service.zone.settings') }}">{{ __('Google Map Settings') }}</a></li>
                                @endcan

                            </ul>
                        </li>
                    @endcanany

                    @php
                        $all_order = App\Order::where('status', 0)->count();
                        $cancel_order = App\Order::where('status', 4)->count();
                    @endphp
                    @canany(['order-list','cancel-order-list','order-success-setting','order-request-complete','order-status','extra-orders','seller-buyer-report'])
                    <li
                        class="{{ active_menu('admin-home/orders') }}
                        @if (request()->is(['admin-home/orders','admin-home/orders/cancel-orders','admin-home/orders/order-success-settings','admin-home/orders/order-details*','admin-home/orders/order-request-complete*','admin-home/orders/decline/complete-request/history*'])) active @endif">
                        <a href="javascript:void(0)" aria-expanded="true"><i class="ti-list-ol"></i>
                            <span>{{ __('Orders') }}</span></a>
                        <ul class="collapse">
                            @can('order-list')
                            <li class="{{ active_menu('admin-home/orders') }}">
                                <a href="{{ route('admin.orders') }}">{{ __('All Orders') }}
                                    @if($all_order>=1)
                                    <span class="bage-notification"> {{ $all_order }} </span>
                                    @endif
                                </a>
                            </li>
                            @endcan
                            @can('cancel-order-list')
                            <li class="{{ active_menu('admin-home/orders/cancel-orders') }}">
                                <a href="{{ route('admin.orders.cancel') }}">{{ __('Cancelled Orders') }}
                                    @if($cancel_order>=1)
                                        <span class="bage-notification"> {{ $cancel_order }} </span>
                                    @endif
                                </a>
                            </li>
                            @endcan
                            @can('order-request-complete')
                                <li class="{{ active_menu('admin-home/orders/order-request-complete') }}">
                                    <a href="{{ route('admin.order.complete.request') }}">{{ __('Order Request Complete') }}</a>
                                </li>
                            @endcan
                                @can('order-request-complete')
                                    <li class="{{ active_menu('admin-home/orders/decline/complete-request/history') }}">
                                        <a href="{{ route('admin.orders.decline.history') }}">{{ __('Decline Complete Request') }}</a>
                                    </li>
                                @endcan
                            @can('extra-orders')
                                <li class="{{ active_menu('admin-home/orders/extra/orders') }}">
                                    <a href="{{ route('admin.extra.orders') }}"><i class="ti-list-ol"></i> {{ __('Extra Orders') }}</a>
                                </li>
                            @endcan

                            @can('order-success-setting')
                                <li class="{{ active_menu('admin-home/orders/order-success-settings') }}">
                                    <a href="{{ route('admin.order.success.settings') }}">{{ __('Order Settings') }}</a>
                                </li>
                            @endcan

                        </ul>
                    </li>
                    @endcanany
                    
                    @can('seller-buyer-report')
                        <li class="{{ active_menu('admin-home/orders/seller-buyer-report') }}">
                            <a href="{{ route('admin.order.seller.buyer.report') }}"><i class="ti-list-ol"></i> {{ __('Seller Buyer Report') }}</a>
                        </li>
                    @endcan

                    @canany(['ticket-list'])
                        <li class="{{ active_menu('admin-home/tickets') }}
                                @if (request()->is(['admin-home/tickets','admin-home/tickets/ticket-details'])) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-list-ol"></i>
                                <span>{{ __('Tickets') }}</span></a>
                            <ul class="collapse">
                                @can('ticket-list')
                                    <li class="{{ active_menu('admin-home/tickets') }}">
                                        <a href="{{ route('admin.tickets.all') }}">{{ __('All Tickets') }}
                                        </a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endcanany

                    @canany(['ride-dashboard', 'ride-rider-list', 'ride-trip-list', 'ride-settings', 'ride-package-manage'])
                        <li class="{{ active_menu('admin-home/ride') }}
                                @if (request()->is('admin-home/ride/*')) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-location-pin"></i>
                                <span>{{ __('Rides') }}</span></a>
                            <ul class="collapse">
                                @can('ride-dashboard')
                                    <li class="{{ active_menu('admin-home/ride') }}">
                                        <a href="{{ route('admin.ride.dashboard') }}" aria-expanded="true">{{ __('Overview') }}</a>
                                    </li>
                                @endcan
                                @can('ride-rider-list')
                                    <li class="{{ active_menu('admin-home/ride/riders') }}">
                                        <a href="{{ route('admin.ride.riders') }}" aria-expanded="true">{{ __('Riders') }}</a>
                                    </li>
                                @endcan
                                @can('ride-trip-list')
                                    <li class="{{ active_menu('admin-home/ride/trips') }}">
                                        <a href="{{ route('admin.ride.trips') }}" aria-expanded="true">{{ __('Trips') }}</a>
                                    </li>
                                @endcan
                                @can('ride-package-manage')
                                    <li class="{{ active_menu('admin-home/ride/packages') }}">
                                        <a href="{{ route('admin.ride.packages') }}" aria-expanded="true">{{ __('Packages') }}</a>
                                    </li>
                                @endcan
                                @can('ride-settings')
                                    <li class="{{ active_menu('admin-home/ride/settings') }}">
                                        <a href="{{ route('admin.ride.settings') }}" aria-expanded="true">{{ __('Ride Settings') }}</a>
                                    </li>
                                @endcan
                            </ul>
                        </li>
                    @endcanany

                    <li class="{{ active_menu('admin-home/notifications') }}
                            @if (request()->is(['admin-home/notifications'])) active @endif">
                        <a href="javascript:void(0)" aria-expanded="true"><i class="ti-bell"></i>
                            <span>{{ __('Notifications') }}</span></a>
                        <ul class="collapse">
                            <li class="{{ active_menu('admin-home/notifications') }}"> <a href="{{ route('admin.notifications.all') }}">{{ __('All Notification') }}</a> </li>
                        </ul>
                    </li>

                    @canany(['payout-list', 'admin-commission','amount-settings','all-seller'])
                        <li class="{{ active_menu('admin-home/area') }}
                            @if (request()->is('admin-home/seller-settings/*') || request()->is('admin-home/frontend/seller-verify/all')) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-back-right"></i>
                                <span>{{ __('Seller Settings') }}</span></a>
                            <ul class="collapse">
                                @canany(['payout-list'])
                                    <li class="{{ active_menu('admin-home/seller-settings/payout-request/all') }}">
                                        <a href="{{ route('admin.payout.request.all') }}" aria-expanded="true">{{ __('Payout Request') }}</a>
                                    </li>
                                @endcanany

                                @canany(['admin-commission'])
                                    <li class="{{ active_menu('admin-home/seller-settings/admin-commission/all') }}">
                                        <a href="{{ route('admin.commission.all') }}" aria-expanded="true"></i>{{ __('Admin Commission') }}</a>
                                    </li>
                                @endcanany

                                @canany(['amount-settings'])
                                    <li class="{{ active_menu('admin-home/seller-settings/amount-settings/all') }}">
                                        <a href="{{ route('admin.amount.settings') }}" aria-expanded="true">{{ __('Amount Settings') }}</a>
                                    </li>
                                @endcanany

                                @canany(['amount-settings'])
                                    <li class="{{ active_menu('admin-home/seller-settings/user/register/settings') }}">
                                        <a href="{{ route('admin.user.register.settings') }}" aria-expanded="true">{{ __('User Register Settings') }}</a>
                                    </li>
                                @endcanany

                                @canany(['all-seller'])
                                    <li class="{{ active_menu('admin-home/frontend/seller-verify/all') }}">
                                        <a href="{{ route('admin.frontend.seller.all') }}" aria-expanded="true">{{ __('All Seller') }}</a>
                                    </li>
                                @endcanany
                            </ul>
                        </li>
                    @endcanany

                    {{--//email template--}}
                    @can('general-settings-email-template')
                        <li class="{{ active_menu('admin-home/email-template/all') }}
                        @if(request()->is('admin-home/email-template/*')) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true">
                                <i class="ti-back-right"></i>
                                <span>{{ __('Email Template Settings') }}</span>
                            </a>
                            <ul class="collapse">
                                <li class="{{ active_menu('admin-home/email-template/all') }}">
                                    <a href="{{ route('admin.email.template.all') }}" aria-expanded="true">{{ __('Email Templates') }}</a>
                                </li>
                            </ul>
                        </li>
                    @endcan

                    @can('form-builder')
                        <li class="main_dropdown @if (request()->is('admin-home/form-builder/*')) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-write mr-2"></i>
                                {{ __('Form Builder') }}
                            </a>
                            <ul class="collapse">
                                <li class="{{ active_menu('admin-home/form-builder/all') }}">
                                    <a href="{{ route('admin.form.builder.all') }}">{{ __('All Custom Form') }}</a>
                                </li>
                            </ul>
                        </li>
                    @endcan

                    @canany(['appearance-media-image-manage', 'appearance-widget-builder',
                        'appearance-menu-list'])
                        <li
                            class="main_dropdown @if (request()->is(['admin-home/topbar-settings', 'admin-home/media-upload/page', 'admin-home/menu', 'admin-home/widgets', 'admin-home/menu-edit/*'])) active
                        @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-palette"></i>
                                <span>{{ __('Appearance Settings') }}</span></a>
                            <ul class="collapse">

                                <li class="{{ active_menu('admin-home/media-upload/page') }}">
                                    <a href="{{ route('admin.dashboard.variant') }}" aria-expanded="true">
                                        {{ __('Seller/Buyer Panel Settings') }}
                                    </a>
                                </li>

                                @can('appearance-media-image-manage')
                                    <li class="{{ active_menu('admin-home/media-upload/page') }}">
                                        <a href="{{ route('admin.upload.media.images.page') }}" aria-expanded="true">
                                            {{ __('Media Images Manage') }}
                                        </a>
                                    </li>
                                @endcan

                                @can('appearance-widget-builder')
                                    <li class="{{ active_menu('admin-home/widgets') }}"><a
                                            href="{{ route('admin.widgets') }}">{{ __('Widget Builder') }}</a></li>
                                @endcan

                                @can('appearance-menu-list')
                                    <li
                                        class="{{ active_menu('admin-home/menu') }}
                            @if (request()->is('admin-home/menu-edit/*')) active @endif">
                                        <a href="{{ route('admin.menu') }}">{{ __('Menu Manage') }}</a>
                                    </li>
                                @endcan

                            </ul>
                        </li>
                    @endcanany

                    @canany(['page-settings-404-page-manage', 'page-settings-maintain-page-manage', 'page-settings-contact-page-manage'])
                        <li class="main_dropdown
                        @if (request()->is(['admin-home/contact-page/*', 'admin-home/404-page-manage', 'admin-home/maintains-page/settings'])) active @endif ">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-panel"></i>
                                <span>{{ __('Other Page Settings') }}</span></a>
                            <ul class="collapse">

                                @can('page-settings-404-page-manage')
                                    <li class="{{ active_menu('admin-home/404-page-manage') }}">
                                        <a href="{{ route('admin.404.page.settings') }}">{{ __('404 Page Manage') }}</a>
                                    </li>
                                @endcan

                                @can('page-settings-maintain-page-manage')
                                    <li class="{{ active_menu('admin-home/maintains-page/settings') }}">
                                        <a
                                            href="{{ route('admin.maintains.page.settings') }}">{{ __('Maintain Page Manage') }}</a>
                                    </li>
                                @endcan

                            </ul>
                        </li>
                    @endcanany


                    @canany(['notice-manage'])
                        <li class="main_dropdown
                        @if (request()->is(['admin-home/notice/*'])) active @endif ">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-bell"></i>
                                <span>{{ __('Notice Settings') }}</span></a>
                            <ul class="collapse">
                                @can('notice-manage')
                                    <li class="{{ active_menu('admin-home/notice/page') }}">
                                        <a href="{{ route('admin.all.notice') }}">{{ __('All Notice') }}</a>
                                    </li>
                                @endcan

                            </ul>
                        </li>
                    @endcanany

                    @canany(['general-settings-reading-settings', 'general-settings-global-navbar-settings',
                        'general-settings-global-footer-settings', 'general-settings-site-identity',
                        'general-settings-basic-settings', 'general-settings-color-settings',
                        'general-settings-typography-settings', 'general-settings-seo-settings',
                        'general-settings-third-party-scripts', 'general-settings-email-template',
                        'general-settings-email-settings', 'general-settings-smtp-settings', 'general-settings-custom-css',
                        'general-settings-custom-js', 'general-settings-licence-settings',
                        'general-settings-cache-settings','database-maintenance','general-settings-adspace-settings',
                        'general-settings-payment-gateway-settings', 'general-settings-pusher',
                        'general-settings-otp-settings', 'gdpr-settings', 'company-settings'])
                        <li class="@if (request()->is('admin-home/general-settings/*')) active @endif">
                            <a href="javascript:void(0)" aria-expanded="true"><i class="ti-settings"></i>
                                <span>{{ __('General Settings') }}</span></a>
                            <ul class="collapse ">
                                @can('general-settings-reading-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/reading') }}"><a
                                            href="{{ route('admin.general.reading') }}">{{ __('Reading') }}</a>
                                    </li>
                                    <li class="{{ active_menu('admin-home/general-settings/coming-soon') }}"><a
                                            href="{{ route('admin.general.coming.soon') }}">{{ __('Coming Soon') }}</a>
                                    </li>
                                @endcan
                                @can('general-settings-adspace-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/adspace') }}"><a
                                            href="{{ route('admin.general.adspace') }}">{{ __('Ads Space') }}</a>
                                    </li>
                                @endcan
                                    {{-- Rafiki Rewards items moved into their own dedicated top-level menu --}}
                                @can('company-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/CompanySetting') }}"><a
                                            href="{{ route('admin.general.CompanySetting') }}">{{ __('Company Request Setting') }}</a>
                                    </li>
                                @endcan
                                @can('general-settings-global-navbar-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/global-variant-navbar') }}"><a
                                            href="{{ route('admin.general.global.variant.navbar') }}">{{ __('Navbar Global Variant') }}</a>
                                    </li>
                                @endcan

                                @can('general-settings-global-footer-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/global-variant-footer') }}"><a
                                            href="{{ route('admin.general.global.variant.footer') }}">{{ __('Footer Global Variant') }}</a>
                                    </li>
                                @endcan

                                @can('general-settings-payment-gateway-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/payment-gateway-settings') }}"><a
                                            href="{{ route('admin.general.global.payment.settings') }}">{{ __('Payment Gateway Settings') }}</a>
                                    </li>
                                @endcan

                                @can('general-settings-pusher')
                                    <li class="{{ active_menu('admin-home/general-settings/pusher-settings') }}"><a
                                         href="{{ route('admin.general.global.pusher.settings') }}">{{ __('Live Chat Settings') }}</a>
                                    </li>
                                @endcan

                                @can('general-settings-site-identity')
                                    <li class="{{ active_menu('admin-home/general-settings/site-identity') }}"><a
                                            href="{{ route('admin.general.site.identity') }}">{{ __('Site Identity') }}</a>
                                    </li>
                                @endcan

                                @can('general-settings-basic-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/basic-settings') }}"><a
                                            href="{{ route('admin.general.basic.settings') }}">{{ __('Basic Settings') }}</a>
                                    </li>
                                @endcan

                                    <!--otp -->
                                @can('general-settings-otp-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/otp-settings') }}">
                                        <a href="{{ route('admin.general.otp.settings') }}">{{ __('OTP Settings') }}</a>
                                    </li>
                                @endcan

                                @can('general-settings-color-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/color-settings') }}"><a
                                            href="{{ route('admin.general.color.settings') }}">{{ __('Color Settings') }}</a>
                                    </li>
                                @endcan

                                @can('general-settings-typography-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/typography-settings') }}"><a
                                            href="{{ route('admin.general.typography.settings') }}">{{ __('Typography Settings') }}</a>
                                    </li>
                                @endcan

                                @can('general-settings-seo-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/seo-settings') }}"><a
                                            href="{{ route('admin.general.seo.settings') }}">{{ __('SEO Settings') }}</a>
                                    </li>
                                @endcan

                                @can('general-settings-third-party-scripts')
                                    <li class="{{ active_menu('admin-home/general-settings/scripts') }}"><a
                                            href="{{ route('admin.general.scripts.settings') }}">{{ __('Third Party Scripts') }}</a>
                                    </li>
                                @endcan

                                @can('general-settings-email-template')
                                    <li class="{{ active_menu('admin-home/general-settings/email-template') }}"><a
                                            href="{{ route('admin.general.email.template') }}">{{ __('Email Template') }}</a>
                                    </li>
                                @endcan

                                @can('general-settings-email-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/email-settings') }}"><a
                                            href="{{ route('admin.general.email.settings') }}">{{ __('Email Settings') }}</a>
                                    </li>
                                @endcan

                                @can('general-settings-smtp-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/smtp-settings') }}"><a
                                            href="{{ route('admin.general.smtp.settings') }}">{{ __('SMTP Settings') }}</a>
                                    </li>
                                @endcan

                                @can('general-settings-custom-css')
                                    <li class="{{ active_menu('admin-home/general-settings/custom-css') }}"><a
                                            href="{{ route('admin.general.custom.css') }}">{{ __('Custom CSS') }}</a></li>
                                @endcan

                                 @can('general-settings-seo-settings')
                                    <li class="{{active_menu('admin-home/general-settings/sitemap-settings')}}"><a
                                                href="{{route('admin.general.sitemap.settings')}}">{{__('Sitemap Settings')}}</a>
                                    </li>
                                 @endcan

                                @can('general-settings-custom-js')
                                    <li class="{{ active_menu('admin-home/general-settings/custom-js') }}"><a
                                            href="{{ route('admin.general.custom.js') }}">{{ __('Custom JS') }}</a></li>
                                @endcan

                                @can('gdpr-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/gdpr-setting') }}"><a
                                            href="{{ route('admin.general.gdpr.settings') }}">{{ __('Gdpr Settings') }}</a>
                                   
                                </li>
                                @endcan
                                @can('general-settings-licence-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/license-setting') }}"><a
                                        href="{{ route('admin.general.license.settings') }}">{{ __('Licence Settings') }}</a>
                                    </li>
                                        <li class="{{active_menu('admin-home/general-settings/software-update-setting')}}"><a
                                                    href="{{route('admin.general.software.update.settings')}}">{{__('Check Update')}}</a>
                                        </li>
                                @endcan
                                @can('general-settings-cache-settings')
                                    <li class="{{ active_menu('admin-home/general-settings/cache-settings') }}"><a
                                            href="{{ route('admin.general.cache.settings') }}">{{ __('Cache Settings') }}</a>
                                    </li>
                                @endcan
                                @can('database-maintenance')
                                 <li class="{{active_menu('admin-home/general-settings/database-upgrade')}}"><a
                                        href="{{route('admin.general.database.upgrade')}}">{{__('Database Upgrade')}}</a>
                                  </li>
                                @endcan
                            </ul>
                        </li>
                    @endcanany

                    @can('language-list')
                        <li class="@if (request()->is('admin-home/languages/*') || request()->is('admin-home/languages')) active @endif">
                            <a href="{{ route('admin.languages') }}" aria-expanded="true"><i class="ti-signal"></i>
                                <span>{{ __('Languages') }}</span></a>
                        </li>
                    @endcan

                </ul>
            </nav>
        </div>
    </div>
</div>
