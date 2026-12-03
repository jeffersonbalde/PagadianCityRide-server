<?php

namespace App\Http\Controllers\Api\V1;

use App\DocumentType;
use App\DriverStatus;
use App\Http\Controllers\Controller;
use App\Models\DriverProfile;
use App\Models\User;
use App\Support\Distance;
use App\Support\DriverFacts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The drivers a passenger can choose from when booking: online, free and approved. Unlike the tricycles on the home
 * map, these are shown with who drives them. Their phone numbers are not shown until they share a ride.
 */
class AvailableDriverController extends Controller
{
    /** More than anybody reads through, and enough for the whole town. */
    private const LIMIT = 30;

    /**
     * The free drivers, nearest to the pick-up point first.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:4,22'],
            'longitude' => ['required', 'numeric', 'between:116,127'],
        ]);

        $radius = config('rides.search_radius_meters');

        $nearest = DriverProfile::query()
            ->availableNear((float) $validated['latitude'], (float) $validated['longitude'], $radius)
            ->notOnARide()
            ->get()
            ->each(fn (DriverProfile $profile) => $profile->setAttribute(
                'distance_meters',
                Distance::meters((float) $validated['latitude'], (float) $validated['longitude'], $profile->latitude, $profile->longitude),
            ))
            ->filter(fn (DriverProfile $profile): bool => $radius === null || $profile->distance_meters <= $radius)
            ->sortBy('distance_meters')
            ->take(self::LIMIT)
            ->values()
            ->load('documents');

        $drivers = DriverFacts::load(User::query())->findMany($nearest->pluck('user_id'))->keyBy('id');

        return response()->json([
            'answer_seconds' => config('rides.chosen_driver_answer_seconds'),
            'drivers' => $nearest->map(fn (DriverProfile $profile): array => [
                'key' => $profile->publicKey(),
                ...DriverFacts::summary($drivers[$profile->user_id]),
                'photo_url' => $profile->publicPhotoUrl(),
                'latitude' => $profile->latitude,
                'longitude' => $profile->longitude,
                'distance_meters' => $profile->distance_meters,
            ])->all(),
        ]);
    }

    /**
     * The profile of one free driver, for a passenger who thinks of choosing them.
     */
    public function show(Request $request, string $key): JsonResponse
    {
        $profile = DriverProfile::findFreeByKey($key);

        abort_if($profile === null, 404, 'This tricycle is not free anymore.');

        $driver = DriverFacts::load(User::query())->findOrFail($profile->user_id);

        return response()->json([
            'key' => $key,
            ...DriverFacts::profile($driver),
            'trips_together' => DriverFacts::tripsTogether($request->user()->id, $driver->id),
            'photo_url' => $driver->driverProfile->publicPhotoUrl(),
            'latitude' => $profile->latitude,
            'longitude' => $profile->longitude,
        ]);
    }

    /**
     * The photo of an approved driver, from the registration. The route is signed: only a link the server gave works.
     */
    public function photo(DriverProfile $driverProfile): StreamedResponse
    {
        abort_unless($driverProfile->status === DriverStatus::Approved, 404);

        $document = $driverProfile->documents()->where('type', DocumentType::Photo)->first();

        abort_if($document === null, 404);

        return Storage::response($document->path, null, ['Cache-Control' => 'private, max-age=3600']);
    }
}
