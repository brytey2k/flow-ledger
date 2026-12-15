<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

class UssdSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(PermissionKey::ManageUssd->value) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'maximum_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
        ];
    }

    /** @return numeric-string|null null for no maximum */
    public function maximumAmount(): string|null
    {
        return $this->filled('maximum_amount') ? Money::of($this->input('maximum_amount')) : null;
    }
}
