<?php

namespace Plugins\AnimateChart\Services;

use Exception;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class BatchEphemerisService
{
    public function calculateSeries(array $params): array
    {
        $payload = [
            'mode'         => 'batch',
            'start_date'   => $params['start_date'],
            'start_time'   => $params['start_time'] ?? '12:00:00',
            'timezone'     => $params['timezone'] ?? 'America/Sao_Paulo',
            'steps'        => (int) ($params['steps'] ?? 31),
            'step_minutes' => $params['step_minutes'] ?? null,
            'step_seconds' => $params['step_seconds'] ?? null,
            'step_days'    => $params['step_days'] ?? null,
            'planets'      => 'all',
            'aspects'      => false,
            'compact'      => true,
        ];

        $endpoint = config('pluginSettings.Astrology.apiEndpoint')
            ?: config('services.swetest.url')
            ?: env('SWETEST_REMOTE_URL');

        $token = config('pluginSettings.Astrology.apiToken')
            ?: config('services.swetest.token')
            ?: env('SWETEST_API_TOKEN');

        $batchData = empty($endpoint)
            ? $this->callLocalSwetest($payload)
            : $this->requestRemoteEndpoint($endpoint, $token, $payload);

        if (!empty($batchData['frames']) && is_array($batchData['frames'])) {
            foreach ($batchData['frames'] as &$frame) {
                if (isset($frame['planets']) && is_array($frame['planets'])) {
                    $frame['planets'] = $this->normalizeBatchPlanets($frame['planets']);
                }
            }
            unset($frame);
        }

        return $batchData;
    }

    protected function requestRemoteEndpoint(string $endpoint, ?string $token, array $payload): array
    {
        try {
            $request = Http::timeout(20);

            if (!empty($token)) {
                $request->withToken($token);
            }

            $response = $request->post($endpoint, $payload);
        } catch (ConnectionException $e) {
            throw new Exception('Falha de conexão com o serviço remoto de efemérides: ' . $e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            $errorMessage = $response->json('error') ?? 'Erro HTTP ' . $response->status() . ' retornado pelo serviço remoto.';
            throw new Exception($errorMessage);
        }

        $data = $response->json();
        if (!is_array($data) || empty($data['frames'])) {
            throw new Exception('A resposta do serviço de efemérides não contém a estrutura esperada (frames).');
        }

        return $data;
    }

    protected function callLocalSwetest(array $payload): array
    {
        $serviceClass = \Plugins\Swetest\Services\SwissChartService::class;

        if (!class_exists($serviceClass) || !method_exists($serviceClass, 'calcBatch')) {
            throw new Exception('Endpoint remoto não configurado e o Swetest local não possui o método calcBatch().');
        }

        return $serviceClass::calcBatch($payload);
    }

    protected function normalizeBatchPlanets(array $planets): array
    {
        $nodeKey = null;
        foreach (['North Node', 'True Node', 'mean Node'] as $candidate) {
            if (isset($planets[$candidate])) {
                $nodeKey = $candidate;
                break;
            }
        }

        if ($nodeKey) {
            $northNode = $planets[$nodeKey];
            $planets['North Node'] = $northNode;
            unset($planets['True Node'], $planets['mean Node']);

            if (!isset($planets['South Node']) && isset($northNode['longitude'])) {
                $southLon = fmod(fmod((float) $northNode['longitude'] + 180.0, 360.0) + 360.0, 360.0);
                $planets['South Node'] = [
                    'longitude'     => round($southLon, 6),
                    'daily_speed'   => $northNode['daily_speed'] ?? 0.0,
                    'is_retrograde' => $northNode['is_retrograde'] ?? true,
                ];
            }
        }

        return $planets;
    }
}
