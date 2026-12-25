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

    /**
     * Nomor telepon untuk tautan WhatsApp (format internasional tanpa tanda plus).
     * "0812-3456-7890" menjadi "6281234567890". Kalau bukan nomor telepon yang masuk akal, hasilnya null.
     */
    public static function whatsappNumber(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '' || $digits === null) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return (str_starts_with($digits, '62') && strlen($digits) >= 10 && strlen($digits) <= 15) ? $digits : null;
    }
}
