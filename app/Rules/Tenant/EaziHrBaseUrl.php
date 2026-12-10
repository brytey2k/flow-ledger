<?php

declare(strict_types=1);

namespace App\Rules\Tenant;

use App\Services\EaziHrEndpointGuard;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** An eazi-hr URL the IAM token may be sent to: an allowed host, over HTTPS, at a public address. */
class EaziHrBaseUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! app(EaziHrEndpointGuard::class)->isAllowed($value)) {
            $fail(__('eazi_hr.settings.base_url_not_allowed'));
        }
    }
}
