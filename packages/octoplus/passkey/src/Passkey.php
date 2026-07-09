<?php

namespace Octoplus\Passkey;

use JsonException;
use RuntimeException;
use Throwable;

class Passkey
{
    /**
     * Check whether the Android passkey bridge is available.
     */
    public function isAvailable(): bool
    {
        try {
            return (bool) ($this->call('Passkey.IsAvailable')?->available ?? false);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Create a passkey using WebAuthn registration options.
     *
     * @param  array<string, mixed>|string  $options
     *
     * @throws JsonException
     */
    public function create(array|string $options): ?object
    {
        return $this->call('Passkey.Create', [
            'optionsJson' => is_string($options)
                ? $options
                : json_encode($options, JSON_THROW_ON_ERROR),
        ]);
    }

    /**
     * Authenticate using WebAuthn request options.
     *
     * @param  array<string, mixed>|string  $options
     *
     * @throws JsonException
     */
    public function authenticate(array|string $options): ?object
    {
        return $this->call('Passkey.Get', [
            'optionsJson' => is_string($options)
                ? $options
                : json_encode($options, JSON_THROW_ON_ERROR),
        ]);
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

        $result = nativephp_call(
            $method,
            json_encode($parameters, JSON_THROW_ON_ERROR),
        );

        if (! is_string($result) || $result === '') {
            return null;
        }

        $response = json_decode($result, flags: JSON_THROW_ON_ERROR);

        if (($response->status ?? null) === 'error') {
            throw new RuntimeException(
                (string) ($response->message ?? 'The native passkey operation failed.'),
            );
        }

        return $response;
    }
}
