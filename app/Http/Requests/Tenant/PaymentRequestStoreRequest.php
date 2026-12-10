<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use App\Models\Tenant\Staff;
use App\Rules\Tenant\UniqueReceiptNumber;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRequestStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var \App\Models\Tenant\User $user */
        $user = $this->user();
        $profile = $user->staffProfile;

        // Only active staff raise new requests: suspended or terminated staff (as eazi-hr reports them) may not.
        return $profile instanceof Staff && $profile->branch_id !== null && $profile->isActive();
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $isExpense = $this->input('type') === \App\Enums\Tenant\PaymentRequestType::Expense->value;

        return [
            'type' => ['required', Rule::in([\App\Enums\Tenant\PaymentRequestType::Advance->value, \App\Enums\Tenant\PaymentRequestType::Expense->value])],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999999.99'],
            'items.*.cost_code_id' => [$isExpense ? 'required' : 'nullable', 'integer', 'exists:cost_codes,id'],
            'items.*.receipt_number' => ['nullable', 'string', 'max:100', 'distinct:ignore_case', new UniqueReceiptNumber()],
        ];
    }

    public function toDto(int $staffId, int $branchId): \App\DTOs\Tenant\CreatePaymentRequestDto
    {
        /** @var list<array{description: string, amount: string|float, cost_code_id?: string|int|null, receipt_number?: string|null}> $rawItems */
        $rawItems = $this->input('items', []) ?? [];
        $items = array_map(
            fn(array $item): \App\DTOs\Tenant\PaymentRequestItemDto => new \App\DTOs\Tenant\PaymentRequestItemDto(
                description: (string) $item['description'],
                amount: Money::of($item['amount']),
                costCodeId: isset($item['cost_code_id']) ? (int) $item['cost_code_id'] : null,
                receiptNumber: isset($item['receipt_number']) ? (string) $item['receipt_number'] : null,
            ),
            $rawItems,
        );

        return new \App\DTOs\Tenant\CreatePaymentRequestDto(
            staffId: $staffId,
            branchId: $branchId,
            type: $this->string('type')->toString(),
            notes: $this->filled('notes') ? $this->string('notes')->toString() : null,
            items: $items,
        );
    }
}
