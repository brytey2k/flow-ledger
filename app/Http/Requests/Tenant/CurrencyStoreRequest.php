<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class CurrencyStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'unique:currencies,name'],
            'short_name' => ['required', 'string', 'max:10', 'unique:currencies,short_name'],
            'symbol' => ['required', 'string', 'max:10'],
        ];
    }

    /**
     * The currency form's own wording, kept out of the lang file's `custom` messages so other forms' name fields keep
     * the generic ones.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => __('validation.currency.name.required'),
            'name.unique' => __('validation.currency.name.unique'),
            'name.max' => __('validation.currency.name.max'),
            'short_name.required' => __('validation.currency.short_name.required'),
            'short_name.unique' => __('validation.currency.short_name.unique'),
            'short_name.max' => __('validation.currency.short_name.max'),
            'symbol.required' => __('validation.currency.symbol.required'),
            'symbol.max' => __('validation.currency.symbol.max'),
        ];
    }

    public function toDto(): \App\DTOs\Tenant\CurrencyDto
    {
        return new \App\DTOs\Tenant\CurrencyDto(
            name: $this->string('name')->toString(),
            shortName: $this->string('short_name')->toString(),
            symbol: $this->string('symbol')->toString(),
        );
    }
}
