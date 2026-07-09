<?php

namespace MiniBudget\AppLock\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static bool isAvailable()
 * @method static bool authenticate(string $id)
 *
 * @see \MiniBudget\AppLock\AppLock
 */
class AppLock extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \MiniBudget\AppLock\AppLock::class;
    }
}
