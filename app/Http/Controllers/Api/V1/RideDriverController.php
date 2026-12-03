<?php

namespace App\Http\Controllers\Api\V1;

use App\DocumentType;
use App\Http\Controllers\Controller;
use App\Models\Ride;
use App\Models\User;
use App\Support\DriverFacts;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RideDriverController extends Controller
{
    /**
     * The photo of the driver, from the registration. The route is signed: only the link that the passenger of the
     * ride was given works.
     */
    public function photo(Ride $ride): StreamedResponse
    {
        $document = $ride->driver?->driverProfile?->documents()->where('type', DocumentType::Photo)->first();

        abort_if($document === null, 404);

        return Storage::response($document->path, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    /**
     * The profile of the driver of a ride, for the passenger: who is coming, what PagadianCityRide verified,
     * what other passengers said, and the contact number, as the two shared a ride.
     */
    public function show(Ride $ride): JsonResponse
    {
        Gate::authorize('viewDriver', $ride);

        $driver = DriverFacts::load(User::query())->findOrFail($ride->driver_id);

        return response()->json([
            ...DriverFacts::profile($driver),
            'phone' => $driver->phone,
            'trips_together' => DriverFacts::tripsTogether($ride->passenger_id, $driver->id),
            'photo_url' => $driver->driverProfile?->documents->contains('type', DocumentType::Photo)
                ? $ride->setRelation('driver', $driver)->driverPhotoUrl()
                : null,
        ]);
    }
}
