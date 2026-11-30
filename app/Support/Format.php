<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class Format
{
    public static function rupiah(int|float $amount): string
    {
        return 'Rp '.number_format((int) $amount, 0, ',', '.');
    }

    public static function date(Carbon|string $date, string $format = 'd F Y'): string
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);

        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        if ($format === 'd F Y') {
            return $carbon->format('d').' '.$months[(int) $carbon->format('n')].' '.$carbon->format('Y');
        }

        return $carbon->format($format);
    }
}
