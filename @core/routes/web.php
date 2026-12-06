<?php

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Frontend\AiChatController;




Route::post('/ai/chat', [AiChatController::class, 'send'])
    ->middleware(['web', 'throttle:30,1']);

// Applies pending schema + permission changes after a deploy, so nobody has to
// paste SQL into phpMyAdmin. Open only to a signed-in Super Admin, or with the
// SYSTEM_UPGRADE_KEY from .env in the URL. Anything else gets a 404.
// Rate limited because it does real work on the database.
Route::get('/system-upgrade/{key?}', 'SystemUpgradeController@run')
    ->middleware(['web', 'throttle:10,1'])
    ->where('key', '[A-Za-z0-9\-_]{8,128}')
    ->name('system.upgrade');

// Read-only companion to the upgrade URL: what this server actually does,
// behind the same guard and reporting no secrets.
Route::get('/system-check/{key?}', 'SystemCheckController@run')
    ->middleware(['web', 'throttle:10,1'])
    ->where('key', '[A-Za-z0-9\-_]{8,128}')
    ->name('system.check');

// Rafiki Rewards — public referral shortlink (/r/<code>)
// Records the click, sets 30-day attribution cookie, then redirects to /register?ref=<code>
Route::get('/r/{code}', 'Frontend\ReferralController@land')
    ->middleware(['web'])
    ->where('code', '[A-Za-z0-9\-_]{2,32}')
    ->name('referral.land');

// Rafiki Rewards — public marketing landing page (overrides the dynamic page slug).
// Explicit route beats the /{slug} catch-all below because Laravel matches in order.
Route::get('/referral', 'Frontend\ReferralController@publicLanding')
    ->middleware(['web', 'globalVariable', 'setlang'])
    ->name('referral.public');

// Rafiki Rewards — public leaderboard (Top Referrers · Cities · University League)
Route::get('/leaderboard', 'Frontend\PublicLeaderboardController@index')
    ->middleware(['web', 'globalVariable', 'setlang'])
    ->name('referral.leaderboard.public');

// Database update by secret key — no login, for deploying schema changes.
// Only works when DB_UPDATE_KEY (.env) or static_options.db_update_key is set.
// TEMPORARY: switch back to the admin-only page before go-live.
Route::middleware(['web'])->group(function () {
    Route::get('/db-update/{key}', 'DatabaseUpdateController@keyed')->name('database.update.key')->where('key', '[A-Za-z0-9]{16,64}');
    Route::post('/db-update/{key}/run', 'DatabaseUpdateController@keyedRun')->name('database.update.key.run')->where('key', '[A-Za-z0-9]{16,64}');
});

// Top 100 Sellers — public ranking by completed orders
// Hidden for now — re-enable by uncommenting (view + controller are kept).
// Route::get('/top-sellers', 'Frontend\TopSellersController@index')
//     ->middleware(['web', 'globalVariable', 'setlang'])
//     ->name('top.sellers.public');

// Huduma Champions — monthly leagues (public)
Route::middleware(['web', 'globalVariable', 'setlang'])->group(function () {
    Route::get('/champions', 'Frontend\ChampionsController@board')->name('champions.board');
    Route::get('/champions/hall-of-fame', 'Frontend\ChampionsController@hallOfFame')->name('champions.hall');
    Route::get('/champions/rules', 'Frontend\ChampionsController@rules')->name('champions.rules');
    Route::get('/champions/winners', 'Frontend\ChampionsController@winners')->name('champions.winners');
    Route::get('/champions/rewards', 'Frontend\ChampionsController@rewards')->name('champions.rewards');
});

