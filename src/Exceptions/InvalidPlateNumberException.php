<?php

namespace Unicodeveloper\Mvrd\Exceptions;

use RuntimeException;

class InvalidPlateNumberException extends RuntimeException
{
    public static function create(string $plateNumber): static
    {
        return new static("The plate number '{$plateNumber}' is invalid or not found in the FRSC database.");
    }
}
