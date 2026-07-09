<?php

use App\Actions\MiniBudget\Money;

test('it converts human money values to cents', function () {
    $money = new Money();

    expect($money->toCents(600))->toBe(60000)
        ->and($money->toCents(600.49))->toBe(60049)
        ->and($money->toCents('12.34'))->toBe(1234);
});

test('it converts cents back to decimal amounts', function () {
    $money = new Money();

    expect($money->fromCents(1234))->toBe(12.34)
        ->and($money->fromCents(-5050))->toBe(-50.5);
});