// frontend starts
Route::group(['middleware' => ['globalVariable', 'maintains_mode','setlang']], function () {


            
                Route::middleware('auth')->post('/services/{service}/bookmark-toggle','Frontend\BookmarkController@toggle')->name('services.bookmark.toggle');
                Route::middleware('auth')->group(function () {
                    Route::get('/bookmark', 'Frontend\BookmarkController@index')
                        ->name('bookmarks');
                });
            Route::get('/challenge', 'FrontendController@FetchProjects')->name('challenges');
            Route::post('/project/vote/{id}','VoteController@vote')->name('project.vote')->middleware('auth');
            Route::get('/projects/{project}/comments', 'CommentController@fetch');
            Route::post('/projects/{project}/comments', 'CommentController@store');
            Route::post('/comments/{comment}/reply', 'CommentController@reply')->name('comments.reply');
                Route::get('challenge/{slug}', 'FrontendController@single')->name('seller.project.single');
                Route::delete('/comments/{comment}', 'CommentController@destroy')->name('comments.destroy');

       
    Route::get('/', 'FrontendController@index')->name('homepage');
    Route::get('/queue', 'FrontendController@coming_soon_queue')->name('coming.soon.queue');
    Route::get('/ticket', 'FrontendController@ticket')->name('ticket');
    Route::get('/spin-wheel', 'FrontendController@spinWheel')->name('spin.wheel');
    Route::post('/spin-wheel/spin', 'FrontendController@spinWheelSpin')->name('spin.wheel.spin');
     Route::post('language-chnage', 'FrontendController@set_language')->name('frontend.langchange');
    Route::get('/home-search', 'FrontendController@home_search')->name('frontend.home.search');
    Route::get('/home-search-two', 'FrontendController@home_search_two')->name('frontend.home.search.two');
    
    //Route::get('/privacy-policy', 'FrontendController@home_search_two')->name('frontend.home.search.two');
    Route::get('/home-search/single-page', 'FrontendController@home_search_single_page')->name('frontend.home.search.single');
    
    
    Route::get('/live', 'FrontendController@live_stream')->name('live')->middleware('auth');
    Route::get('/agora/token', 'Frontend\AgoraController@generateToken')->middleware('auth');
    Route::get('/agora/rtm-token', 'Frontend\AgoraController@generateRtmToken');
    

    //blog routes
    $blog_page_slug = getSlugFromReadingSetting('blog_page') ?? 'blog';
    Route::group(['prefix' => $blog_page_slug, 'namespace' => 'Frontend'], function () {
        Route::get('/{slug}', 'BlogController@blog_single')->name('frontend.blog.single');
        Route::post('/post-blog-comment', 'BlogController@blog_comment')->name('frontend.blog.comment');
        Route::post('/sign-in-for-blog-comment', 'BlogController@signin_for_blog_comment')->name('frontend.blog.comment.signin');
        Route::get('/category/{slug?}', 'BlogController@category_wise_blog_page')->name('frontend.blog.category');
        Route::get('/tags/{tag_name?}', 'BlogController@tags_wise_blog_page')->name('frontend.blog.tags');
    });

    //user login register forget password
    Route::match(['get', 'post'], '/register', 'Auth\RegisterController@userRegister')->name('user.register');
//    Route::match(['get', 'post'], '/email-verify', 'Auth\RegisterController@emailVerify')->name('email.verify')->middleware('auth:web');
    Route::match(['get', 'post'], '/email-verify', 'Auth\RegisterController@emailVerify')->name('email.verify');
    Route::get('/resend-verify-code-again', 'Auth\RegisterController@resendCode')->name('resend.verify.code')->middleware('auth:web');

    Route::match(['get', 'post'], '/otp-verify/{user_id?}', 'Auth\RegisterController@otpVerification')->name('otp.verification');
    Route::get('/resent-otp-code/{user_id?}', 'Auth\RegisterController@resentOtpCode')->name('user.resent.otp');
    Route::get('/resent-otp-code-login/{user_id?}', 'Auth\LoginController@resentOtpCodeLogin')->name('user.resent.otp.login');

    Route::post('/get-city-by-country', 'FrontendController@getCity')->name('user.country.city');
    Route::get('/get-city-by-country-ajax-search', 'FrontendController@getCityAjaxSearch')->name('user.country.city.ajax.search');
    Route::post('/get-area-by-city', 'FrontendController@getAarea')->name('user.city.area');
    
    Route::match(['get', 'post'], '/login', 'Auth\LoginController@userLogin')->name('user.login');

    // OTP
    Route::match(['get', 'post'], '/login-with-otp-code', 'Auth\LoginController@setPhoneNumber')->name('user.login.set.phone.number');
    Route::post('/login-with-otp', 'Auth\LoginController@loginWithOtpCode')->name('user.login.with.otp.code');

    Route::post( '/login-for-online', 'Auth\LoginController@userLoginOnline')->name('user.login.online');
    Route::match(['get', 'post'], 'user/forget-password', 'Auth\LoginController@userForgetPassword')->name('user.forget.password');

    //social login 
    Route::group(['prefix' => 'facebook'], function () {
        Route::get('callback', 'Frontend\SocialLoginController@facebook_callback')->name('facebook.callback');
        Route::get('redirect', 'Frontend\SocialLoginController@facebook_redirect')->name('login.facebook.redirect');
    });
    Route::group(['prefix' => 'google'], function () {
        Route::get('callback', 'Frontend\SocialLoginController@google_callback')->name('google.callback');
        Route::get('redirect', 'Frontend\SocialLoginController@google_redirect')->name('login.google.redirect');
    });

    
        //challenges 
   

    Route::get('/embed/{slug}', 'Frontend\ServiceListController@embed');
     
    Route::group(['prefix' => 'service-list'], function () {
        
    
        Route::get('/{slug}', 'Frontend\ServiceListController@serviceDetails')->name('service.list.details');
     
        Route::post('/loadmore/subscateogry', 'Frontend\ServiceListController@loadMoreSubCategories')->name('service.list.load.more.subcategories');
        Route::post('/loadmore/child-cateogry', 'Frontend\ServiceListController@loadMoreChildCategories')->name('service.list.load.more.child.categories');

        Route::get('book-now/{slug}', 'Frontend\ServiceListController@serviceBook')->name('service.list.book');

        Route::post('book-now/get-city-by-country', 'Frontend\ServiceListController@serviceBookGetCity')->name('service.list.book.city');
        Route::post('book-now/get-area-by-city', 'Frontend\ServiceListController@serviceBookGetArea')->name('service.list.book.area');

        Route::post('book-now/get-schedules-by-day', 'Frontend\ServiceListController@scheduleByDay')->name('service.schedule.by.day');
        Route::post('book-now/create-order', 'Frontend\ServiceListController@createOrder')->name('service.create.order');

        Route::get('book-now/coupon/coupon-apply', 'Frontend\ServiceListController@couponApply')->name('service.coupon.apply');

        Route::post('service-review-add', 'Frontend\ServiceListController@serviceReviewAdd')->name('service.review.add');
        
        Route::get('seller/all-services/{seller_id?}', 'Frontend\ServiceListController@sellerAllServices')->name('seller.service.all');
      
        //all service search
        Route::get('all-services/search-by-category', 'Frontend\ServiceListController@allSearchByCategory')->name('all.service.search.category');
        Route::get('all-services/search-by-subcategory', 'Frontend\ServiceListController@allSearchBySubcategory')->name('all.service.search.subcategory');
        Route::get('all-services/search-by-rating', 'Frontend\ServiceListController@allSearchByRating')->name('all.service.search.rating');
        Route::get('all-services/search-by-sorting', 'Frontend\ServiceListController@allSearchBySorting')->name('all.service.search.sorting');


        //seller service search
        Route::get('seller-all-services/search-by-category', 'Frontend\ServiceListController@searchByCategory')->name('service.search.category');
        Route::get('seller-all-services/search-by-subcategory', 'Frontend\ServiceListController@searchBySubcategory')->name('service.search.subcategory');
        Route::get('seller-all-services/search-by-rating', 'Frontend\ServiceListController@searchByRating')->name('service.search.rating');
        Route::get('seller-all-services/search-by-sorting', 'Frontend\ServiceListController@searchBySorting')->name('service.search.sorting');
             
        //all featured service
        Route::get('featured-service/all', 'Frontend\ServiceListController@allfeaturedService')->name('service.all.featured');
        //all popular service
        Route::get('popular-service/all', 'Frontend\ServiceListController@allPopularService')->name('service.all.popular');
        //category wise service 
        Route::get('category/{slug?}', 'Frontend\ServiceListController@categoryServices')->name('service.list.category');
        //category wise service
        Route::get('sub-category/{slug?}', 'Frontend\ServiceListController@subCategoryServices')->name('service.list.subcategory');

        Route::get('child-category/{slug?}', 'Frontend\ServiceListController@childCategoryServices')->name('service.list.child.category');

    });
        
       
    //protfolio
      Route::get('portfolio/{id}', 'Frontend\PortfolioController@singleportfolio')->name('seller.portfolio');
    //all category
    Route::get('category/all', 'Frontend\ServiceListController@allCategory')->name('all.category.subcategory');
    //all sellers
    Route::get('seller/all', 'Frontend\ServiceListController@allSellers')->name('all.sellers');
    //testersms
         // Removed: the controller method does not exist, so this route only ever threw a 500.
         // Route::get('sendtestsms/', 'Frontend\ServiceListController@testersms')->name('seller.sendtestsms');
    
    //payment status route
    Route::get('/order-success/{id}','Frontend\ServiceListController@order_payment_success')->name('frontend.order.payment.success');
    Route::get('/order-cancel/{id}','FrontendController@order_payment_cancel')->name('frontend.order.payment.cancel');
    Route::get('/order-cancel-static','Frontend\ServiceListController@order_payment_cancel_static')->name('frontend.order.payment.cancel.static');

    //order payment routes 
    Route::get('/paypal/ipn','ServicePaymentController@paypal_ipn')->name('frontend.paypal.ipn');
    Route::post('/paytm/ipn','ServicePaymentController@paytm_ipn')->name('frontend.paytm.ipn');
    Route::get('/paystack/ipn','ServicePaymentController@paystack_ipn')->name('frontend.paystack.ipn');
    Route::get('/mollie/ipn','ServicePaymentController@mollie_ipn')->name('frontend.mollie.ipn');
    Route::get('/stripe/ipn','ServicePaymentController@stripe_ipn')->name('frontend.stripe.ipn');
    Route::post('/razorpay/ipn','ServicePaymentController@razorpay_ipn')->name('frontend.razorpay.ipn');
    Route::get('/flutterwave/ipn','ServicePaymentController@flutterwave_ipn')->name('frontend.flutterwave.ipn');
    Route::get('/midtrans/ipn','ServicePaymentController@midtrans_ipn')->name('frontend.midtrans.ipn');
    Route::post('/payfast/ipn','ServicePaymentController@payfast_ipn')->name('frontend.payfast.ipn');
    Route::post('/cashfree/ipn','ServicePaymentController@cashfree_ipn')->name('frontend.cashfree.ipn');
    Route::get('/instamojo/ipn','ServicePaymentController@instamojo_ipn')->name('frontend.instamojo.ipn');
    Route::get('/marcadopago/ipn','ServicePaymentController@marcadopago_ipn')->name('frontend.marcadopago.ipn');
    Route::get('/squareup-ipn','ServicePaymentController@squareup_ipn' )->name('frontend.squareup.ipn');
    Route::post('/cinetpay-ipn', 'ServicePaymentController@cinetpay_ipn' )->name('frontend.cinetpay.ipn');
    Route::post('/paytabs-ipn','ServicePaymentController@paytabs_ipn' )->name('frontend.paytabs.ipn');
    Route::post('/billplz-ipn','ServicePaymentController@billplz_ipn' )->name('frontend.billplz.ipn');
    Route::post('/zitopay-ipn', 'ServicePaymentController@zitopay_ipn'  )->name('frontend.zitopay.ipn'); //need to exclude from csrf token varification
    Route::post('/kineticpay-ipn', 'ServicePaymentController@kineticpay_ipn'  )->name('frontend.kineticpay.ipn'); //need to exclude from csrf token varification
    
    
    
    
    


});
// frontend ends
// Route::middleware('auth')->group(function () {
//     Route::post('/services/{service}/bookmark', 'Frontend\BookmarkController@store')
//         ->name('services.bookmark');

