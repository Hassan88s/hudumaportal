<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{

    protected $middleware = [
        \App\Http\Middleware\TrustProxies::class,
        \App\Http\Middleware\CheckForMaintenanceMode::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
    ];


    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            // \Illuminate\Session\Middleware\AuthenticateSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            //\App\Http\Middleware\Demo::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\ActivityByUser::class,
            \App\Http\Middleware\RecordChampionSignal::class,
            \App\Http\Middleware\ComingSoon::class,
            /*
             * Admin permission enforcement sits in the web group, not only on
             * the admin route group, because JobPost, LiveChat, Subscription
             * and Wallet declare their own 'admin-home/...' groups and never
             * inherited it. The middleware ignores anything that is not an
             * admin-home request, so frontend traffic is unaffected.
             */
            \App\Http\Middleware\AdminRoutePermission::class,
            /*
             * The admin audit trail. Same placement reasoning as the line
             * above: the four modules with their own admin-home groups would
             * otherwise go unlogged. Ignores anything that is not an
             * admin-home write, so nothing else pays for it.
             */
            \App\Http\Middleware\LogAdminActivity::class,
        ],
        'api' => [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            \Illuminate\Session\Middleware\StartSession::class,
            //  'throttle:60,1',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    protected $routeMiddleware = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'bindings' => \Illuminate\Routing\Middleware\SubstituteBindings::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        'capability' => \App\Http\Middleware\UserRoleCheck::class,
        'maintains_mode' => \App\Http\Middleware\MaintainsMode::class,
        'globalVariable' => \App\Http\Middleware\GlobalVariableMiddleware::class,
        'userEmailVerify' => \App\Http\Middleware\UserEmailVerify::class,
        'adminglobalVariable' => \App\Http\Middleware\AdminGlobalVariable::class,
        'setlang' => \App\Http\Middleware\SetLang::class,
//        'demo' => \App\Http\Middleware\Demo::class,
        'banned' => \App\Http\Middleware\UserBanned::class,
        'user_post' => \App\Http\Middleware\UserPostPermission::class,
        'role' => \Spatie\Permission\Middlewares\RoleMiddleware::class,
        'permission' => \Spatie\Permission\Middlewares\PermissionMiddleware::class,
        'role_or_permission' => \Spatie\Permission\Middlewares\RoleOrPermissionMiddleware::class,
        'inactiveuser' => \App\Http\Middleware\InactiveUser::class,
        'UserRoleCheck' => \App\Http\Middleware\UserRoleCheck::class,
        'BuyerCheck' => \App\Http\Middleware\BuyerCheck::class,
        'RiderCheck' => \App\Http\Middleware\RiderCheck::class,
        'RideEnabled' => \App\Http\Middleware\RideEnabled::class,
    ];

    protected $middlewarePriority = [
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \App\Http\Middleware\Authenticate::class,
        \Illuminate\Routing\Middleware\ThrottleRequests::class,
        \Illuminate\Session\Middleware\AuthenticateSession::class,
        \Illuminate\Routing\Middleware\SubstituteBindings::class,
        \Illuminate\Auth\Middleware\Authorize::class,
    ];
}
