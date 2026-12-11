<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreFeedbackRequest;
use Illuminate\Http\JsonResponse;

class FeedbackController extends Controller
{
    /**
     * Keep what a person wrote about the app, for the admins to read.
     */
    public function store(StoreFeedbackRequest $request): JsonResponse
    {
        $request->user()->feedback()->create($request->validated());

        return response()->json(['message' => 'Thank you for your feedback.'], 201);
    }
}
