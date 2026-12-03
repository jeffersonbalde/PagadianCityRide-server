<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Matching
    |--------------------------------------------------------------------------
    |
    | A passenger sees every driver who is online, and a driver sees every
    | passenger who waits, however far, nearest first. To set a limit again, give
    | a number of meters (in a straight line); 0 means no limit. A driver whose
    | location is older than the number of minutes below counts as gone.
    |
    */

    'search_radius_meters' => ((int) env('RIDES_SEARCH_RADIUS_METERS', 0)) ?: null,

    'driver_location_stale_after_minutes' => (int) env('RIDES_DRIVER_LOCATION_STALE_MINUTES', 3),

    /*
    |--------------------------------------------------------------------------
    | Requests
    |--------------------------------------------------------------------------
    |
    | A request that no driver picks up within this many minutes expires, and
    | a tricycle carries at most this many people.
    |
    */

    'request_expires_after_minutes' => (int) env('RIDES_REQUEST_EXPIRES_MINUTES', 10),

    'max_passengers' => 4,

    /*
    |--------------------------------------------------------------------------
    | Chosen drivers
    |--------------------------------------------------------------------------
    |
    | A passenger can choose a driver. The request is then held for that driver
    | alone for this many seconds, and after that every driver sees it.
    |
    */

    'chosen_driver_answer_seconds' => (int) env('RIDES_CHOSEN_DRIVER_SECONDS', 90),

    /*
    |--------------------------------------------------------------------------
    | Alerts
    |--------------------------------------------------------------------------
    |
    | A new request is sent to this many of the closest free drivers, so that
    | the whole town does not get a push notification for one passenger.
    |
    */

    'notify_nearest_drivers' => (int) env('RIDES_NOTIFY_NEAREST_DRIVERS', 10),

];
