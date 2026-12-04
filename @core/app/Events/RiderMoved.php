<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Where a rider is, pushed to the passenger watching for them.
 *
 * ShouldBroadcastNow, not ShouldBroadcast: queued broadcasts go through the
 * database queue, and there is no worker draining it -- jobs in that table
 * have sat there for months. A queued position would arrive whenever
 * somebody next ran a worker, which for this is the same as never. It is
 * also the right shape regardless: a position that is not sent immediately
 * is not worth sending.
 *
 * The channel is private and keyed to the trip, because a rider's live
 * position is theirs. On a public channel anyone could guess `ride.41` and
 * follow a stranger across town.
 */
class RiderMoved implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public int $rideId;
    public float $lat;
    public float $lng;

    public function __construct(int $rideId, float $lat, float $lng)
    {
        $this->rideId = $rideId;
        $this->lat    = $lat;
        $this->lng    = $lng;
    }

    public function broadcastOn()
    {
        return new PrivateChannel('ride.' . $this->rideId);
    }

    public function broadcastAs()
    {
        return 'rider.moved';
    }

    /**
     * Only the position. The rest of the trip comes from the poll, which is
     * still there: this event says "he has moved", not "here is everything".
     */
    public function broadcastWith(): array
    {
        return [
            'lat'      => $this->lat,
            'lng'      => $this->lng,
            'seen_ago' => 0,
        ];
    }
}
