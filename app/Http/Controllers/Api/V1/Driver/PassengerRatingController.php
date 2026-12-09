<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Actions\Ride\RatePassenger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Driver\StorePassengerRatingRequest;
use App\Http\Resources\Api\V1\RideResource;
use App\Models\Ride;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class PassengerRatingController extends Controller
{
    /**
     * The driver rates the passenger after the trip.
     */
    public function store(StorePassengerRatingRequest $request, Ride $ride, RatePassenger $ratePassenger): JsonResponse
    {
        Gate::authorize('ratePassenger', $ride);

        return RideResource::make(
            $ratePassenger->handle($ride, (int) $request->validated('rating'))->loadForDisplay(),
        )->response()->setStatusCode(201);
    }
}
