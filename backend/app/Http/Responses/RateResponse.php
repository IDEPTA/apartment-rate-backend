<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RateResponse extends JsonResource
{
    public static $wrap = null;

    /**
     * Формирует данные успешного ответа с оценкой жилья.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        $rating = $this->resource;

        return [
            'address' => $rating['address'],
            'score' => $rating['score'],
            'partial' => $rating['partial'],
            'reasons' => $rating['reasons'],
        ];
    }
}
