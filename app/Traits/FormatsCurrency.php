<?php

namespace App\Traits;

trait FormatsCurrency
{
    public static function rupiah(float|int $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }

    public function formatRupiah(float|int $amount): string
    {
        return self::rupiah($amount);
    }
}
