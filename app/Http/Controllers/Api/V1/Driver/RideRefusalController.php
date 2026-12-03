<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Actions\Ride\OpenRideToAllDrivers;
use App\Http\Controllers\Controller;
use App\Models\Ride;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class RideRefusalController extends Controller
{
    /**
     * The chosen driver cannot take the passenger, so every driver may.
     */
    public function store(Ride $ride, OpenRideToAllDrivers $openRide): Response
    {
        Gate::authorize('refuse', $ride);

        $openRide->handle($ride);

        return response()->noContent();
    }
}
