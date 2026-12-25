<?php

namespace App\Support;

use Carbon\CarbonInterface;

class KasbonRecap
{
    /**
     * Teks rekap kasbon untuk dikirim lewat WhatsApp.
     *
     * @param  array<int, array{name: string, remaining: int, due: ?CarbonInterface}>  $rows
     */
    public static function text(array $rows, CarbonInterface $today): string
    {
        $lines = ['Rekap kasbon TB. Bintek, '.$today->format('d/m/Y'), ''];

        if ($rows === []) {
            $lines[] = 'Tidak ada kasbon yang belum lunas.';

            return implode("\n", $lines);
        }

        $total = 0;

        foreach (array_values($rows) as $i => $row) {
            $total += $row['remaining'];

            $due = '';
            if ($row['due'] !== null) {
                $due = $row['due']->lt($today->copy()->startOfDay())
                    ? ' (lewat batas '.$row['due']->format('d/m/Y').')'
                    : ' (bayar sebelum '.$row['due']->format('d/m/Y').')';
            }

            $lines[] = ($i + 1).'. '.$row['name'].': '.Format::rupiah($row['remaining']).$due;
        }

        $lines[] = '';
        $lines[] = 'Total kasbon: '.Format::rupiah($total);

        return implode("\n", $lines);
    }

    /**
     * Pesan pengingat untuk satu pelanggan.
     */
    public static function reminder(string $name, int $remaining, ?CarbonInterface $due): string
    {
        $text = 'Selamat siang '.$name.', kami dari TB. Bintek mengingatkan kasbon sebesar '.Format::rupiah($remaining);

        if ($due !== null) {
            $text .= ', batas bayar '.$due->format('d/m/Y');
        }

        return $text.'. Terima kasih.';
    }
}
