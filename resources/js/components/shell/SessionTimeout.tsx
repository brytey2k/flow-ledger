import { router } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { buttonClasses } from '@/components/ui/Button';
import { useTranslation } from '@/lib/i18n';
import type { Shell } from '@/types/inertia';

/**
 * Warns before the session runs out: "Stay signed in" keeps the session
 * alive, and when the countdown ends the user is signed out. Every visit to the server renews the session, so each
 * page change starts the clock again.
 */
export function SessionTimeout({ session }: { session: Shell['session'] }) {
    const { t } = useTranslation();
    const [remaining, setRemaining] = useState<number | null>(null);
    const warnTimer = useRef<number | undefined>(undefined);
    const tickTimer = useRef<number | undefined>(undefined);

    const signOut = useCallback(() => {
        window.clearInterval(tickTimer.current);
        // An expired session answers 419 and is signed out regardless: go to the sign-in page either way.
        fetch(session.logoutUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-XSRF-TOKEN': xsrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
        }).finally(() => window.location.assign(session.loginUrl));
    }, [session.loginUrl, session.logoutUrl]);

    const schedule = useCallback(() => {
        window.clearTimeout(warnTimer.current);
        window.clearInterval(tickTimer.current);
        setRemaining(null);
        warnTimer.current = window.setTimeout(() => {
            setRemaining(session.warnSeconds);
            tickTimer.current = window.setInterval(() => setRemaining((seconds) => (seconds === null ? null : seconds - 1)), 1000);
        }, (session.lifetimeSeconds - session.warnSeconds) * 1000);
    }, [session.lifetimeSeconds, session.warnSeconds]);

    useEffect(() => {
        schedule();
        // Every answer from the server renewed the session: start the clock again.
        const stopListening = router.on('success', () => schedule());

        return () => {
            stopListening();
            window.clearTimeout(warnTimer.current);
            window.clearInterval(tickTimer.current);
        };
    }, [schedule]);

    useEffect(() => {
        if (remaining !== null && remaining <= 0) {
            signOut();
        }
    }, [remaining, signOut]);

    const staySignedIn = () => {
        fetch(session.keepAliveUrl, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((response) => (response.ok ? schedule() : window.location.assign(session.loginUrl)))
            .catch(() => window.location.assign(session.loginUrl));
    };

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

/** Laravel's XSRF-TOKEN cookie, which it accepts in the X-XSRF-TOKEN header in place of the form's token. */
function xsrfToken(): string {
    const cookie = document.cookie.split('; ').find((entry) => entry.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
}
