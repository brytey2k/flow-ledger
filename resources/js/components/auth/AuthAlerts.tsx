import { usePage } from '@inertiajs/react';
import { IconCircleCheckFilled, IconInfoCircleFilled } from '@tabler/icons-react';
import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';

/**
 * Every validation message of the last attempt, listed above a signed-out page's form as the Blade pages did with
 * `$errors->all()`. Shows nothing when there are none.
 */
export function ErrorSummary({ messages, className }: { messages: string[]; className?: string }) {
    if (messages.length === 0) {
        return null;
    }

    return (
        <div className={cn('sgh-alert sgh-alert-danger', className)}>
            <IconInfoCircleFilled className="size-4" />
            <ul className="list-disc list-inside">
                {messages.map((message) => (
                    <li key={message}>{message}</li>
                ))}
            </ul>
        </div>
    );
}

/**
 * The flashed confirmations (`status`, `success`) above a signed-out page's form, as the forgot password page showed
 * `session('status')`.
 */
export function AuthFlash() {
    const { flash } = usePage().props;

    return flash
        .filter((message) => message.type === 'success')
        .flatMap((message) => message.messages)
        .map((line) => (
            <div key={line} className="sgh-alert sgh-alert-success mb-5">
                <IconCircleCheckFilled className="size-4" />
                <p>{line}</p>
            </div>
        ));
}

/**
 * After a plain "Sign out" of a single sign-on session: the person is still signed in to their single sign-on account
 * (and their other apps), so "Sign in with SSO" would go straight back in. Offers to end that too, as
 * <x-sso-sign-out-reminder> did. `url` is null when there is nothing to remind of.
 */
export function SsoSignOutReminder({ url }: { url: string | null }) {
    const { t } = useTranslation();

    if (url === null) {
        return null;
    }

    return (
        <div className="sgh-alert sgh-alert-info mb-5" role="status">
            <IconInfoCircleFilled className="size-4 shrink-0" />
            <p>
                {t('sso.still_signed_in')}{' '}
                <a className="sgh-link underline" href={url}>
                    {t('sso.sign_out_there_too')}
                </a>
            </p>
        </div>
    );
}
