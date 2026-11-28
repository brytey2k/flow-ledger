<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Rules\Tenant\AccountingBaseUrl;
use Illuminate\Foundation\Http\FormRequest;

class SearchBusinessAccountsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(PermissionKey::ManageAccountingIntegration->value) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'base_url' => ['required', 'string', 'max:2000', new AccountingBaseUrl()],
            'search' => ['required', 'string', 'min:2', 'max:100'],
        ];
    }
}
