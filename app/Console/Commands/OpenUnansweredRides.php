<?php

namespace App\Console\Commands;

use App\Actions\Ride\OpenRideToAllDrivers;
use App\Models\Ride;
use App\RideStatus;
use Illuminate\Console\Command;

class OpenUnansweredRides extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rides:open-unanswered';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Offer every driver the requests that the chosen driver did not answer in time.';

    public function handle(OpenRideToAllDrivers $openRide): int
    {
        $opened = 0;

        Ride::query()
            ->where('status', RideStatus::Requested)
            ->where('requested_driver_until', '<=', now())
            ->eachById(function (Ride $ride) use ($openRide, &$opened): void {
                $opened += $openRide->handle($ride) ? 1 : 0;
            });

        $this->info("{$opened} ride request(s) opened to all drivers.");

        return self::SUCCESS;
    }
}
