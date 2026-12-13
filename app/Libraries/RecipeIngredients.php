<?php

namespace App\Libraries;

final class RecipeIngredients
{
    private const NON_FOOD = '/^(?:baterai|deterjen|garam industri|kantong plastik|kapur barus|korek api|lampu|lilin|obat nyamuk|pasta gigi|pembalut|pembersih|pewangi|popok|sabun|shampo|shampoo|sikat gigi|tali rafia|tisu)\b/u';

    public static function normalize(string $name): string
    {
        $name = trim(mb_strtolower(preg_replace('/\s+/u', ' ', $name)));
        $name = preg_replace('/^(?:\d+\s+)?(?:bungkus|pak|pack|botol|kaleng|sachet)\s+/', '', $name);
        if (preg_match(self::NON_FOOD, $name)) {
            return '';
        }

        // Lepaskan kemasan dan takaran, pertahankan nama majemuk seperti minyak wijen.
        $name = preg_replace('/\s*\((?:isi \d+|pack|dus|biji|butir|ikat|lembar|roll|kg|tongkol|frozen|renceng)\)$/', '', $name);
        $name = preg_replace('/\b\d+(?:[.,]\d+)?\s*(?:kg|gr?|gram|ml|l|liter|bungkus|butir)\b/', '', $name);
        $name = preg_replace('/\b(?:segar|kiloan|eceran|pack|botol|sachet|pouch|ikat|kaleng)\b/', '', $name);
        $name = trim(preg_replace('/\s+/', ' ', $name));

        return match ($name) {
            'garam dapur', 'garam halus', 'garam beryodium' => 'garam',
            'telur ayam' => 'telur',
            'udang sedang', 'udang kupas', 'udang ukuran sedang' => 'udang',
            'bawang putih sedang' => 'bawang putih',
            'tomat merah' => 'tomat',
            'cabai keriting merah', 'cabai merah besar', 'cabai rawit merah', 'cabai rawit hijau', 'cabe' => 'cabai',
            'daging ayam broiler', 'filet dada ayam' => 'ayam',
            'mie instan goreng' => 'mie instan',
            'tempe kedelai daun', 'tempe kedelai plastik' => 'tempe',
            'tahu putih', 'tahu kuning' => 'tahu',
            'beras ramos' => 'beras',
            'pete' => 'petai',
            'merica bubuk' => 'merica',
            default => $name,
        };
    }

    public static function fromProducts(array $products): array
    {
        $ingredients = [];
        foreach ($products as $name) {
            if (!is_string($name) || mb_strlen($name) > 150) {
                continue;
            }
            $ingredient = self::normalize($name);
            if ($ingredient !== '') {
                $ingredients[$ingredient] = $ingredient;
            }
        }

        return array_values($ingredients);
    }
}
