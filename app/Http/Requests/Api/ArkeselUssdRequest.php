<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Models\Landlord\UssdChannel;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Override;

/** One step of a USSD session, as Arkesel sends it: https://developers.arkesel.com/#/api-reference */
class ArkeselUssdRequest extends FormRequest
{
    /**
     * The account id Arkesel sends must be the one saved with the code, if one is. It catches mix-ups; it isn't a
     * secret. Arkesel's simulator makes up a new one for each session, so a code under test has none saved.
     */
    public function authorize(): bool
    {
        $expected = $this->channel()->provider_user_id;

        return $expected === null || $this->input('userID') === $expected;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'sessionID' => ['required', 'string', 'max:100'],
            'userID' => ['required', 'string', 'max:100'],
            'newSession' => ['required'],
            'msisdn' => ['required', 'string', 'regex:/^\+?\d{8,15}$/D'],
            'userData' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function channel(): UssdChannel
    {
        $channel = $this->attributes->get(UssdChannel::class);
        assert($channel instanceof UssdChannel);

        return $channel;
    }

    public function sessionId(): string
    {
        return $this->string('sessionID')->toString();
    }

    public function isNewSession(): bool
    {
        return $this->boolean('newSession');
    }

    /** The number as the app stores it: Arkesel leaves out the +. */
    public function phone(): string
    {
        return '+' . $this->string('msisdn')->ltrim('+')->toString();
    }

    public function text(): string
    {
        return $this->string('userData')->trim()->toString();
    }

    /** Ids and digits may arrive as JSON numbers. */
    #[Override]
    protected function prepareForValidation(): void
    {
        foreach (['sessionID', 'userID', 'msisdn', 'userData'] as $field) {
            if (is_int($this->input($field))) {
                $this->merge([$field => (string) $this->integer($field)]);
            }
        }
    }

    /** Names the bad fields only: the values could hold a PIN. */
    #[Override]
    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(response()->json(['errors' => $validator->errors()->keys()], 422));
    }
}
