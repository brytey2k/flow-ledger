<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

class PayrollDeductionStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(PermissionKey::RequestPayrollDeduction->value) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            'installments' => ['required', 'integer', 'min:1', 'max:36'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return numeric-string */
    public function amount(): string
    {
        return Money::of($this->string('amount')->toString());
    }

    public function reason(): string
    {
        $reason = $this->string('reason')->trim()->toString();

        return $reason === '' ? __('eazi_hr.deductions.default_reason') : $reason;
    }
}
