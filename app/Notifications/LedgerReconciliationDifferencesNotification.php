<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Concerns\CapturesTenantDomain;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the people who look after the accounting integration that a month no longer agrees with Business. */
class LedgerReconciliationDifferencesNotification extends Notification implements ShouldQueue
{
    use CapturesTenantDomain;
    use Queueable;

    public function __construct(
        public readonly string $period,
        public readonly int $differences,
    ) {
        $this->domain = tenant_current_domain();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        /** @var \App\Models\Tenant\User $recipient */
        $recipient = $notifiable;
        $month = CarbonImmutable::parse($this->period);

        return (new MailMessage())
            ->subject(trans_choice('notifications.ledger_reconciliation.subject', $this->differences, ['count' => $this->differences, 'month' => $month->translatedFormat('F Y')]))
            ->greeting(__('notifications.greeting', ['name' => $recipient->first_name]))
            ->line(trans_choice('notifications.ledger_reconciliation.found', $this->differences, ['count' => $this->differences, 'month' => $month->translatedFormat('F Y')]))
            ->line(__('notifications.ledger_reconciliation.next'))
            ->action(__('notifications.ledger_reconciliation.action'), tenant_route_url($this->domain, 'ledger-postings.reconciliation', ['month' => $month->format('Y-m')]));
    }
}
