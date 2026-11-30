<?php

namespace Plugins\AnimateChart\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Plugins\AnimateChart\Services\BatchEphemerisService;
use Throwable;

class AnimationKeyframeController extends Controller
{
    /**
     * Quantidade impar de passos garante que o instante original fique no centro (50%).
     */
    protected const PRESETS = [
        '12h'  => ['half_seconds' => 12 * 3600,   'steps' => 25,  'step_minutes' => 60],   // ± 12h (1h/passo)
        '7d'   => ['half_seconds' => 7 * 86400,   'steps' => 57,  'step_minutes' => 360],  // ± 7d (6h/passo)
        '15d'  => ['half_seconds' => 15 * 86400,  'steps' => 61,  'step_minutes' => 720],  // ± 15d (12h/passo)
        '90d'  => ['half_seconds' => 90 * 86400,  'steps' => 91,  'step_minutes' => 2880], // ± 3 meses (2d/passo)
        '180d' => ['half_seconds' => 180 * 86400, 'steps' => 121, 'step_minutes' => 4320], // ± 6 meses (3d/passo)
        '1y'   => ['half_seconds' => 366 * 86400, 'steps' => 245, 'step_minutes' => 4320], // ± 1 ano (3d/passo)
        '2y'   => ['half_seconds' => 730 * 86400, 'steps' => 293, 'step_minutes' => 7200], // ± 2 anos (5d/passo)
    ];

    public function keyframes(Request $request, BatchEphemerisService $batchService): JsonResponse
    {
        $validated = $request->validate([
            'base_datetime' => 'required|date',
            'timezone' => 'required|timezone',
            'range' => 'required|in:12h,7d,15d,90d,180d,1y,2y',
        ]);

        $timezone = $validated['timezone'];
        $presetKey = $validated['range'];
        $preset = self::PRESETS[$presetKey];

        $baseDt = CarbonImmutable::parse($validated['base_datetime'], $timezone);
        $startDt = $baseDt->subSeconds($preset['half_seconds']);

        $cacheKey = sprintf(
            'animate_chart_kf_%s_%s_%s',
            $presetKey,
            md5($timezone),
            $baseDt->utc()->format('Y-m-d-H-i')
        );

        try {
            $payload = Cache::remember($cacheKey, now()->addMinutes(30), function () use (
                $batchService,
                $baseDt,
                $startDt,
                $timezone,
                $preset
            ) {
                $batch = $batchService->calculateSeries([
                    'start_date'   => $startDt->format('Y-m-d'),
                    'start_time'   => $startDt->format('H:i:s'),
                    'timezone'     => $timezone,
                    'steps'        => $preset['steps'],
                    'step_minutes' => $preset['step_minutes'],
                ]);

                $frames = [];
                foreach ($batch['frames'] ?? [] as $frame) {
                    $compactPlanets = [];
                    foreach ($frame['planets'] ?? [] as $pName => $pData) {
                        if (!isset($pData['longitude'])) {
                            continue;
                        }
                        $slug = strtolower(str_replace(' ', '_', $pName));
                        $compactPlanets[$slug] = [
                            round((float) $pData['longitude'], 5),
                            round((float) ($pData['daily_speed'] ?? 0.0), 5),
                        ];
                    }

                    $frames[] = [
                        't' => (int) $frame['timestamp'],
                        'p' => $compactPlanets,
                    ];
                }

                return [
                    'timezone'        => $timezone,
                    'base_timestamp'  => $baseDt->getTimestamp(),
                    'start_timestamp' => $frames[0]['t'] ?? $startDt->getTimestamp(),
                    'end_timestamp'   => $frames[count($frames) - 1]['t'] ?? $baseDt->addSeconds($preset['half_seconds'])->getTimestamp(),
                    'step_seconds'    => (int) ($batch['step_seconds'] ?? ($preset['step_minutes'] * 60)),
                    'frames'          => $frames,
                ];
            });
        } catch (Throwable $e) {
            return response()->json([
                'error' => 'Não foi possível calcular os quadros da animação: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json($payload);
    }
}
