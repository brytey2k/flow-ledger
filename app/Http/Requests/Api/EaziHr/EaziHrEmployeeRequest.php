<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\EaziHr;

use App\Enums\Tenant\EmploymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A staff record as Eazi HR sends it (its docs/integrations/sibling-apps.md, section 4). `staff_number`, `other_names`
 * and the dates are accepted but not kept: Flow Ledger has no use for them.
 */
class EaziHrEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:1', 'max:4294967295'],
            // Flow Ledger's own id for the staff member, as a string; sent on the first record after onboarding.
            'local_id' => ['nullable', 'string', 'regex:/^[1-9][0-9]{0,18}$/'],
            'staff_number' => ['nullable', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'other_names' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'department' => ['nullable', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:100'],
            'branch' => ['nullable', 'string', 'max:255'],
            'hired_on' => ['nullable', 'date_format:Y-m-d'],
            'terminated_on' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['required', Rule::enum(EmploymentStatus::class)],
        ];
    }

    /**
     * @return array{version: int, local_id: int|null, first_name: string, last_name: string, email: string|null, phone: string|null,
     *               department: string|null, position: string|null, branch: string|null, status: EmploymentStatus}
     */
    public function record(): array
    {
        $text = fn(string $key): string|null => $this->filled($key) ? trim($this->string($key)->toString()) : null;

        return [
            'version' => $this->integer('version'),
            'local_id' => $this->filled('local_id') ? $this->integer('local_id') : null,
            'first_name' => trim($this->string('first_name')->toString()),
            'last_name' => trim($this->string('last_name')->toString()),
            'email' => $text('email'),
            'phone' => $text('phone'),
            'department' => $text('department'),
            'position' => $text('position'),
            'branch' => $text('branch'),
            'status' => $this->enum('status', EmploymentStatus::class) ?? EmploymentStatus::Active,
        ];
    }
}
