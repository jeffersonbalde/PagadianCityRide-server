<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Someone read what the other person wrote in the chat of a ride. Only the writer hears it live, so "Seen" shows under
 * their message at once.
 */
class RideMessagesRead implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public int $rideId,
        public int $writerId,
    ) {}

    /**
     * @return list<PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('App.Models.User.'.$this->writerId)];
    }

    public function broadcastAs(): string
    {
        return 'chat.read';
    }

    /**
     * @return array{ride_id: int}
     */
    public function broadcastWith(): array
    {
        return ['ride_id' => $this->rideId];
    }
}