//     Route::delete('/services/{service}/bookmark', 'Frontend\BookmarkController@destroy')
//         ->name('services.bookmark.remove');
// });


// frontend custom form builders
Route::post('submit-custom-form', 'FrontendFormController@custom_form_builder_message')->name('frontend.form.builder.custom.submit');

// admin login
Route::middleware(['setlang'])->group(function () {
    Route::get('/login/admin', 'Auth\LoginController@showAdminLoginForm')->name('admin.login');
    Route::get('/login/admin/forget-password', 'FrontendController@showAdminForgetPasswordForm')->name('admin.forget.password');
    Route::get('/login/admin/reset-password/{user}/{token}', 'FrontendController@showAdminResetPasswordForm')->name('admin.reset.password');
    Route::post('/login/admin/reset-password', 'FrontendController@AdminResetPassword')->name('admin.reset.password.change');
    Route::post('/login/admin/forget-password', 'FrontendController@sendAdminForgetPasswordMail');
    Route::get('/logout/admin', 'AdminDashboardController@adminLogout')->name('admin.logout');
    Route::post('/login/admin', 'Auth\LoginController@adminLogin');
    
    // OTP verify (Step-2)
Route::post('/login/admin/otp/verify', 'Auth\LoginController@verifyAdminOtp')->name('admin.login.otp.verify');

// OTP resend
Route::post('/login/admin/otp/resend', 'Auth\LoginController@resendAdminOtp')->name('admin.login.otp.resend');

});

