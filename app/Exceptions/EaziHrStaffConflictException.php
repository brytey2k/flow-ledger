<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

/** A staff record from Eazi HR that clashes with Flow Ledger's own data, which someone has to resolve in Eazi HR. */
class EaziHrStaffConflictException extends Exception
{
    /** @param string $reason the code Eazi HR is told: `already_linked` or `email_taken` */
    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }
}
