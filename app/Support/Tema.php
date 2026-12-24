<?php

namespace App\Support;

/** Pilihan tema dari cookie "tema" (diset tombol tema). Null = terang (bawaan). */
class Tema
{
    public const PILIHAN = ['terang', 'gelap'];

    public static function pilihan(): ?string
    {
        $tema = request()->cookie('tema');

        return in_array($tema, self::PILIHAN, true) ? $tema : null;
    }
}
