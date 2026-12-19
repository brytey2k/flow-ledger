<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * A request from Eazi HR that clashes with Flow Ledger's data or the link's state, which someone has to resolve
 * (Eazi HR's docs/integrations/sibling-apps.md, sections 2 and 4). Answered as `409 {"message", "code"}`.
 */
class EaziHrStaffConflictException extends Exception
{
    /** @param string $reason the code Eazi HR is told, such as `already_linked` or `import_required` */
    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => $this->reason], 409);
    }
}
