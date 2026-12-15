<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\PhoneAccountEvent;
use App\Models\Tenant\User;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a user that their USSD access changed, in case it wasn't them. It carries no link, like other security notices,
 * so it can't be mistaken for a phishing email.
 */
class PhoneAccountNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly PhoneAccountEvent $event,
        public readonly string $workspaceName,
        public readonly CarbonImmutable $happenedAt,
    ) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $when = $this->happenedAt->timezone(config()->string('app.timezone'))->isoFormat('LLL');
        $text = "notifications.phone_account.{$this->event->value}";

        return (new MailMessage())
            ->subject(__("{$text}.subject", ['workspace' => $this->workspaceName]))
            ->greeting(__('notifications.greeting', ['name' => $notifiable->first_name]))
            ->line(__("{$text}.line", ['workspace' => $this->workspaceName, 'when' => $when]))
            ->line(__("{$text}.next"))
            ->line(__('notifications.phone_account.not_you'));
    }
}
