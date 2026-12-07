<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Landlord\User as LandlordUser;
use App\Models\Tenant\User as TenantUser;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a user that someone else reset their two-step verification: for a workspace user a workspace administrator,
 * or support (from the sys-admin console or tenant:reset-mfa); for a sys-admin, someone with server access
 * (landlord:reset-mfa). If they did not ask for it, they learn that their account is protected by a password alone,
 * and whom to tell. It carries no link, like other security notices, so it cannot be mistaken for a phishing email.
 */
class TwoStepResetNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param string|null $resetBy the workspace administrator's name; null when support or the server reset it
     * @param string|null $workspaceName the workspace of a workspace user; null for a sys-admin
     * @param CarbonImmutable $resetAt
     */
    public function __construct(
        public readonly string|null $resetBy,
        public readonly string|null $workspaceName,
        public readonly CarbonImmutable $resetAt,
    ) {}

    /**
     * @param LandlordUser|TenantUser $notifiable
     *
     * @return list<string>
     */
    public function via(LandlordUser|TenantUser $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(LandlordUser|TenantUser $notifiable): MailMessage
    {
        $when = $this->resetAt->timezone(config()->string('app.timezone'))->isoFormat('LLL');
        $app = config()->string('app.name');

        if ($notifiable instanceof LandlordUser) {
            $name = $notifiable->name;
            $reset = __('notifications.two_step_reset.reset_sys_admin', ['app' => $app, 'when' => $when]);
            $notYou = __('notifications.two_step_reset.not_you_sys_admin');
        } else {
            $name = $notifiable->first_name;
            $workspace = $this->workspaceName ?? $app;
            $reset = $this->resetBy === null
                ? __('notifications.two_step_reset.reset_by_support', ['workspace' => $workspace, 'app' => $app, 'when' => $when])
                : __('notifications.two_step_reset.reset_by_admin', ['workspace' => $workspace, 'name' => $this->resetBy, 'when' => $when]);
            $notYou = __('notifications.two_step_reset.not_you');
        }

        return (new MailMessage())
            ->subject(__('notifications.two_step_reset.subject'))
            ->greeting(__('notifications.greeting', ['name' => $name]))
            ->line($reset)
            ->line(__('notifications.two_step_reset.next_sign_in'))
            ->line($notYou);
    }
}
