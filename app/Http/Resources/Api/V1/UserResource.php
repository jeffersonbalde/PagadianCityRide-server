<?php

namespace App\Http\Resources\Api\V1;

use App\Models\User;
use App\UserRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Load `driverProfile` before using this resource for a driver.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array. A driver also gets the status of
     * the application, which is null until the driver starts it. A passenger
     * also gets their photo and the average of the stars drivers gave them.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isPassenger = $this->role === UserRole::Passenger;
        $rating = $isPassenger ? $this->resource->passengerRating() : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified' => $this->email_verified_at !== null,
            'phone' => $this->phone,
            'phone_verified' => $this->phone_verified_at !== null,
            'role' => $this->role->value,
            'photo_url' => $this->when($isPassenger, fn (): ?string => $this->resource->photoUrl()),
            'rating_average' => $this->when($isPassenger, fn (): ?float => $rating['average']),
            'ratings_count' => $this->when($isPassenger, fn (): int => $rating['count']),
            'driver_status' => $this->when(
                $this->role === UserRole::Driver,
                fn (): ?string => $this->driverProfile?->status->value,
            ),
        ];
    }
}
