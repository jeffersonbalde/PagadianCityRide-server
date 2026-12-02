<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class PresenceController extends Controller
{
    /**
     * The app is open: it says so every half minute. The moment itself is written by the `RecordLastSeen` middleware,
     * like for every other request of a signed in person, so there is nothing more to do here.
     */
    public function store(): Response
    {
        return response()->noContent();
    }
}
