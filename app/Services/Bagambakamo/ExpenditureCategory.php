<?php

namespace App\Services\Bagambakamo;

use Illuminate\Support\Str;

final class ExpenditureCategory
{
    /**
     * Normalize spelling, capitalization, punctuation and known equivalent
     * category terms. Do not use fuzzy edit distance: it can merge unrelated
     * spending records. Extend the dictionary only with unambiguous synonyms.
     */
    public static function key(string $category): string
    {
        $value = Str::lower(Str::ascii(trim($category)));
        $value = preg_replace('/[^a-z0-9]+/u', '', $value) ?? '';

        $aliases = [
            'tshirts' => 'tshirt',
            'tshirt' => 'tshirt',
            'teeshirt' => 'tshirt',
            'teeshirts' => 'tshirt',
            'uniform' => 'sare',
            'uniforms' => 'sare',
            'sare' => 'sare',
            'transport' => 'usafiri',
            'transportation' => 'usafiri',
            'usafiri' => 'usafiri',
            'stationery' => 'vifaaofisi',
            'vifaaofisi' => 'vifaaofisi',
        ];

        return substr($aliases[$value] ?? $value, 0, 160);
    }
}
