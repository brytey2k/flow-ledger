<?php

declare(strict_types=1);

namespace App\Models\Tenant;

use App\Enums\Tenant\PayrollDeductionStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A request to eazi-hr to recover an unretired advance through payroll. Recorded here, sent by a queued job and then
 * read back from eazi-hr until it is rejected or recovered. The money recovered is not recorded in the cashbook.
 *
 * @property int $id
 * @property string $external_id
 * @property int $staff_id
 * @property int $payment_request_id
 * @property numeric-string $amount
 * @property string $currency
 * @property int $installments
 * @property string $reason
 * @property string $reference
 * @property int|null $requested_by_user_id
 * @property PayrollDeductionStatus $status
 * @property numeric-string $recovered_amount
 * @property string|null $rejection_reason
 * @property string|null $last_error
 * @property int $attempts
 * @property \Illuminate\Support\Carbon|null $sent_at
 * @property \Illuminate\Support\Carbon|null $last_polled_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Staff|null $staff
 * @property-read PaymentRequest|null $paymentRequest
 * @property-read User|null $requestedBy
 */
class PayrollDeductionRequest extends Model
{
    /** @use HasFactory<\Database\Factories\Tenant\PayrollDeductionRequestFactory> */
    use HasFactory;
    use HasUlids;

    protected $guarded = ['id'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'queued', 'recovered_amount' => '0.00', 'attempts' => 0];

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['external_id'];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => PayrollDeductionStatus::class,
            'amount' => 'decimal:2',
            'recovered_amount' => 'decimal:2',
            'installments' => 'integer',
            'attempts' => 'integer',
            'sent_at' => 'datetime',
            'last_polled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Staff, $this> */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class)->withTrashed();
    }

    /** @return BelongsTo<PaymentRequest, $this> */
    public function paymentRequest(): BelongsTo
    {
        return $this->belongsTo(PaymentRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }
}
