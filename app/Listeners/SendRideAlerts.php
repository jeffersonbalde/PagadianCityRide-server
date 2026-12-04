<?php

namespace App\Listeners;

use App\AlertType;
use App\Events\RideStatusChanged;
use App\Models\DriverProfile;
use App\Models\Ride;
use App\Models\User;
use App\Notifications\Alert;
use App\RideStatus;
use App\Support\Distance;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/**
 * Tells the right person about each step of a ride. Nobody is told about a
 * step they did themselves. The start of the trip is told by `StartRide`,
 * which knows which of the two said so.
 */
class SendRideAlerts implements ShouldQueue
{
    public function handle(RideStatusChanged $event): void
    {
        $ride = $event->ride;

        if ($event->previous === null) {
            $this->tellAboutNewRequest($ride);

            return;
        }

        match ($event->status) {
            RideStatus::Accepted => $ride->passenger->notify(new Alert(AlertType::RideAccepted, $ride)),
            RideStatus::Arrived => $ride->passenger->notify(new Alert(AlertType::DriverArrived, $ride)),
            RideStatus::Completed => $ride->passenger->notify(new Alert(AlertType::TripCompleted, $ride)),
            RideStatus::Expired => $ride->passenger->notify(new Alert(AlertType::RideExpired, $ride)),
            RideStatus::Cancelled => $this->driverToTell($ride)?->notify(new Alert(AlertType::RideCancelled, $ride, reason: $ride->cancel_reason)),
            RideStatus::Requested => $event->previous === RideStatus::Requested
                ? $this->tellAboutOpenedRequest($ride)
                : $this->tellPassengerAboutLostDriver($ride),
            default => null,
        };
    }

    /**
     * A request held for a chosen driver is told to that driver alone, any other one to the drivers near. One that
     * was opened to all before this ran is told by the opening.
     */
    private function tellAboutNewRequest(Ride $ride): void
    {
        if ($ride->requested_driver_until !== null) {
            $ride->requestedDriver?->notify(new Alert(AlertType::RideChosen, $ride));
        } elseif ($ride->requested_driver_id === null) {
            $this->tellNearbyDrivers($ride);
        }
    }

    /**
     * The request was held for a chosen driver and is now for everyone. The passenger is told, unless they asked for
     * this themselves.
     */
    private function tellAboutOpenedRequest(Ride $ride): void
    {
        if ($ride->status !== RideStatus::Requested) {
            return;
        }

        if ($ride->requested_driver_id !== null) {
            $ride->passenger->notify(new Alert(AlertType::ChosenDriverPassed, $ride));
        }

        $this->tellNearbyDrivers($ride);
    }

    /**
     * The driver of a cancelled ride, or the chosen driver who was still being asked.
     */
    private function driverToTell(Ride $ride): ?User
    {
        return $ride->driver ?? ($ride->requested_driver_until === null ? null : $ride->requestedDriver);
    }

    /**
     * The driver gave the pickup up and the request waits again.
     */
    private function tellPassengerAboutLostDriver(Ride $ride): void
    {
        $cancellation = $ride->driverCancellations()->latest('id')->first();

        $ride->passenger->notify(new Alert(AlertType::DriverCancelled, $ride, reason: $cancellation?->reason->words($cancellation->note)));

        $this->tellNearbyDrivers($ride);
    }

    /**
     * Tell the closest drivers who are free. The ones who gave this pickup up,
     * and a chosen driver who passed, get no new alert: they see the passenger
     * on their map again.
     */
    private function tellNearbyDrivers(Ride $ride): void
    {
        $radius = config('rides.search_radius_meters');

        $drivers = DriverProfile::query()
            ->availableNear($ride->pickup_latitude, $ride->pickup_longitude, $radius)
            ->notOnARide()
            ->whereNotIn('user_id', $ride->driverCancellations()->select('driver_id'))
            ->when($ride->requested_driver_id !== null, fn ($query) => $query->where('user_id', '!=', $ride->requested_driver_id))
            ->with('user')
            ->get()
            ->map(fn (DriverProfile $profile): array => [
                'user' => $profile->user,
                'meters' => Distance::meters($ride->pickup_latitude, $ride->pickup_longitude, $profile->latitude, $profile->longitude),
            ])
            ->filter(fn (array $driver): bool => $radius === null || $driver['meters'] <= $radius)
            ->sortBy('meters')
            ->take(config('rides.notify_nearest_drivers'))
            ->pluck('user');

        if ($drivers->isNotEmpty()) {
            Notification::send($drivers, new Alert(AlertType::NewRideNearby, $ride));
        }
    }
}
