<?php

namespace App\Http\Controllers;

use App\Http\Requests\RateRequest;
use App\Http\Responses\ErrorResource;
use App\Http\Responses\RateResponse;
use App\Modules\Rating\Services\RatingService;
use Exception;

class RatingController extends Controller
{
    /**
     * Обрабатывает запрос на оценку жилья.
     *
     * @param RateRequest $request
     * @param RatingService $service
     *
     * @return RateResponse|ErrorResource
     */
    public function rate(
        RateRequest $request,
        RatingService $service
    ): RateResponse|ErrorResource {
        try {
            $rating = $service->rate($request->validated());

            return new RateResponse($rating);
        } catch (Exception $e) {
            return new ErrorResource($e);
        }
    }
}
