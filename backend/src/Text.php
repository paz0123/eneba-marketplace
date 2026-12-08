<?php
declare(strict_types=1);

namespace App;

final class Text
{
    /** "Pokémon Scarlet!" -> "pokemon scarlet". Same function used when seeding AND when searching. */
    public static function normalize(string $s): string
    {
        $s = mb_strtolower($s);
        $s = strtr($s, [
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'á' => 'a', 'à' => 'a', 'ä' => 'a', 'ö' => 'o', 'ó' => 'o',
            'ü' => 'u', 'ú' => 'u', 'í' => 'i', 'ō' => 'o', 'ū' => 'u', 'ñ' => 'n', 'ç' => 'c', '’' => "'",
        ]);
        $s = preg_replace('/[^a-z0-9 ]+/', ' ', $s) ?? $s;
        return trim(preg_replace('/\s+/', ' ', $s) ?? $s);
    }

    public static function slugify(string $s): string
    {
        return str_replace(' ', '-', self::normalize($s));
    }
}
