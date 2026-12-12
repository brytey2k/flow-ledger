import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { type SessionTimeoutSettings, startSessionTimeout, xsrfTokenFrom } from './session-timeout';

const settings: SessionTimeoutSettings = {
    lifetimeSeconds: 180,
    warnSeconds: 90,
    keepAliveUrl: '/session/keep-alive',
    loginUrl: '/login',
    logoutUrl: '/logout',
};

/** A stand-in browser: records what the clock shows, requests and where it goes. */
function browser(keepAliveStatus = 204) {
    const visitListeners: Array<() => void> = [];
    const state = {
        remaining: null as number | null,
        navigatedTo: [] as string[],
        fetch: vi.fn(async (input: RequestInfo | URL) =>
            new Response(null, { status: String(input) === settings.keepAliveUrl ? keepAliveStatus : 302 }),
        ),
        visit: () => visitListeners.forEach((listener) => listener()),
        listeners: () => visitListeners.length,
    };

    const environment = {
        onRemainingChange: (remaining: number | null) => {
            state.remaining = remaining;
        },
        onVisit: (callback: () => void) => {
            visitListeners.push(callback);

            return () => visitListeners.splice(visitListeners.indexOf(callback), 1);
        },
        fetch: state.fetch as unknown as typeof window.fetch,
        navigate: (url: string) => state.navigatedTo.push(url),
        xsrfToken: () => 'xsrf-cookie-value',
    };

    return { state, environment };
}

describe('startSessionTimeout', () => {
    beforeEach(() => vi.useFakeTimers());
    afterEach(() => vi.useRealTimers());

    it('shows the warning only once the lifetime minus the warning has passed', () => {
        const { state, environment } = browser();
        startSessionTimeout(settings, environment);

        vi.advanceTimersByTime(89_999);
        expect(state.remaining).toBeNull();

        vi.advanceTimersByTime(1);
        expect(state.remaining).toBe(90);
    });

    it('counts the warning down a second at a time', () => {
        const { state, environment } = browser();
        startSessionTimeout(settings, environment);

        vi.advanceTimersByTime(90_000 + 3_000);
        expect(state.remaining).toBe(87);

        vi.advanceTimersByTime(80_000);
        expect(state.remaining).toBe(7);
    });

    it('"Stay signed in" calls the keep-alive, hides the warning and starts the clock again', async () => {
        const { state, environment } = browser();
        const clock = startSessionTimeout(settings, environment);
        vi.advanceTimersByTime(100_000);
        expect(state.remaining).toBe(80);

        await clock.staySignedIn();

        expect(state.fetch).toHaveBeenCalledWith(settings.keepAliveUrl, expect.objectContaining({ credentials: 'same-origin' }));
        expect(state.remaining).toBeNull();

        // Past the original end of the session: still signed in, and the warning comes a full cycle later.
        vi.advanceTimersByTime(89_999);
        expect(state.remaining).toBeNull();
        expect(state.navigatedTo).toEqual([]);
        vi.advanceTimersByTime(1);
        expect(state.remaining).toBe(90);
    });

    it('"Stay signed in" goes to the sign-in page when the session has already gone', async () => {
        const { state, environment } = browser(401);
        const clock = startSessionTimeout(settings, environment);
        vi.advanceTimersByTime(100_000);

        await clock.staySignedIn();

        expect(state.navigatedTo).toEqual([settings.loginUrl]);
    });

    it('signs out with the XSRF header and goes to the sign-in page when the countdown reaches 0', async () => {
        const { state, environment } = browser();
        startSessionTimeout(settings, environment);

        await vi.advanceTimersByTimeAsync(179_999);
        expect(state.fetch).not.toHaveBeenCalled();

        await vi.advanceTimersByTimeAsync(1);
        expect(state.remaining).toBe(0);
        expect(state.fetch).toHaveBeenCalledOnce();
        expect(state.fetch).toHaveBeenCalledWith(settings.logoutUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-XSRF-TOKEN': 'xsrf-cookie-value', 'X-Requested-With': 'XMLHttpRequest' },
        });
        expect(state.navigatedTo).toEqual([settings.loginUrl]);

        // Signing out happens once, not once a second.
        await vi.advanceTimersByTimeAsync(10_000);
        expect(state.fetch).toHaveBeenCalledOnce();
    });

    it('"Sign out now" signs out at once and goes to the sign-in page, even if the request fails', async () => {
        const { state, environment } = browser();
        state.fetch.mockRejectedValueOnce(new TypeError('offline'));
        const clock = startSessionTimeout(settings, environment);
        vi.advanceTimersByTime(95_000);

        await clock.signOut();

        expect(state.fetch).toHaveBeenCalledWith(settings.logoutUrl, expect.objectContaining({ method: 'POST' }));
        expect(state.navigatedTo).toEqual([settings.loginUrl]);
    });

    it('a page visit starts the clock again', () => {
        const { state, environment } = browser();
        startSessionTimeout(settings, environment);

        vi.advanceTimersByTime(85_000);
        state.visit();
        vi.advanceTimersByTime(85_000);
        expect(state.remaining).toBeNull();

        vi.advanceTimersByTime(5_000);
        expect(state.remaining).toBe(90);

        // A visit while the warning shows hides it.
        state.visit();
        expect(state.remaining).toBeNull();
    });

    it('stopping it stops listening for visits and cancels the warning', () => {
        const { state, environment } = browser();
        const clock = startSessionTimeout(settings, environment);
        expect(state.listeners()).toBe(1);

        clock.stop();
        vi.advanceTimersByTime(settings.lifetimeSeconds * 1000 * 2);

        expect(state.listeners()).toBe(0);
        expect(state.remaining).toBeNull();
        expect(state.fetch).not.toHaveBeenCalled();
    });
});

describe('xsrfTokenFrom', () => {
    it('reads and decodes the XSRF-TOKEN cookie', () => {
        expect(xsrfTokenFrom('locale=en; XSRF-TOKEN=abc%3D%3D; other=1')).toBe('abc==');
    });

    it('is empty without the cookie', () => {
        expect(xsrfTokenFrom('locale=en')).toBe('');
    });
});
