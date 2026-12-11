<?php

namespace App\Models;

use App\DocumentType;
use App\DriverStatus;
use App\Support\Distance;
use Database\Factories\DriverProfileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;

class DriverProfile extends Model
{
    /** @use HasFactory<DriverProfileFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tricycle_number',
        'plate_number',
        'franchise_number',
        'status',
        'is_online',
        'latitude',
        'longitude',
        'located_at',
        'rejection_reason',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DriverStatus::class,
            'is_online' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'located_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @return HasMany<DriverDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(DriverDocument::class);
    }

    /**
     * Approved drivers who are online and have a recent location. With a limit,
     * only those inside the square around the point: measure the exact distance
     * afterwards.
     *
     * @param  Builder<DriverProfile>  $query
     */
    public function scopeAvailableNear(Builder $query, float $latitude, float $longitude, ?int $radiusMeters): void
    {
        $query->where('status', DriverStatus::Approved)
            ->where('is_online', true)
            ->where('located_at', '>=', now()->subMinutes(config('rides.driver_location_stale_after_minutes')))
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when($radiusMeters !== null, function (Builder $query) use ($latitude, $longitude, $radiusMeters): void {
                $box = Distance::boundingBox($latitude, $longitude, $radiusMeters);

                $query->whereBetween('latitude', [$box['minLatitude'], $box['maxLatitude']])
                    ->whereBetween('longitude', [$box['minLongitude'], $box['maxLongitude']]);
            });
    }

    /**
     * Drivers who have no ride going on.
     *
     * @param  Builder<DriverProfile>  $query
     */
    public function scopeNotOnARide(Builder $query): void
    {
        $query->whereNotIn('user_id', Ride::query()->active()->whereNotNull('driver_id')->select('driver_id'));
    }

    /**
     * A name for a tricycle that says nothing about who drives it, so the app can
     * tell the same tricycle from one answer to the next. It is a new one every
     * day, so a tricycle on the map cannot be followed from day to day.
     */
    public function publicKey(): string
    {
        return substr(hash_hmac('sha256', $this->id.'|'.now()->toDateString(), config('app.key')), 0, 16);
    }

    /**
     * The driver who is online and free under this name of today, or null.
     */
    public static function findFreeByKey(string $key): ?self
    {
        return static::query()
            ->availableNear(0, 0, null)
            ->notOnARide()
            ->get()
            ->first(fn (self $profile): bool => hash_equals($profile->publicKey(), $key));
    }

    /**
     * A link to the photo of the driver for a passenger who is choosing a driver. Like `Ride::driverPhotoUrl()` it is
     * signed, works for about two hours and has the path only. Load `documents` first.
     */
    public function publicPhotoUrl(): ?string
    {
        if (! $this->documents->contains('type', DocumentType::Photo)) {
            return null;
        }

        return URL::temporarySignedRoute('api.v1.drivers.photo', now()->startOfHour()->addHours(2), ['driverProfile' => $this->id], absolute: false);
    }

    /**
     * The required document types that were not uploaded yet.
     *
     * @return list<DocumentType>
     */
    public function missingDocumentTypes(): array
    {
        $uploaded = $this->documents->pluck('type')->all();

        return array_values(array_filter(
            DocumentType::required(),
            fn (DocumentType $type): bool => ! in_array($type, $uploaded, true),
        ));
    }
}
