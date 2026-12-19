<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\EaziHr;

use Illuminate\Foundation\Http\FormRequest;

/** Keeping a staff member out of Eazi HR's import, or letting them back in (its docs/integrations/sibling-apps.md, section 3). */
class EaziHrKeptOutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'kept_out' => ['required', 'boolean'],
        ];
    }

    public function keptOut(): bool
    {
        return $this->boolean('kept_out');
    }
}
