<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** A write from eazi-hr that conflicts with local data eazi-hr must resolve; answered with 409 and a code. */
class EaziHrConflictException extends RuntimeException
{
    public function __construct(public readonly string $errorCode, string $message)
    {
        parent::__construct($message);
    }
}
