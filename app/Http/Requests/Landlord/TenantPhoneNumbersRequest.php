<?php

declare(strict_types=1);

namespace App\Http\Requests\Landlord;

use App\Rules\PhoneNumber;
use App\Support\PhoneNumberFormatter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class TenantPhoneNumbersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::guard('landlord')->check();
    }

    protected function prepareForValidation(): void
    {
        $fixes = $this->input('fixes');

        if (! is_array($fixes)) {
            return;
        }

        $this->merge(['fixes' => array_map(static function (mixed $fix): mixed {
            if (is_array($fix) && is_string($fix['phone'] ?? null)) {
                // What can't be read as a number is left as typed, so it's refused and not taken as "remove it".
                $fix['phone'] = PhoneNumberFormatter::assemble(null, $fix['phone']) ?? $fix['phone'];
            }

            return $fix;
        }, $fixes)]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'fixes' => ['required', 'array', 'list'],
            'fixes.*.staff_id' => ['required', 'integer', 'distinct'],
            'fixes.*.current' => ['required', 'string'],
            'fixes.*.phone' => ['present', 'nullable', 'string', 'different:fixes.*.current', new PhoneNumber()],
        ];
    }

    /** @return array<string, string> */
    #[\Override]
    public function messages(): array
    {
        return [
            'fixes.required' => __('landlord.phone_numbers.none_selected'),
            'fixes.*.phone.different' => __('landlord.phone_numbers.unchanged'),
        ];
    }

    /** @return list<array{staff_id: int, current: string, phone: string|null}> */
    public function fixes(): array
    {
        /** @var list<array{staff_id: int|string, current: string, phone: string|null}> $fixes */
        $fixes = $this->validated('fixes');

        return array_map(static fn(array $fix): array => [
            'staff_id' => (int) $fix['staff_id'],
            'current' => $fix['current'],
            'phone' => $fix['phone'],
        ], $fixes);
    }
}
