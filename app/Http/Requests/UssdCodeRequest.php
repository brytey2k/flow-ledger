<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\UssdProvider;
use App\Models\Landlord\UssdChannel;
use App\Models\Tenant;
use App\Rules\IpAddressList;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A USSD code being added or changed, by a tenant administrator for their own or a sys-admin for a shared one. The
 * routes decide who may send it. A code need only be new to its owner: saying it's taken would reveal someone else's.
 */
class UssdCodeRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenant = tenant();

        return [
            'name' => ['required', 'string', 'max:100'],
            'service_code' => [
                'nullable',
                'required_if_accepted:is_active',
                'string',
                'max:30',
                'regex:/^\*[0-9]+(\*[0-9]+)*#$/D',
                Rule::unique(UssdChannel::class, 'service_code')
                    ->where('provider', UssdProvider::Arkesel->value)
                    ->where('tenant_id', $tenant instanceof Tenant ? $tenant->tenantId() : null)
                    ->ignore($this->route('code')),
            ],
            'provider_user_id' => ['nullable', 'string', 'max:100'],
            'allowed_ips' => ['nullable', 'string', 'max:2000', new IpAddressList()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'service_code.regex' => __('ussd.codes.bad_code'),
            'service_code.unique' => __('ussd.codes.code_taken'),
            'service_code.required_if_accepted' => __('ussd.codes.needed_to_turn_on'),
        ];
    }

    /** @return array{name: string, service_code: string|null, provider_user_id: string|null, allowed_ips: list<string>, is_active: bool} */
    public function details(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'service_code' => $this->filled('service_code') ? $this->string('service_code')->toString() : null,
            'provider_user_id' => $this->filled('provider_user_id') ? $this->string('provider_user_id')->toString() : null,
            'allowed_ips' => IpAddressList::parse($this->string('allowed_ips')->toString()),
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
