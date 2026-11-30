<?php

namespace Plugins\Astrology\Services\Concerns;

use Plugins\Astrology\Services\AstrologyTranslator;

trait HasAstrologyCatalog
{
    protected const SIGN_NAMES = [
        0 => 'Aries', 1 => 'Taurus', 2 => 'Gemini', 3 => 'Cancer',
        4 => 'Leo', 5 => 'Virgo', 6 => 'Libra', 7 => 'Scorpio',
        8 => 'Sagittarius', 9 => 'Capricorn', 10 => 'Aquarius', 11 => 'Pisces',
    ];

    protected const SIGN_UNICODES = [
        0 => '♈', 1 => '♉', 2 => '♊', 3 => '♋',
        4 => '♌', 5 => '♍', 6 => '♎', 7 => '♏',
        8 => '♐', 9 => '♑', 10 => '♒', 11 => '♓',
    ];

    protected const POINTS_META = [
        'Sun'        => ['glyph' => '☉', 'file' => 'sun', 'core' => true],
        'Moon'       => ['glyph' => '☽', 'file' => 'moon', 'core' => true],
        'Mercury'    => ['glyph' => '☿', 'file' => 'mercury', 'core' => true],
        'Venus'      => ['glyph' => '♀', 'file' => 'venus', 'core' => true],
        'Mars'       => ['glyph' => '♂', 'file' => 'mars', 'core' => true],
        'Jupiter'    => ['glyph' => '♃', 'file' => 'jupiter', 'core' => true],
        'Saturn'     => ['glyph' => '♄', 'file' => 'saturn', 'core' => true],
        'Uranus'     => ['glyph' => '♅', 'file' => 'uranus', 'core' => true],
        'Neptune'    => ['glyph' => '♆', 'file' => 'neptune', 'core' => true],
        'Pluto'      => ['glyph' => '♇', 'file' => 'pluto', 'core' => true],
        'North Node' => ['glyph' => '☊', 'file' => 'north_node', 'core' => false],
        'Lilith'     => ['glyph' => '⚸', 'file' => 'lilith', 'core' => false],
        'Chiron'     => ['glyph' => '⚷', 'file' => 'chiron', 'core' => false],
        'Ascendant'  => ['glyph' => 'AC', 'file' => null, 'core' => true],
        'MC'         => ['glyph' => 'MC', 'file' => null, 'core' => true],
    ];

    protected const ELEMENT_IDS = ['fire', 'earth', 'air', 'water'];
    protected const QUALITY_IDS = ['cardinal', 'fixed', 'mutable'];

    protected function getParticipatingPoints(bool $includeExtras = false, ?string $locale = null): array
    {
        $points = [];

        foreach (self::POINTS_META as $key => $meta) {
            if (! $includeExtras && ! $meta['core']) {
                continue;
            }

            $points[$key] = [
                'label' => AstrologyTranslator::translate($key, $locale),
                'glyph' => $meta['glyph'],
                'file'  => $meta['file'],
            ];
        }

        return $points;
    }

    protected function getElements(?string $locale = null): array
    {
        return array_map(function (string $id) use ($locale): array {
            $label = mb_strtoupper(AstrologyTranslator::translate($id, $locale), 'UTF-8');

            return [
                'id'    => $id,
                'label' => $label,
                'abbr'  => mb_substr($label, 0, 3, 'UTF-8'),
            ];
        }, self::ELEMENT_IDS);
    }

    protected function getQualities(?string $locale = null): array
    {
        return array_map(function (string $id) use ($locale): array {
            $label = mb_strtoupper(AstrologyTranslator::translate($id, $locale), 'UTF-8');

            return [
                'id'    => $id,
                'label' => $label,
                'abbr'  => mb_substr($label, 0, 3, 'UTF-8'),
            ];
        }, self::QUALITY_IDS);
    }
}
