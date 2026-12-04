<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Whether the app is on the person's screen, for the "Active now" line of a chat. Only these two calls count: an app
 * in the background still asks the server for other things, and that is not a person who is there.
 */
class PresenceController extends Controller
{
    /**
     * The app is on the screen. It says so again every 25 seconds.
     */
    public function store(Request $request): Response
    {
        $request->user()->recordPresence(open: true);

        return response()->noContent();
    }

    /**
     * The person left the app or closed it: they show as offline at once, with the time they left.
     */
    public function destroy(Request $request): Response
    {
        $request->user()->recordPresence(open: false);

        return response()->noContent();
    }
}
