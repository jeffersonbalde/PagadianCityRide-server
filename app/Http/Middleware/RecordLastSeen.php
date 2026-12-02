<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remembers when a signed in person last used the app, for the "Active now" line of a chat. It is written after the
 * answer was sent, and at most once a minute for each person, so it costs the request nothing.
 */
class RecordLastSeen
{
    /**
     * How long a recorded moment stays as it is.
     */
    private const MINUTES = 1;

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $user = $request->user('sanctum');

        if ($user === null || $user->last_seen_at?->gt(now()->subMinutes(self::MINUTES))) {
            return;
        }

        User::query()->whereKey($user->getKey())->toBase()->update(['last_seen_at' => now()]);
    }
}
