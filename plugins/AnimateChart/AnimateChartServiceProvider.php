<?php

namespace Plugins\AnimateChart;

use App\Support\HookManager;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Plugins\Astrology\Services\ChartSvgBuilder;
use Plugins\Astrology\Services\ThemeManager;

class AnimateChartServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $routesFile = __DIR__ . '/routes.php';
        if (file_exists($routesFile)) {
            $this->loadRoutesFrom($routesFile);
        }
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/resources/views', 'animate-chart');

        if (function_exists('addFilter')) {
            addFilter('astrology_public_payload', function (array $payload, string $mode = '', ?Request $request = null): array {
                if (!in_array($mode, ['sky_now', 'transit'], true)) {
                    return $payload;
                }

                if ($mode === 'sky_now') {
                    $attrs = $payload['chart_attributes'] ?? [];
                    $date = (string) ($attrs['birth_date'] ?? '');
                    $time = substr((string) ($attrs['birth_time'] ?? '12:00'), 0, 5);

                    if ($date !== '') {
                        $payload['animation_meta'] = [
                            'base_datetime'  => "{$date} {$time}:00",
                            'timezone'       => (string) ($attrs['timezone'] ?? 'America/Sao_Paulo'),
                            'orb_general'    => (float) ($attrs['orb_general'] ?? 6.0),
                            'orb_luminaries' => (float) ($attrs['orb_luminaries'] ?? 10.0),
                            'include_minors' => !empty($attrs['include_minors']),
                        ];
                    }

                    return $payload;
                }

                // Modo transit: extrai data/hora/fuso exatos do request ou do outer_subtitle
                $tz = (string) ($request?->input('transit_timezone') ?: ($request?->input('timezone') ?: 'America/Sao_Paulo'));
                $date = (string) ($request?->input('transit_date') ?: '');
                $time = substr((string) ($request?->input('transit_time') ?: ''), 0, 5);

                if (($date === '' || $time === '') && !empty($payload['outer_subtitle'])) {
                    if (preg_match('/^(\d{2}\/\d{2}\/\d{4})\s+às\s+(\d{2}:\d{2})\s+\(([^)]+)\)/u', $payload['outer_subtitle'], $m)) {
                        $date = Carbon::createFromFormat('d/m/Y', $m[1])->format('Y-m-d');
                        $time = $m[2];
                        $tz = $m[3];
                    }
                }

                if ($date === '') {
                    $now = Carbon::now($tz);
                    $date = $now->format('Y-m-d');
                    $time = $now->format('H:i');
                } elseif ($time === '') {
                    $time = '12:00';
                }

                $payload['animation_meta'] = [
                    'base_datetime'  => "{$date} {$time}:00",
                    'timezone'       => $tz,
                    'orb_general'    => 2.5,
                    'orb_luminaries' => 4.0,
                    'include_minors' => false,
                ];

                return $payload;
            });
        }

        $hook = config('pluginSettings.AnimateChart.insertPosition', 'after');
        $hookName = "astrology.public_{$hook}_mandala";

        HookManager::register($hookName, function (array $params = []) {
            $result = $params['result'] ?? null;
            if (!is_array($result)) {
                return '';
            }

            $mode = $result['mode'] ?? '';
            if (!in_array($mode, ['sky_now', 'transit'], true)) {
                return '';
            }

            $meta = $result['animation_meta'] ?? $this->fallbackResolveMeta($result, $params['inputs'] ?? []);
            if (empty($meta['base_datetime'])) {
                return '';
            }

            $themeSlug = (string) ($result['theme'] ?? 'classic');
            $svgConfig = $mode === 'transit'
                ? $this->buildBiwheelSvgConfig($result, $themeSlug)
                : $this->buildSingleSvgConfig($result, $themeSlug);

            return view('animate-chart::public.player', [
                'mode'          => $mode,
                'baseDatetime'  => $meta['base_datetime'],
                'timezone'      => $meta['timezone'],
                'orbGeneral'    => (float) $meta['orb_general'],
                'orbLuminaries' => (float) $meta['orb_luminaries'],
                'includeMinors' => (bool) $meta['include_minors'],
                'svgConfig'     => $svgConfig,
            ])->render();
        }, 'Animate Chart');
    }

    protected function fallbackResolveMeta(array $result, array $inputs): array
    {
        $mode = $result['mode'] ?? '';

        if ($mode === 'sky_now') {
            $attrs = $result['chart_attributes'] ?? [];
            $date = (string) ($attrs['birth_date'] ?? '');
            $time = substr((string) ($attrs['birth_time'] ?? '12:00'), 0, 5);

            return [
                'base_datetime'  => $date ? "{$date} {$time}:00" : '',
                'timezone'       => (string) ($attrs['timezone'] ?? 'America/Sao_Paulo'),
                'orb_general'    => (float) ($attrs['orb_general'] ?? 6.0),
                'orb_luminaries' => (float) ($attrs['orb_luminaries'] ?? 10.0),
                'include_minors' => !empty($attrs['include_minors']),
            ];
        }

        $tz = (string) ($inputs['transit_timezone'] ?: ($inputs['timezone'] ?? 'America/Sao_Paulo'));
        $date = (string) ($inputs['transit_date'] ?? '');
        $time = substr((string) ($inputs['transit_time'] ?? ''), 0, 5);

        if (($date === '' || $time === '') && !empty($result['outer_subtitle'])) {
            if (preg_match('/^(\d{2}\/\d{2}\/\d{4})\s+às\s+(\d{2}:\d{2})\s+\(([^)]+)\)/u', $result['outer_subtitle'], $m)) {
                $date = Carbon::createFromFormat('d/m/Y', $m[1])->format('Y-m-d');
                $time = $m[2];
                $tz = $m[3];
            }
        }

        return [
            'base_datetime'  => $date ? "{$date} " . ($time ?: '12:00') . ':00' : '',
            'timezone'       => $tz,
            'orb_general'    => 2.5,
            'orb_luminaries' => 4.0,
            'include_minors' => false,
        ];
    }

    protected function buildSingleSvgConfig(array $result, string $themeSlug): array
    {
        $theme = ThemeManager::getTheme($themeSlug);
        $fonts = ChartSvgBuilder::resolveFonts($theme);

        $vbWidth = (int) ($theme['canvas']['viewBoxWidth'] ?? 1000);
        $wheelConfig = $theme['layout']['wheel'] ?? [];
        $cx = (float) ($wheelConfig['centerX'] ?? ($vbWidth / 2));
        $cy = (float) ($wheelConfig['centerY'] ?? 530);

        $angles = $result['chart_attributes']['chart_data']['angles'] ?? [];
        $ascLon = (float) ($angles['Ascendant']['longitude'] ?? 0.0);

        $baseRadius = (float) ($theme['radii']['planetsDistance'] ?? 290);
        $pHeight = (float) ($theme['dimensions']['planetHeight'] ?? 38);
        $ticksOuterR = (float) ($theme['radii']['ticksDistance'] ?? 325);
        $ticksLen = (float) ($theme['radii']['ticksLength'] ?? 8);
        $degFontSize = (float) ($theme['dimensions']['planetDegreeFontSize'] ?? 14);
        $degOffset = (float) ($theme['dimensions']['planetDegreeOffset'] ?? (($pHeight / 2) + ($degFontSize / 2) + 4));
        $degMinSpace = (float) ($theme['dimensions']['degreeMinuteSpace'] ?? 4);
        $degRadius = $baseRadius - $degOffset;
        $minRadius = $degRadius - ($degFontSize + $degMinSpace);

        return [
            'mode'              => 'single',
            'cx'                => $cx,
            'cy'                => $cy,
            'ascLon'            => $ascLon,
            'ring'              => 'single',
            'planetsDistance'   => $baseRadius,
            'ticksInnerR'       => $ticksOuterR - $ticksLen,
            'ticksOuterR'       => $ticksOuterR,
            'guideColor'        => $theme['ticks']['guideColor'] ?? '#94a3b8',
            'guideWidth'        => (float) ($theme['ticks']['guideWidth'] ?? 0.75),
            'guideDash'         => $theme['ticks']['guideDash'] ?? '2,2',
            'guideAnchorOffset' => 14.0,
            'showDegrees'       => (bool) ($theme['planets']['showDegrees'] ?? true),
            'showRetrograde'    => (bool) ($theme['planets']['showRetrograde'] ?? true),
            'labelDirection'    => 'inward',
            'degRadius'         => $degRadius,
            'minRadius'         => $minRadius,
            'rxFontSize'        => (float) ($theme['dimensions']['retrogradeFontSize'] ?? 10),
            'rxRight'           => (float) ($theme['dimensions']['retrogradeRightGap'] ?? 8),
            'rxTop'             => (float) ($theme['dimensions']['retrogradeTopGap'] ?? -10),
            'fontBody'          => html_entity_decode($fonts['body'], ENT_QUOTES | ENT_XML1, 'UTF-8'),
            'minSeparation'     => 7.5,
            'innerPoints'       => null,
            'aspects'           => [
                'showLines'      => !empty($theme['aspects']['showLines']),
                'showAngleLines' => (bool) ($theme['aspects']['showAngleLines'] ?? true),
                'showNodeLines'  => (bool) ($theme['aspects']['showNodeLines'] ?? true),
                'radius'         => (float) ($theme['radii']['aspectsInnerRadius'] ?? 144),
                'strokeWidth'    => (float) ($theme['aspects']['strokeWidth'] ?? 1.4),
                'colors'         => $theme['aspects']['colors'] ?? [],
            ],
        ];
    }

    protected function buildBiwheelSvgConfig(array $result, string $themeSlug): array
    {
        $theme = ThemeManager::getBiwheelTheme($themeSlug);
        $fonts = ChartSvgBuilder::resolveFonts($theme);

        $vbWidth = (int) ($theme['canvas']['viewBoxWidth'] ?? 1000);
        $wheelConfig = $theme['layout']['wheel'] ?? [];
        $cx = (float) ($wheelConfig['centerX'] ?? ($vbWidth / 2));
        $cy = (float) ($wheelConfig['centerY'] ?? 475);

        $innerAngles = $result['inner_angles'] ?? [];
        $innerHouses = $result['inner_houses'] ?? [];
        $ascLon = (float) ($innerAngles['Ascendant']['longitude'] ?? $innerHouses[1]['longitude'] ?? 0.0);

        $outerRing = $theme['rings']['outer'] ?? [];
        $baseRadius = (float) ($outerRing['planetsDistance'] ?? 358);
        $ticksInnerR = (float) ($outerRing['ticksInnerRadius'] ?? 301);
        $ticksOuterR = (float) ($outerRing['ticksOuterRadius'] ?? 307);
        $degFontSize = (float) ($outerRing['degreeFontSize'] ?? 12);
        $degOffset = (float) ($outerRing['degreeOffset'] ?? 22);
        $degMinSpace = (float) ($outerRing['degreeMinuteSpace'] ?? 3);
        $isOutward = ($outerRing['labelDirection'] ?? 'inward') === 'outward';
        $dir = $isOutward ? 1.0 : -1.0;
        $degRadius = $baseRadius + ($dir * $degOffset);
        $minRadius = $degRadius + ($dir * ($degFontSize + $degMinSpace));

        $innerPoints = [];
        foreach (array_merge($result['inner_planets'] ?? [], $innerAngles) as $name => $pt) {
            if (isset($pt['longitude'])) {
                $slug = strtolower(str_replace(' ', '_', $name));
                $innerPoints[$slug] = (float) $pt['longitude'];
            }
        }

        return [
            'mode'              => 'biwheel',
            'cx'                => $cx,
            'cy'                => $cy,
            'ascLon'            => $ascLon,
            'ring'              => 'outer',
            'planetsDistance'   => $baseRadius,
            'ticksInnerR'       => $ticksInnerR,
            'ticksOuterR'       => $ticksOuterR,
            'guideColor'        => $theme['ticks']['guideColor'] ?? '#94a3b8',
            'guideWidth'        => (float) ($theme['ticks']['guideWidth'] ?? 0.75),
            'guideDash'         => $theme['ticks']['guideDash'] ?? '2,2',
            'guideAnchorOffset' => (float) ($outerRing['guideAnchorOffset'] ?? ($ticksInnerR > $baseRadius ? 11.0 : -11.0)),
            'showDegrees'       => (bool) ($outerRing['showDegrees'] ?? ($theme['planets']['showDegrees'] ?? true)),
            'showRetrograde'    => (bool) ($outerRing['showRetrograde'] ?? ($theme['planets']['showRetrograde'] ?? true)),
            'labelDirection'    => $isOutward ? 'outward' : 'inward',
            'degRadius'         => $degRadius,
            'minRadius'         => $minRadius,
            'rxFontSize'        => (float) ($outerRing['retrogradeFontSize'] ?? 10),
            'rxRight'           => (float) ($outerRing['retrogradeRightGap'] ?? 8),
            'rxTop'             => (float) ($outerRing['retrogradeTopGap'] ?? -10),
            'fontBody'          => html_entity_decode($fonts['body'], ENT_QUOTES | ENT_XML1, 'UTF-8'),
            'minSeparation'     => (float) ($outerRing['minSeparationDeg'] ?? 5.5),
            'innerPoints'       => $innerPoints,
            'aspects'           => [
                'showLines'      => !empty($theme['aspects']['showLines']),
                'showAngleLines' => (bool) ($theme['aspects']['showAngleLines'] ?? false),
                'showNodeLines'  => (bool) ($theme['aspects']['showNodeLines'] ?? false),
                'radius'         => (float) ($theme['radii']['aspectsInnerRadius'] ?? 115),
                'strokeWidth'    => (float) ($theme['aspects']['strokeWidth'] ?? 1.4),
                'colors'         => $theme['aspects']['colors'] ?? [],
            ],
        ];
    }
}
