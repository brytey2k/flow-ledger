<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/** The code page of a password sign-in: a code from the authenticator app, or a recovery code. */
class MfaChallengeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:20', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function usingRecoveryCode(): bool
    {
        return $this->filled('recovery_code');
    }

    public function submittedCode(): string
    {
        return $this->string($this->usingRecoveryCode() ? 'recovery_code' : 'code')->toString();
    }
}
