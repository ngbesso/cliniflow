<?php

namespace App\Features\Patient\Infrastructure\Persistence;

use Illuminate\Support\Str;

/**
 * Forme normalisée d'un nom pour la recherche : sans accents, en
 * minuscules, espaces simplifiés. « Bérubé  Hélène » → « berube helene ».
 * Stockée à part, elle rend la recherche insensible aux accents quelle
 * que soit la base de données.
 */
final class SearchName
{
    public static function of(string $lastName, string $firstName): string
    {
        return self::normalize("{$lastName} {$firstName}");
    }

    public static function normalize(string $text): string
    {
        return Str::of($text)->ascii()->lower()->squish()->toString();
    }
}
