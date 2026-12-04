<?php
use Illuminate\Support\Facades\Broadcast;
/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('chat-message.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

/*
 * A running trip, for following the rider on the map.
 *
 * Both sides of the trip may listen and nobody else: a live position is
 * not something a passing stranger gets to subscribe to. A finished trip
 * stops authorising, so the channel goes quiet with the trip.
 */
Broadcast::channel('ride.{rideId}', function ($user, $rideId) {
    $ride = \App\Ride::find($rideId);

    if (! $ride || ! in_array((int) $ride->status, \App\Ride::LIVE, true)) {
        return false;
    }

    if ((int) $ride->passenger_id === (int) $user->id) {
        return true;
    }

    return $ride->rider && (int) $ride->rider->user_id === (int) $user->id;
});
