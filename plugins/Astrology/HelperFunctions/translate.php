<?php

use Plugins\Astrology\Services\AstrologyTranslator;

if (!function_exists('astro_t')) {
    function astro_t(?string $term, ?string $locale = null, ?string $fallback = null): string
    {
        return AstrologyTranslator::translate($term, $locale, $fallback);
    }
}

if (!function_exists('astro_pos')) {
    function astro_pos(?string $formatted, ?string $locale = null): string
    {
        return AstrologyTranslator::translateFormatted($formatted, $locale);
    }
}
