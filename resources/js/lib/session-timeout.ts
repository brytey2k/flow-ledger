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
    /** Calls back with the time (ms) each page visit the server answered was requested; returns a function that stops listening. */
    onVisit: (callback: (requestedAt: number) => void) => () => void;
    /** Calls back with the time (ms) another tab renewed the session; returns a function that stops listening. */
    onOtherTabRenewal: (callback: (renewedAt: number) => void) => () => void;
    /** Calls back when the tab comes back into view; returns a function that stops listening. */
    onVisible: (callback: () => void) => () => void;
    /** Shared by this site's tabs, so one tab's activity keeps the others from signing out; null when unavailable. */
    storage: Pick<Storage, 'getItem' | 'setItem'> | null;
    now: () => number;
    /** When this page was requested (ms), which renewed the session; defaults to now. */
    pageRequestedAt?: number;
    fetch: typeof window.fetch;
    navigate: (url: string) => void;
    xsrfToken: () => string;
};

export type SessionTimeout = {
    staySignedIn: () => Promise<void>;
    signOut: () => Promise<void>;
    stop: () => void;
};

/** Where this site's tabs keep the time (ms) the session was last renewed. */
export const RENEWED_AT_KEY = 'flow-ledger:session-renewed-at';

/**
 * The countdown ends this long before the server would end the session, so that signing out still reaches a live
 * session rather than one that already answers 419.
 */
export const SIGN_OUT_MARGIN_SECONDS = 5;

/**
 * Warns `warnSeconds` before the countdown ends, and signs out when it does, a few seconds before the server would.
 * Every answer from the server renewed the session, so each visit, and "Stay signed in", starts the clock again.
 *
 * The seconds left are worked out from the time the session was renewed rather than subtracted a tick at a time: a
 * browser slows the timers of a tab in the background, and a countdown that only subtracted would fall behind the
 * server's. The tabs share that time, so a tab left open never signs out someone still working in another: it adopts
 * a later renewal as soon as it hears of it, and looks again before signing out in case it missed it. A renewal counts
 * from when its request started, never from when its answer arrived, since a slow answer would put the countdown's end
 * after the server's.
 */
export function startSessionTimeout(settings: SessionTimeoutSettings, environment: SessionTimeoutEnvironment): SessionTimeout {
    const countdownMs = Math.max(settings.lifetimeSeconds - SIGN_OUT_MARGIN_SECONDS, 1) * 1000;
    let renewedAt = 0;
    let shown: number | null | undefined;
    let signingOut = false;
    let stopped = false;
    let ticker: ReturnType<typeof setInterval> | undefined;

    const sharedRenewedAt = (): number => {
        try {
            const value = Number(environment.storage?.getItem(RENEWED_AT_KEY) ?? Number.NaN);

            return Number.isFinite(value) ? value : 0;
        } catch {
            return 0;
        }
    };

    const show = (remaining: number | null): void => {
        if (remaining !== shown) {
            shown = remaining;
            environment.onRemainingChange(remaining);
        }
    };

    const secondsLeft = (): number => Math.ceil((renewedAt + countdownMs - environment.now()) / 1000);

    const signOut = async (): Promise<void> => {
        if (signingOut) {
            return;
        }

        signingOut = true;
        clearInterval(ticker);

        // A session that has already ended answers 419 and is signed out all the same: go to the sign-in page either way.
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

    const tick = (): void => {
        if (signingOut || stopped) {
            return;
        }

        let remaining = secondsLeft();

        if (remaining <= 0 && sharedRenewedAt() > renewedAt) {
            // Another tab kept the session alive and this one missed hearing of it: carry on from its time.
            renewedAt = sharedRenewedAt();
            remaining = secondsLeft();
        }

        if (remaining <= 0) {
            show(0);
            void signOut();

            return;
        }

        show(remaining <= settings.warnSeconds ? remaining : null);
    };

    /** A request from this tab renewed the session: count from when it started, and tell the other tabs. */
    const renewed = (requestedAt: number): void => {
        if (requestedAt > renewedAt) {
            renewedAt = Math.min(requestedAt, environment.now());

            try {
                environment.storage?.setItem(RENEWED_AT_KEY, String(renewedAt));
            } catch {
                // Storage full or blocked: this tab still counts on its own.
            }
        }

        tick();
    };

    /** Another tab renewed the session: count from its time if that is later than ours. */
    const adopt = (otherRenewedAt: number): void => {
        if (Number.isFinite(otherRenewedAt) && otherRenewedAt > renewedAt) {
            renewedAt = otherRenewedAt;
            tick();
        }
    };

    const staySignedIn = async (): Promise<void> => {
        let alive = false;
        const requestedAt = environment.now();

        try {
            const response = await environment.fetch(settings.keepAliveUrl, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            // Only a 204 means the session lives on: an ended one may be redirected to the sign-in page's 200.
            alive = response.status === 204;
        } catch {
            // Unreachable counts as signed out.
        }

        if (alive) {
            renewed(requestedAt);

            return;
        }

        clearInterval(ticker);
        environment.navigate(settings.loginUrl);
    };

    const listeners = [
        environment.onVisit(renewed),
        environment.onOtherTabRenewal(adopt),
        environment.onVisible(() => adopt(sharedRenewedAt())),
    ];
    ticker = setInterval(tick, 1000);
    // Serving this page renewed the session, unless another tab has renewed it since.
    const pageRequestedAt = Math.min(environment.pageRequestedAt ?? environment.now(), environment.now());
    const otherTabRenewedAt = sharedRenewedAt();

    if (otherTabRenewedAt > pageRequestedAt && otherTabRenewedAt <= environment.now()) {
        adopt(otherTabRenewedAt);
    } else {
        renewed(pageRequestedAt);
    }

    return {
        staySignedIn,
        signOut,
        stop: () => {
            stopped = true;
            listeners.forEach((stopListening) => stopListening());
            clearInterval(ticker);
        },
    };
}

/** This site's localStorage, or null where the browser blocks it. */
export function browserStorage(): Storage | null {
    try {
        return window.localStorage;
    } catch {
        return null;
    }
}

/** Laravel's XSRF-TOKEN cookie, which it accepts in the X-XSRF-TOKEN header in place of the form's token. */
export function xsrfTokenFrom(cookies: string): string {
    const cookie = cookies.split('; ').find((entry) => entry.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.slice('XSRF-TOKEN='.length)) : '';
}
