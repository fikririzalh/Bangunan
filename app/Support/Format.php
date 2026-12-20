<?php

namespace App\Support;

class Format
{
    /**
     * Rupiah bulat, contoh: 77000 menjadi "Rp 77.000".
     */
    public static function rupiah(int|float|string|null $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }

    /**
     * Jumlah barang tanpa nol di belakang koma, contoh: "50.000" menjadi "50"
     * dan "0.250" menjadi "0,25".
     */
    public static function quantity(int|float|string|null $value): string
    {
        $text = number_format((float) $value, 3, ',', '.');

        return rtrim(rtrim($text, '0'), ',');
    }

    /**
     * Angka untuk diisikan ke kolom isian: titik sebagai pemisah desimal,
     * tanpa nol di belakang. Contoh: "50.000" menjadi "50".
     */
    public static function plain(int|float|string|null $value): string
    {
        $text = number_format((float) $value, 3, '.', '');

        return rtrim(rtrim($text, '0'), '.');
    }
}