// ClickPesa server-to-server webhook + shared browser-return handler
Route::match(['get','post'],'/clickpesa/webhook','ClickPesaWebhookController@handle')->name('clickpesa.webhook');
Route::match(['get','post'],'/clickpesa/return','ClickPesaWebhookController@returnFromCheckout')->name('clickpesa.return');

/*
 * Ride booking has to be registered above the catch-all below: /ride is a
 * single segment, so the dynamic page route would swallow it and answer 404
 * for a page that does not exist.
 */
require_once __DIR__ . '/ride.php';

Route::group(['middleware' => ['setlang', 'globalVariable', 'maintains_mode']], function () {
    Route::get('/{slug}', 'FrontendController@dynamic_single_page')->name('frontend.dynamic.page');
    Route::get('/{username?}', 'FrontendController@dynamic_single_page')->name('about.seller.profile');
    Route::get('/buyer-profile/{username?}', 'FrontendController@buyerProfile')->name('about.buyer.profile');
});


Route::group(['middleware'=>['auth','inactiveuser']],function(){
    // media upload routes for User
    Route::group(['namespace'=>'User'],function(){
        Route::post('/media-upload/all','MediaUploadController@all_upload_media_file')->name('web.upload.media.file.all');
        Route::post('/media-upload','MediaUploadController@upload_media_file')->name('web.upload.media.file');
        Route::post('/media-upload/alt','MediaUploadController@alt_change_upload_media_file')->name('web.upload.media.file.alt.change');
        Route::post('/media-upload/delete','MediaUploadController@delete_upload_media_file')->name('web.upload.media.file.delete');
        Route::post('/media-upload/loadmore', 'MediaUploadController@get_image_for_loadmore')->name('web.upload.media.file.loadmore');
    });

});



require_once __DIR__ . '/seller.php';
require_once __DIR__ . '/buyer.php';
require_once __DIR__ . '/rider.php';
