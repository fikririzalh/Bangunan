<?php

use App\Support\Format;

test('rupiah is written with dots and no decimals', function () {
    expect(Format::rupiah(77000))->toBe('Rp 77.000')
        ->and(Format::rupiah(1540))->toBe('Rp 1.540')
        ->and(Format::rupiah(0))->toBe('Rp 0')
        ->and(Format::rupiah(1250000))->toBe('Rp 1.250.000');
});

test('quantity drops trailing zeros and uses a comma for decimals', function () {
    expect(Format::quantity('50.000'))->toBe('50')
        ->and(Format::quantity('0.250'))->toBe('0,25')
        ->and(Format::quantity('2500.000'))->toBe('2.500')
        ->and(Format::quantity('10.000'))->toBe('10')
        ->and(Format::quantity('0.000'))->toBe('0')
        ->and(Format::quantity('1.500'))->toBe('1,5');
});

test('plain keeps a dot for decimals so a number field accepts it', function () {
    expect(Format::plain('50.000'))->toBe('50')
        ->and(Format::plain('0.250'))->toBe('0.25')
        ->and(Format::plain('2500.000'))->toBe('2500')
        ->and(Format::plain('0'))->toBe('0')
        ->and(Format::plain('100'))->toBe('100');
});

test('a phone number becomes a WhatsApp number', function (?string $telepon, ?string $hasil) {
    expect(Format::whatsappNumber($telepon))->toBe($hasil);
})->with([
    'local with dashes' => ['0812-3456-7890', '6281234567890'],
    'local plain' => ['081234567890', '6281234567890'],
    'with plus 62' => ['+62 812 3456 7890', '6281234567890'],
    'already 62' => ['6281234567890', '6281234567890'],
    'without leading zero' => ['81234567890', '6281234567890'],
    'with brackets' => ['(0812) 3456 7890', '6281234567890'],
    'empty' => ['', null],
    'null' => [null, null],
    'too short' => ['0812', null],
    'foreign number' => ['+1 202 555 0100', null],
]);
