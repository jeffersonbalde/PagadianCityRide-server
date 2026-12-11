<?php

namespace App\Support;

use App\DocumentStatus;
use App\DocumentType;
use App\DriverStatus;
use App\Models\Ride;
use App\Models\User;
use App\RideStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * What a passenger may read about a driver, both while choosing one and on the profile of the driver of a ride.
 * The phone number is not part of it.
 */
class DriverFacts
{
    /**
     * The profile, the documents, the rating and the trip counts of a driver. Add it to a query of drivers.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public static function load(Builder $query): Builder
    {
        return $query->with(['driverProfile.documents'])
            ->withAvg('ridesAsDriver as rating_average', 'rating')
            ->withCount([
                'ridesAsDriver as completed_trips_count' => fn ($rides) => $rides->where('status', RideStatus::Completed),
                'ridesAsDriver as reviews_count' => fn ($rides) => $rides->whereNotNull('rating'),
            ]);
    }

    /**
     * The name, the stars and the number of the tricycle: enough for one row of a list. Use `load()` first.
     *
     * @return array{name: ?string, tricycle_number: ?string, rating_average: ?float, reviews_count: int, completed_trips_count: int}
     */
    public static function summary(User $driver): array
    {
        return [
            'name' => $driver->name,
            'tricycle_number' => $driver->driverProfile?->tricycle_number,
            'rating_average' => $driver->rating_average === null ? null : round((float) $driver->rating_average, 1),
            'reviews_count' => (int) $driver->reviews_count,
            'completed_trips_count' => (int) $driver->completed_trips_count,
        ];
    }

    /**
     * Everything on the profile page of a driver: the summary, the tricycle, what was verified and the newest
     * reviews that have words, each with only the first name of its writer. Use `load()` first.
     *
     * @return array<string, mixed>
     */
    public static function profile(User $driver): array
    {
        $profile = $driver->driverProfile;

        $reviews = $driver->ridesAsDriver()
            ->with('passenger')
            ->whereNotNull('rating')
            ->whereNotNull('review')
            ->latest('completed_at')
            ->limit(10)
            ->get();

        return [
            ...self::summary($driver),
            'plate_number' => $profile?->plate_number,
            'franchise_number' => $profile?->franchise_number,
            'verified' => $profile?->status === DriverStatus::Approved,
            // An optional document the driver does not have is left out, so it does not read as "not verified".
            'documents' => collect(DocumentType::cases())
                ->filter(fn (DocumentType $type): bool => $type->isRequired() || (bool) $profile?->documents->contains('type', $type))
                ->map(fn (DocumentType $type): array => [
                    'type' => $type->value,
                    'verified' => $profile?->documents->firstWhere('type', $type)?->status === DocumentStatus::Verified,
                ])
                ->values()
                ->all(),
            'reviews' => $reviews->map(fn (Ride $review): array => [
                'rating' => $review->rating,
                'review' => $review->review,
                'reviewer' => Str::of($review->passenger->name ?? '')->before(' ')->toString(),
                'completed_at' => $review->completed_at?->toIso8601String(),
            ])->all(),
        ];
    }

    /**
     * How many finished trips the passenger had with the driver.
     */
    public static function tripsTogether(int $passengerId, int $driverId): int
    {
        return Ride::query()
            ->where('passenger_id', $passengerId)
            ->where('driver_id', $driverId)
            ->where('status', RideStatus::Completed)
            ->count();
    }
}
