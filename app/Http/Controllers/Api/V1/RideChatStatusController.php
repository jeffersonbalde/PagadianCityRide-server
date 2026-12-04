<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Ride;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RideChatStatusController extends Controller
{
    /**
     * What the top of a chat needs, like Messenger: when the other person last used the app, and which of the
     * messages of the reader they have seen.
     */
    public function show(Request $request, Ride $ride): JsonResponse
    {
        Gate::authorize('readMessages', $ride);

        $user = $request->user();
        $other = $ride->passenger_id === $user->id ? $ride->driver : $ride->passenger;

        $seen = $ride->conversation()
            ->where('sender_id', $user->id)
            ->whereNotNull('read_at')
            ->latest('id')
            ->first(['id', 'read_at']);

        return response()->json([
            'other_last_seen_at' => $other?->last_seen_at?->toIso8601String(),
            'other_active' => $other?->isActiveNow() === true,
            'seen_up_to' => $seen?->id,
            'seen_at' => $seen?->read_at?->toIso8601String(),
        ]);
    }
}
