import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { buttonClasses } from '@/components/ui/Button';
import { useTranslation } from '@/lib/i18n';
import { type SessionTimeout as Clock, startSessionTimeout, xsrfTokenFrom } from '@/lib/session-timeout';
import type { Shell } from '@/types/inertia';

/**
 * Warns before the session runs out: "Stay signed in" keeps the session alive, and when the countdown ends the user
 * is signed out. Every visit to the server renews the session, so each page change starts the clock again (see
 * startSessionTimeout).
 */
export function SessionTimeout({ session }: { session: Shell['session'] }) {
    const { t } = useTranslation();
    const [remaining, setRemaining] = useState<number | null>(null);
    const clock = useRef<Clock | null>(null);
    const { lifetimeSeconds, warnSeconds, keepAliveUrl, loginUrl, logoutUrl } = session;

    useEffect(() => {
        clock.current = startSessionTimeout(
            { lifetimeSeconds, warnSeconds, keepAliveUrl, loginUrl, logoutUrl },
            {
                onRemainingChange: setRemaining,
                onVisit: (callback) => router.on('success', callback),
                fetch: (input, init) => window.fetch(input, init),
                navigate: (url) => window.location.assign(url),
                xsrfToken: () => xsrfTokenFrom(document.cookie),
            },
        );

        return () => clock.current?.stop();
    }, [lifetimeSeconds, warnSeconds, keepAliveUrl, loginUrl, logoutUrl]);

    const staySignedIn = () => void clock.current?.staySignedIn();
    const signOut = () => void clock.current?.signOut();

    if (remaining === null) {
        return null;
    }

    return (
        <div
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="session-timeout-title"
            className="fixed inset-0 z-[9999] flex items-center justify-center bg-black/50 p-4"
        >
            <div className="w-full max-w-sm rounded-xl bg-background p-6 text-foreground shadow-2xl">
                <h2 id="session-timeout-title" className="mb-2 text-lg font-semibold">
                    {t('auth.session_expiring_title')}
                </h2>
                <p className="mb-5 text-sm">
                    {t('auth.session_expiring_body')} <strong>{Math.max(remaining, 0)}</strong>s
                </p>
                <div className="flex justify-end gap-2">
                    <button type="button" className={buttonClasses({ variant: 'outline' })} onClick={signOut}>
                        {t('auth.sign_out_now')}
                    </button>
                    <button type="button" className={buttonClasses({ variant: 'primary' })} onClick={staySignedIn}>
                        {t('auth.stay_signed_in')}
                    </button>
                </div>
            </div>
        </div>
    );
}
