<?php

namespace App\Http\Controllers;

use App\Http\Requests\RateRequest;
use App\Http\Responses\RateResponse;
use App\Modules\Rating\Services\RatingService;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class RatingController extends Controller
{
    public function rate(RateRequest $request, RatingService $service): RateResponse
    {
        try {
            return RateResponse::success($service->rate($request->validated()));
        } catch (ValidationException | HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return RateResponse::failure();
        }
    }
}
