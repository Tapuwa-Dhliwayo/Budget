<?php

namespace Octoplus\Passkey\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool isAvailable()
 * @method static object|null create(array<string, mixed>|string $options)
 * @method static object|null authenticate(array<string, mixed>|string $options)
 *
 * @see \Octoplus\Passkey\Passkey
 */
class Passkey extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Octoplus\Passkey\Passkey::class;
    }
}
