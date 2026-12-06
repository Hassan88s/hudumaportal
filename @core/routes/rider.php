<?php

use Illuminate\Support\Facades\Route;

/*
 * The rider area.
 *
 * Riding is opt-in rather than a user type, so this group does not use
 * BuyerCheck: any signed-in, verified user may apply. RiderCheck decides who
 * gets past the application pages, and turns the whole area off when ride
 * booking is disabled in settings.
 */
Route::group([
    'prefix'     => 'rider',
    'middleware' => ['auth', 'inactiveuser', 'userEmailVerify', 'setlang', 'globalVariable', 'RiderCheck'],
], function () {

    // Open to any signed-in user — this is how somebody becomes a rider.
    Route::match(['get', 'post'], '/apply', 'Frontend\RiderController@apply')->name('rider.apply');
    Route::get('/status', 'Frontend\RiderController@status')->name('rider.status');

    // Approved riders only, enforced by RiderCheck.
    Route::get('/dashboard', 'Frontend\RiderController@dashboard')->name('rider.dashboard');
    Route::post('/online', 'Frontend\RiderController@toggleOnline')->name('rider.online');
    Route::post('/ping', 'Frontend\RiderController@ping')->name('rider.ping');

    // A rider can check their own phone without needing a trip to be
    // running, which is the only moment the real thing can be tested.
    Route::get('/location-check', 'Frontend\RiderController@locationCheck')->name('rider.location.check');

    // Trips. The dashboard polls requests; everything else is a single step
    // the service checks against where the trip actually is.
    Route::get('/requests', 'Frontend\RiderController@requests')->name('rider.requests');
    Route::post('/requests/{id}/accept', 'Frontend\RiderController@accept')->name('rider.trip.accept');

    // Offering a price instead of taking the platform's: the rider's way of
    // putting themselves to a passenger who has asked for a ride.
    Route::post('/requests/{id}/offer', 'Frontend\RiderController@sendOffer')->name('rider.offer.send');
    Route::post('/offers/{id}/withdraw', 'Frontend\RiderController@withdrawOffer')->name('rider.offer.withdraw');
    Route::get('/trip', 'Frontend\RiderController@trip')->name('rider.trip');
    Route::get('/trip/{id}/done', 'Frontend\RiderController@tripDone')->name('rider.trip.done');
    Route::post('/trip/{id}/rate-passenger', 'Frontend\RiderController@ratePassenger')->name('rider.trip.rate.passenger');
    // Declared last: {action} would otherwise swallow 'rate-passenger'.
    Route::post('/trip/{id}/{action}', 'Frontend\RiderController@tripAction')->name('rider.trip.action');
    // Packages. Buying one is what makes a rider able to go online at all.
    Route::get('/packages', 'Frontend\RiderController@packages')->name('rider.packages');
    Route::post('/packages/{id}/buy', 'Frontend\RiderController@subscribe')->name('rider.packages.buy');
    // What the rider charges. Set alongside a package, or on its own later.
    Route::post('/pricing', 'Frontend\RiderController@savePricing')->name('rider.pricing.save');

    Route::get('/earnings', 'Frontend\RiderController@earnings')->name('rider.earnings');
    Route::get('/ratings', 'Frontend\RiderController@ratings')->name('rider.ratings');

});
