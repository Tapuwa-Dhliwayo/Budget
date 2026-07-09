<?php

namespace MiniBudget\AppLock;

use JsonException;

class AppLock
{
    public function isAvailable(): bool
    {
        $result = $this->call('MiniBudgetAppLock.IsAvailable');

        return (bool) ($result?->data->available ?? false);
    }

    public function authenticate(string $id): bool
    {
        $result = $this->call('MiniBudgetAppLock.Authenticate', [
            'id' => $id,
            'event' => Events\AuthenticationCompleted::class,
        ]);

        return ($result?->status ?? null) === 'success';
    }

    /**
     * @param  array<string, mixed>  $parameters
     *
     * @throws JsonException
     */
    private function call(string $method, array $parameters = []): ?object
    {
        if (! function_exists('nativephp_call')) {
            return null;
        }

        $result = nativephp_call($method, json_encode($parameters, JSON_THROW_ON_ERROR));

        return is_string($result) && $result !== ''
            ? json_decode($result, flags: JSON_THROW_ON_ERROR)
            : null;
    }
}
