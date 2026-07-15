<?php

namespace Unicodeveloper\Mvrd\Exceptions;

use RuntimeException;

class VerificationFailedException extends RuntimeException
{
    public static function create(string $reason): static
    {
        return new static("Vehicle verification failed: {$reason}");
    }
}
