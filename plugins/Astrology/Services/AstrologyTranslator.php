<?php

namespace Plugins\Astrology\Services;

class AstrologyTranslator
{
    /** @var array<string, array<string, string>> */
    protected static array $dictionaries = [];

    public static function translate(?string $term, ?string $locale = null, ?string $fallback = null): string
    {
        if ($term === null || $term === '') {
            return $fallback ?? '—';
        }

        $key = strtolower(trim($term));
        $terms = self::loadDictionary($locale);

        return $terms[$key] ?? ($fallback ?? $term);
    }

    public static function translateFormatted(?string $formatted, ?string $locale = null): string
    {
        if ($formatted === null || $formatted === '') {
            return '';
        }

        return (string) preg_replace_callback(
            '/\b(Aries|Taurus|Gemini|Cancer|Leo|Virgo|Libra|Scorpio|Sagittarius|Capricorn|Aquarius|Pisces)\b/i',
            fn (array $matches) => self::translate($matches[1], $locale),
            $formatted
        );
    }

    protected static function loadDictionary(?string $locale = null): array
    {
        $locale = str_replace('-', '_', trim((string) ($locale ?: app()->getLocale())));

        if (isset(self::$dictionaries[$locale])) {
            return self::$dictionaries[$locale];
        }

        $baseLang = explode('_', $locale)[0];
        $langDir = dirname(__DIR__) . '/lang';

        $default = str_replace('-', '_', (string) config('app.fallback_locale', 'pt_BR'));

        $candidates = array_unique([
            "{$langDir}/{$locale}/terms.php",
            "{$langDir}/{$baseLang}/terms.php",
            "{$langDir}/{$default}/terms.php"
        ]);

        foreach ($candidates as $path) {
            if (is_file($path)) {
                $loaded = require $path;
                if (is_array($loaded)) {
                    return self::$dictionaries[$locale] = $loaded;
                }
            }
        }

        return self::$dictionaries[$locale] = [];
    }
}
