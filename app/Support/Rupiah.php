<?php

namespace App\Support;

class Rupiah
{
    /** 50000 → "Rp50.000". */
    public static function format(int $nominal): string
    {
        return 'Rp'.number_format($nominal, 0, ',', '.');
    }
}
