<?php

namespace App\Updates;

use RuntimeException;
use Throwable;

final class UpdateFailed extends RuntimeException
{
    public function __construct(string $message, public readonly bool $rolledBack, ?Throwable $previous = null)
    {
        parent::__construct($message, previous: $previous);
    }
}
