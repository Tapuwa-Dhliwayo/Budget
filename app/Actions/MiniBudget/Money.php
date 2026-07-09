<?php

namespace App\Actions\MiniBudget;

class Money
{
    public function toCents(int|float|string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public function fromCents(int $amountCents): float
    {
        return $amountCents / 100;
    }
}
