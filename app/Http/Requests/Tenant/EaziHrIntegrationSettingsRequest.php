<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Enums\Tenant\PermissionKey;
use App\Rules\Tenant\EaziHrBaseUrl;
use Illuminate\Foundation\Http\FormRequest;

class EaziHrIntegrationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(PermissionKey::ManageEaziHrIntegration->value) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'enabled' => ['sometimes', 'boolean'],
            'client_id' => ['nullable', 'required_if_accepted:enabled', 'string', 'max:255', 'regex:/\A\S+\z/'],
            'base_url' => ['nullable', 'string', 'max:2000', new EaziHrBaseUrl()],
        ];
    }

    /** @return array{enabled: bool, client_id: string|null, base_url: string|null} */
    public function settings(): array
    {
        $clientId = $this->string('client_id')->trim()->toString();
        $baseUrl = $this->string('base_url')->trim()->toString();

        return [
            'enabled' => $this->boolean('enabled'),
            'client_id' => $clientId === '' ? null : $clientId,
            'base_url' => $baseUrl === '' ? null : rtrim($baseUrl, '/'),
        ];
    }
}
