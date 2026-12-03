<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Ride\OpenRideToAllDrivers;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\RideResource;
use App\Models\Ride;
use Illuminate\Support\Facades\Gate;

class RideOpeningController extends Controller
{
    /**
     * The passenger does not wait for the chosen driver anymore: every driver may take the request.
     */
    public function store(Ride $ride, OpenRideToAllDrivers $openRide): RideResource
    {
        Gate::authorize('open', $ride);

        $openRide->handle($ride, passengerAsked: true);

        return RideResource::make($ride->refresh()->loadForDisplay());
    }
}
