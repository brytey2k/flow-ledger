<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\EaziHr;

use Illuminate\Foundation\Http\FormRequest;

/** A page of the staff list Eazi HR reads (its docs/integrations/sibling-apps.md, section 3). */
class EaziHrStaffListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'cursor' => ['nullable', 'string', 'max:500'],
        ];
    }
}
