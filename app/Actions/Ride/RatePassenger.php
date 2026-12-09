<?php

namespace App\Actions\Ride;

use App\Models\Ride;
use App\RideStatus;
use Illuminate\Support\Facades\DB;

class RatePassenger
{
    /**
     * The driver rates the passenger once, after the trip. The passenger is not told which driver gave which stars:
     * they only see their average.
     */
    public function handle(Ride $ride, int $rating): Ride
    {
        return DB::transaction(function () use ($ride, $rating): Ride {
            $current = Ride::lockForUpdate()->findOrFail($ride->id);

            abort_unless($current->status === RideStatus::Completed, 409, 'You can rate the passenger after the trip.');
            abort_if($current->passenger_rating !== null, 409, 'You already rated this passenger.');

            $current->update([
                'passenger_rating' => $rating,
                'passenger_rated_at' => now(),
            ]);

            return $current;
        });
    }
}
