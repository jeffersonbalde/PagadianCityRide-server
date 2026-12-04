<?php

namespace App\Actions\Ride;

use App\AlertType;
use App\Events\RideStatusChanged;
use App\Models\Ride;
use App\Models\User;
use App\Notifications\Alert;
use App\RideStatus;
use Illuminate\Support\Facades\DB;

class StartRide
{
    /**
     * The passenger is on the tricycle and the trip begins. Either of the two can say so, and the other one is told.
     */
    public function handle(Ride $ride, User $startedBy): Ride
    {
        $started = DB::transaction(function () use ($ride): Ride {
            $current = Ride::lockForUpdate()->findOrFail($ride->id);
            $previous = $current->status;

            abort_unless($current->status === RideStatus::Arrived, 409, 'The tricycle has not arrived yet.');

            $current->update([
                'status' => RideStatus::InProgress,
                'started_at' => now(),
            ]);

            RideStatusChanged::dispatch($current, $previous);

            return $current;
        });

        $other = $started->passenger_id === $startedBy->id ? $started->driver : $started->passenger;
        $other?->notify(new Alert(AlertType::TripStarted, $started));

        return $started;
    }
}
