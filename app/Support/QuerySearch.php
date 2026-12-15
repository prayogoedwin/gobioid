<?php

namespace App\Support;

final class QuerySearch
{
    public static function like(string $term): ?string
    {
        $term = trim($term);

        if ($term === '') {
            return null;
        }

        return '%'.addcslashes($term, '%_\\').'%';
    }

    public static function perPage(int $value = 25): int
    {
        return min(50, max(10, $value ?: 25));
    }
}
