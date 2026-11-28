<?php

declare(strict_types=1);

namespace App\Rules\Tenant;

use App\Services\AccountingEndpointGuard;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A Business URL the IAM token may be sent to: an allowed host, over HTTPS, at a public address. */
class AccountingBaseUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! app(AccountingEndpointGuard::class)->isAllowed($value)) {
            $fail(__('accounting.settings.base_url_not_allowed'));
        }
    }
}
