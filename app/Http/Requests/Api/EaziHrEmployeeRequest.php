<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\DTOs\Tenant\EaziHrEmployeeDto;
use App\Enums\Tenant\StaffStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** An employee write from eazi-hr; the caller is already authenticated by AuthenticateEaziHrClient. */
class EaziHrEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['external_id' => $this->route('externalId')]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'external_id' => ['required', 'string', 'ulid'],
            'version' => ['required', 'integer', 'min:1'],
            'staff_number' => ['nullable', 'string', 'max:50'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'other_names' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'department' => ['nullable', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:100'],
            'branch' => ['nullable', 'string', 'max:255'],
            'hired_on' => ['nullable', 'date_format:Y-m-d'],
            'terminated_on' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['required', Rule::enum(StaffStatus::class)],
        ];
    }

    public function toDto(): EaziHrEmployeeDto
    {
        return new EaziHrEmployeeDto(
            externalId: strtoupper($this->string('external_id')->toString()),
            version: $this->integer('version'),
            staffNumber: $this->optionalString('staff_number'),
            firstName: $this->string('first_name')->trim()->toString(),
            lastName: $this->string('last_name')->trim()->toString(),
            email: $this->optionalString('email'),
            phone: $this->optionalString('phone'),
            department: $this->optionalString('department'),
            position: $this->optionalString('position'),
            branch: $this->optionalString('branch'),
            hiredOn: $this->optionalString('hired_on'),
            terminatedOn: $this->optionalString('terminated_on'),
            status: $this->enum('status', StaffStatus::class) ?? StaffStatus::Active,
        );
    }

    private function optionalString(string $key): string|null
    {
        $value = $this->string($key)->trim()->toString();

        return $value === '' ? null : $value;
    }
}
