@php
    $config = [
        'endpoint'      => route('animate-chart.keyframes'),
        'mode'          => $mode,
        'baseDatetime'  => $baseDatetime,
        'timezone'      => $timezone,
        'intlLocale'    => str_replace('_', '-', app()->getLocale()),
        'orbGeneral'    => $orbGeneral,
        'orbLuminaries' => $orbLuminaries,
        'includeMinors' => $includeMinors,
        'svg'           => $svgConfig,
        'translations'  => [
            'innerPrefix' => 'Interno',
            'outerPrefix' => 'Externo',
            'exactSuffix' => 'Posição Exata',
            'planets'     => [
                'sun'        => astro_t('Sun'),
                'moon'       => astro_t('Moon'),
                'mercury'    => astro_t('Mercury'),
                'venus'      => astro_t('Venus'),
                'mars'       => astro_t('Mars'),
                'jupiter'    => astro_t('Jupiter'),
                'saturn'     => astro_t('Saturn'),
                'uranus'     => astro_t('Uranus'),
                'neptune'    => astro_t('Neptune'),
                'pluto'      => astro_t('Pluto'),
                'north_node' => astro_t('North Node'),
                'south_node' => astro_t('South Node'),
                'chiron'     => astro_t('Chiron'),
                'lilith'     => astro_t('Lilith'),
                'ascendant'  => astro_t('Ascendant'),
                'mc'         => astro_t('MC'),
                'descendant' => astro_t('Descendant'),
                'imum_coeli' => astro_t('Imum Coeli'),
            ],
            'signs'       => [
                astro_t('Aries'), astro_t('Taurus'), astro_t('Gemini'), astro_t('Cancer'),
                astro_t('Leo'), astro_t('Virgo'), astro_t('Libra'), astro_t('Scorpio'),
                astro_t('Sagittarius'), astro_t('Capricorn'), astro_t('Aquarius'), astro_t('Pisces'),
            ],
            'aspects'     => [
                'conjunction'    => astro_t('Conjunction'),
                'opposition'     => astro_t('Opposition'),
                'trine'          => astro_t('Trine'),
                'square'         => astro_t('Square'),
                'sextile'        => astro_t('Sextile'),
                'quincunx'       => astro_t('Quincunx'),
                'semisquare'     => astro_t('Semisquare'),
                'sesquiquadrate' => astro_t('Sesquiquadrate'),
                'semisextile'    => astro_t('Semisextile'),
            ],
        ],
    ];

    $baseFormatted = \Carbon\Carbon::parse($baseDatetime, $timezone)->format('d/m/Y H:i');
@endphp

@once
@push('styles')
<link rel="stylesheet" href="{{ asset('plugins/animate-chart/css/animate-chart.css') }}">
@endpush
@push('scripts')
<script src="{{ asset('plugins/animate-chart/js/animate-chart.js') }}" defer></script>
@endpush
@endonce

<div class="astro-anim-player is-locked" data-animate-chart='@json($config)'>
    <div class="astro-anim-inner" data-role="inner" inert>
        <div class="astro-anim-top">
            <div class="astro-anim-label">
                <span class="astro-anim-badge">
                    {{ $mode === 'transit' ? 'Simular Trânsitos' : 'Simular Céu' }}
                </span>
                <span class="astro-anim-current-dt" data-role="datetime">{{ $baseFormatted }}</span>
                <span class="astro-anim-offset" data-role="offset">Original</span>
            </div>

            <div class="astro-anim-controls">
                <button type="button" class="astro-anim-btn astro-anim-btn-play" data-role="play">
                    ▶ Animar
                </button>

                <label class="astro-anim-select-wrap">
                    <span>Janela:</span>
                    <select class="astro-anim-select" data-role="range">
                        <option value="12h">± 12 horas</option>
                        <option value="7d">± 7 dias</option>
                        <option value="15d" selected>± 15 dias</option>
                        <option value="90d">± 3 meses</option>
                        <option value="180d">± 6 meses</option>
                        <option value="1y">± 1 ano</option>
                        <option value="2y">± 2 anos</option>
                    </select>
                </label>

                <label class="astro-anim-select-wrap">
                    <span>Vel.:</span>
                    <select class="astro-anim-select" data-role="speed">
                        <option value="0.25">0.25x</option>
                        <option value="0.5">0.5x</option>
                        <option value="1" selected>1x</option>
                        <option value="2">2x</option>
                        <option value="4">4x</option>
                    </select>
                </label>

                <button type="button" class="astro-anim-btn" data-role="reset" disabled title="Voltar para a data e hora originais">
                    ↺ Resetar
                </button>
            </div>
        </div>

        <div class="astro-anim-slider-wrap">
            <span class="astro-anim-bound" data-role="min-label">-15d</span>
            <div class="astro-anim-range-track">
                <input type="range" class="astro-anim-range" data-role="slider" min="0" max="1000" step="1" value="500" aria-label="Linha do tempo astrológica">
                <span class="astro-anim-center-mark" title="Instante original"></span>
            </div>
            <span class="astro-anim-bound" data-role="max-label">+15d</span>
        </div>

        <div class="astro-anim-status" data-role="status" aria-live="polite"></div>
    </div>

    <div class="astro-anim-gate" data-role="gate">
        <button type="button" class="astro-anim-gate-btn" data-role="activate">
            ▶ Animar o mapa
        </button>
        <div class="astro-anim-gate-error" data-role="gate-error" aria-live="polite"></div>
    </div>
</div>
