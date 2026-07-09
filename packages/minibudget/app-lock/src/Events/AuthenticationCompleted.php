<?php

namespace MiniBudget\AppLock\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AuthenticationCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public bool $success,
        public ?string $id = null,
    ) {}
}
