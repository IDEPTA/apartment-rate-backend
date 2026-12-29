<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;

class RateResponse extends JsonResponse
{
    public static function success(array $rating): self
    {
        return new self([
            'address' => $rating['address'],
            'score' => $rating['score'],
            'partial' => $rating['partial'],
            'reasons' => $rating['reasons'],
        ]);
    }

    public static function failure(): self
    {
        return new self(['message' => 'Не удалось рассчитать оценку жилья.'], self::HTTP_INTERNAL_SERVER_ERROR);
    }
}
