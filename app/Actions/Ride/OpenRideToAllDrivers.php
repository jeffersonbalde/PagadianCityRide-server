<?php

namespace App\Actions\Ride;

use App\Events\RideStatusChanged;
use App\Models\Ride;
use App\Models\User;
use App\RideStatus;
use Illuminate\Support\Facades\DB;

class OpenRideToAllDrivers
{
    /**
     * A request that was held for the driver the passenger chose is now for every driver: the driver said no, did not
     * answer in time or is not free anymore, or the passenger stopped waiting. The name of the chosen driver stays on
     * the ride, so the passenger can be told, unless the passenger asked for this.
     *
     * False when there was nothing to open: a driver took the ride, it ended, or it is open already.
     */
    public function handle(Ride $ride, bool $passengerAsked = false): bool
    {
        return DB::transaction(function () use ($ride, $passengerAsked): bool {
            $current = Ride::lockForUpdate()->findOrFail($ride->id);

            if ($current->status !== RideStatus::Requested || $current->requested_driver_until === null) {
                return false;
            }

            $current->update([
                'requested_driver_id' => $passengerAsked ? null : $current->requested_driver_id,
                'requested_driver_until' => null,
            ]);

            RideStatusChanged::dispatch($current, RideStatus::Requested);

            return true;
        });
    }

    /**
     * Open every request that is held for a driver who can no longer take it.
     */
    public function forDriver(User $driver, ?int $exceptRideId = null): void
    {
        Ride::query()
            ->where('status', RideStatus::Requested)
            ->where('requested_driver_id', $driver->id)
            ->whereNotNull('requested_driver_until')
            ->when($exceptRideId !== null, fn ($query) => $query->whereKeyNot($exceptRideId))
            ->get()
            ->each(fn (Ride $ride) => $this->handle($ride));
    }
}
