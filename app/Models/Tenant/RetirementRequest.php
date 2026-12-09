<?php

declare(strict_types=1);

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\HasActivity;

/**
 * @property \Carbon\Carbon|null $submitted_at
 * @property \Carbon\Carbon|null $approved_at
 * @property \Carbon\Carbon|null $settled_at
 * @property \Carbon\Carbon|null $cancelled_at
 */
class RetirementRequest extends Model
{
    use HasActivity;
    /** @use HasFactory<\Database\Factories\Tenant\RetirementRequestFactory> */
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'payment_request_id',
        'status',
        'total_amount_expended',
        'difference_amount',
        'difference_type',
        'notes',
        'no_money_spent',
        'submitted_at',
        'approved_at',
        'settled_at',
        'settled_by_user_id',
        'settlement_notes',
        'cancelled_at',
        'cancelled_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'total_amount_expended' => 'decimal:2',
            'difference_amount' => 'decimal:2',
            'no_money_spent' => 'boolean',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'settled_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function settledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'settled_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id');
    }

    /** @return BelongsTo<PaymentRequest, $this> */
    public function paymentRequest(): BelongsTo
    {
        return $this->belongsTo(PaymentRequest::class);
    }

    /** @return HasOneThrough<Staff, PaymentRequest, $this> */
    public function staff(): HasOneThrough
    {
        return $this->hasOneThrough(Staff::class, PaymentRequest::class, 'id', 'id', 'payment_request_id', 'staff_id');
    }

    /** @return HasOneThrough<Branch, PaymentRequest, $this> */
    public function branch(): HasOneThrough
    {
        return $this->hasOneThrough(Branch::class, PaymentRequest::class, 'id', 'id', 'payment_request_id', 'branch_id');
    }

    /** @return HasOneThrough<Currency, PaymentRequest, $this> */
    public function currency(): HasOneThrough
    {
        return $this->hasOneThrough(Currency::class, PaymentRequest::class, 'id', 'id', 'payment_request_id', 'currency_id');
    }

    /** @return HasMany<RetirementRequestItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(RetirementRequestItem::class);
    }

    /** @return MorphMany<Attachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /** @return MorphMany<WorkflowInstance, $this> */
    public function workflowInstances(): MorphMany
    {
        return $this->morphMany(WorkflowInstance::class, 'workflowable');
    }

    /** @return MorphOne<WorkflowInstance, $this> */
    public function activeWorkflowInstance(): MorphOne
    {
        return $this->morphOne(WorkflowInstance::class, 'workflowable')
            ->where('status', 'in_progress');
    }

    /** @return MorphMany<Comment, $this> */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->latest();
    }

    /** @return MorphMany<CashbookEntry, $this> */
    public function cashbookEntries(): MorphMany
    {
        return $this->morphMany(CashbookEntry::class, 'sourceable');
    }

    public function getTypeAttribute(): string
    {
        return 'retirement';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isSentBack(): bool
    {
        return $this->status === 'sent_back';
    }

    public function isCancelable(): bool
    {
        return in_array($this->status, ['draft', 'in_workflow', 'approved', 'sent_back'], true);
    }
}
