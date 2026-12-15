<?php

namespace App\Support;

final class Money
{
    public static function rp(int $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }
}
