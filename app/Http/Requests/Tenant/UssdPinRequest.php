<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Rules\UssdPin;
use Illuminate\Foundation\Http\FormRequest;

/** The PIN someone chooses for dialling in, entered twice. */
class UssdPinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'pin' => ['bail', 'required', 'string', new UssdPin(), 'confirmed'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'pin.required' => __('ussd.validation.four_digits'),
            'pin.confirmed' => __('ussd.validation.not_the_same'),
        ];
    }

    public function pin(): string
    {
        return $this->string('pin')->toString();
    }
}
