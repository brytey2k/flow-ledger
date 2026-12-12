export type SessionTimeoutSettings = {
    lifetimeSeconds: number;
    warnSeconds: number;
    keepAliveUrl: string;
    loginUrl: string;
    logoutUrl: string;
};

/** What the clock needs from the browser, passed in so tests can stand in for it. */
export type SessionTimeoutEnvironment = {
    /** Seconds left before sign-out while the warning shows; null while it doesn't. */
    onRemainingChange: (remaining: number | null) => void;
    /** Calls back after every page visit the server answered; returns a function that stops listening. */
    onVisit: (callback: () => void) => () => void;
    fetch: typeof window.fetch;
    navigate: (url: string) => void;
    xsrfToken: () => string;
};

export type SessionTimeout = {
    staySignedIn: () => Promise<void>;
    signOut: () => Promise<void>;
    stop: () => void;
};

/**
 * Warns `warnSeconds` before the session's lifetime ends, counts down, and signs out at 0. Every answer from the server
 * renewed the session, so each visit, and "Stay signed in", starts the clock again.
 */
export function startSessionTimeout(settings: SessionTimeoutSettings, environment: SessionTimeoutEnvironment): SessionTimeout {
    let warnTimer: ReturnType<typeof setTimeout> | undefined;
    let tickTimer: ReturnType<typeof setInterval> | undefined;
    let signingOut = false;

    const clear = (): void => {
        clearTimeout(warnTimer);
        clearInterval(tickTimer);
    };

    const signOut = async (): Promise<void> => {
        if (signingOut) {
            return;
        }

        signingOut = true;
        clear();

        // An expired session answers 419 and is signed out regardless: go to the sign-in page either way.
        try {
            await environment.fetch(settings.logoutUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-XSRF-TOKEN': environment.xsrfToken(), 'X-Requested-With': 'XMLHttpRequest' },
            });
        } catch {
            // Signed out or not, the sign-in page is next.
        } finally {
            environment.navigate(settings.loginUrl);
        }
    };

    const schedule = (): void => {
        clear();
        environment.onRemainingChange(null);
        warnTimer = setTimeout(
            () => {
                let remaining = settings.warnSeconds;
                environment.onRemainingChange(remaining);
                tickTimer = setInterval(() => {
                    remaining -= 1;
                    environment.onRemainingChange(Math.max(remaining, 0));

                    if (remaining <= 0) {
                        void signOut();
                    }
                }, 1000);
            },
            (settings.lifetimeSeconds - settings.warnSeconds) * 1000,
        );
    };

    const staySignedIn = async (): Promise<void> => {
        try {
            const response = await environment.fetch(settings.keepAliveUrl, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (response.ok) {
                schedule();

                return;
            }
        } catch {
            // Unreachable counts as signed out.
        }

        clear();
        environment.navigate(settings.loginUrl);
    };

    const stopListening = environment.onVisit(schedule);
    schedule();

    return {
        staySignedIn,
        signOut,
        stop: () => {
            stopListening();
            clear();
        },
    };
}

/** Laravel's XSRF-TOKEN cookie, which it accepts in the X-XSRF-TOKEN header in place of the form's token. */
export function xsrfTokenFrom(cookies: string): string {
    const cookie = cookies.split('; ').find((entry) => entry.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
}
