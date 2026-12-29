<?php

namespace App\Integrations\Valhalla;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Сервис построения маршрутов через Valhalla.
 * Calculates travel routes using Valhalla.
 */
class ValhallaService
{
    /**
     * Рассчитывает расстояние и время в пути между двумя точками.
     *
     * @param array $from
     * @param array $to
     * @param string $mode
     *
     * @return array|null
     */
    public function route(array $from, array $to, string $mode): ?array
    {
        try {
            $response = Http::acceptJson()
                ->connectTimeout(2)
                ->timeout(8)
                ->post(rtrim(config('services.valhalla.url'), '/').'/route', [
                    'locations' => [$from, $to],
                    'costing' => $mode,
                    'units' => 'kilometers',
                    'directions_type' => 'none',
                ]);
        } catch (ConnectionException) {
            return null;
        }

        $summary = $response->json('trip.summary');

        if (! $response->successful() || ! isset($summary['time'], $summary['length'])) {
            return null;
        }

        return [
            'mode' => $mode,
            'duration_seconds' => (int) round($summary['time']),
            'distance_m' => (int) round($summary['length'] * 1000),
            'shape' => $response->json('trip.legs.0.shape'),
        ];
    }
}
