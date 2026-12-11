<?php

namespace App\Models;

use App\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * How long after the last word of the open app a person still counts as active. The app says it is open every
     * 25 seconds, so this forgives one that got lost.
     */
    public const ACTIVE_SECONDS = 75;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'phone',
        'role',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Only admins open the admin panel in the browser.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role === UserRole::Admin && ! $this->isBlocked();
    }

    /**
     * An admin blocked this person, so they cannot sign in.
     */
    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    /**
     * The app is on the person's screen: it said so a moment ago and has not said that it was left.
     */
    public function isActiveNow(): bool
    {
        return $this->left_app_at === null && $this->last_seen_at?->gt(now()->subSeconds(self::ACTIVE_SECONDS)) === true;
    }

    /**
     * Remember that the app is on the person's screen, or that they just left it. `updated_at` stays as it is.
     */
    public function recordPresence(bool $open): void
    {
        $moment = now();

        self::query()->whereKey($this->getKey())->toBase()->update([
            'last_seen_at' => $moment,
            'left_app_at' => $open ? null : $moment,
        ]);
    }

    /**
     * A link to the photo the person put on their account, or null without one. It works for about two hours and stays
     * the same within the hour, so the phone keeps the picture; a new photo gives a new link at once. The link has the
     * path only, as in `Ride::driverPhotoUrl()`.
     */
    public function photoUrl(): ?string
    {
        if ($this->photo_path === null) {
            return null;
        }

        return URL::temporarySignedRoute(
            'api.v1.users.photo',
            now()->startOfHour()->addHours(2),
            ['user' => $this->id, 'v' => substr(md5($this->photo_path), 0, 8)],
            absolute: false,
        );
    }

    /**
     * Load the stars that drivers gave this person as a passenger, see `passengerRating()`.
     *
     * @param  Builder<User>  $query
     */
    public function scopeWithPassengerRating(Builder $query): void
    {
        $query->withAvg('ridesAsPassenger as passenger_rating_average', 'passenger_rating')
            ->withCount(['ridesAsPassenger as passenger_ratings_count' => fn (Builder $rides) => $rides->whereNotNull('passenger_rating')]);
    }

    /**
     * What drivers think of this person as a passenger: the average of the stars, null before the first one, and how
     * many trips were rated.
     *
     * @return array{average: ?float, count: int}
     */
    public function passengerRating(): array
    {
        if (! array_key_exists('passenger_ratings_count', $this->getAttributes())) {
            $this->loadAvg('ridesAsPassenger as passenger_rating_average', 'passenger_rating')
                ->loadCount(['ridesAsPassenger as passenger_ratings_count' => fn (Builder $rides) => $rides->whereNotNull('passenger_rating')]);
        }

        $average = $this->getAttribute('passenger_rating_average');

        return [
            'average' => $average === null ? null : round((float) $average, 1),
            'count' => (int) $this->getAttribute('passenger_ratings_count'),
        ];
    }

    /**
     * What this person wrote to the admins about the app.
     *
     * @return HasMany<AppFeedback, $this>
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(AppFeedback::class);
    }

    /**
     * The admin who blocked this person.
     *
     * @return BelongsTo<User, $this>
     */
    public function blocker(): BelongsTo
    {
        return $this->belongsTo(self::class, 'blocked_by');
    }

    /**
     * The reports this person made about somebody else.
     *
     * @return HasMany<RideReport, $this>
     */
    public function reportsMade(): HasMany
    {
        return $this->hasMany(RideReport::class, 'reporter_id');
    }

    /**
     * The reports somebody else made about this person.
     *
     * @return HasMany<RideReport, $this>
     */
    public function reportsReceived(): HasMany
    {
        return $this->hasMany(RideReport::class, 'reported_user_id');
    }

    /**
     * The application of a person who wants to drive a tricycle.
     *
     * @return HasOne<DriverProfile, $this>
     */
    public function driverProfile(): HasOne
    {
        return $this->hasOne(DriverProfile::class);
    }

    /**
     * The phones that get push notifications for this person.
     *
     * @return HasMany<DeviceToken, $this>
     */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    /**
     * The people who get a text message when this person sends an emergency alert.
     *
     * @return HasMany<EmergencyContact, $this>
     */
    public function emergencyContacts(): HasMany
    {
        return $this->hasMany(EmergencyContact::class);
    }

    /**
     * The rides this person asked for as a passenger.
     *
     * @return HasMany<Ride, $this>
     */
    public function ridesAsPassenger(): HasMany
    {
        return $this->hasMany(Ride::class, 'passenger_id');
    }

    /**
     * The rides this person drove as a driver.
     *
     * @return HasMany<Ride, $this>
     */
    public function ridesAsDriver(): HasMany
    {
        return $this->hasMany(Ride::class, 'driver_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'blocked_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'left_app_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }
}
