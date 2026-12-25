<?php

use App\Support\KasbonRecap;
use Illuminate\Support\Carbon;

test('the recap lists each customer and a total', function () {
    $hariIni = Carbon::parse('2026-12-19 10:00:00');

    $teks = KasbonRecap::text([
        ['name' => 'Pak Asep', 'remaining' => 77000, 'due' => Carbon::parse('2026-12-26')],
        ['name' => 'Bu Rina', 'remaining' => 150000, 'due' => Carbon::parse('2026-12-10')],
        ['name' => 'Pak Tanpa Batas', 'remaining' => 5000, 'due' => null],
    ], $hariIni);

    expect($teks)->toBe(implode("\n", [
        'Rekap kasbon TB. Bintek, 19/12/2026',
        '',
        '1. Pak Asep: Rp 77.000 (bayar sebelum 26/12/2026)',
        '2. Bu Rina: Rp 150.000 (lewat batas 10/12/2026)',
        '3. Pak Tanpa Batas: Rp 5.000',
        '',
        'Total kasbon: Rp 232.000',
    ]));
});

test('the recap says so when there is no kasbon', function () {
    expect(KasbonRecap::text([], Carbon::parse('2026-12-19')))
        ->toBe("Rekap kasbon TB. Bintek, 19/12/2026\n\nTidak ada kasbon yang belum lunas.");
});

test('the reminder names the customer, the amount and the due date', function () {
    expect(KasbonRecap::reminder('Pak Asep', 77000, Carbon::parse('2026-12-26')))
        ->toBe('Selamat siang Pak Asep, kami dari TB. Bintek mengingatkan kasbon sebesar Rp 77.000, batas bayar 26/12/2026. Terima kasih.')
        ->and(KasbonRecap::reminder('Pak Asep', 77000, null))
        ->toBe('Selamat siang Pak Asep, kami dari TB. Bintek mengingatkan kasbon sebesar Rp 77.000. Terima kasih.');
});
