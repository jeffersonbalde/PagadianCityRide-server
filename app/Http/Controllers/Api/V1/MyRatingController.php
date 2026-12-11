<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MyRatingController extends Controller
{
    /**
     * What drivers think of the passenger who asks: the average, how many trips were rated, and how many of them got
     * each number of stars. It never says which driver or which trip.
     */
    public function show(Request $request): JsonResponse
    {
        $passenger = $request->user();
        $rating = $passenger->passengerRating();

        $totals = $passenger->ridesAsPassenger()
            ->whereNotNull('passenger_rating')
            ->selectRaw('passenger_rating, count(*) as total')
            ->groupBy('passenger_rating')
            ->pluck('total', 'passenger_rating');

        return response()->json([
            'rating_average' => $rating['average'],
            'ratings_count' => $rating['count'],
            'stars' => array_map(
                fn (int $stars): array => ['stars' => $stars, 'count' => (int) $totals->get($stars, 0)],
                [5, 4, 3, 2, 1],
            ),
        ]);
    }
}
