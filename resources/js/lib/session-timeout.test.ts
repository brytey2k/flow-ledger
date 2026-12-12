import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { RENEWED_AT_KEY, SIGN_OUT_MARGIN_SECONDS, type SessionTimeoutSettings, startSessionTimeout, xsrfTokenFrom } from './session-timeout';

const settings: SessionTimeoutSettings = {
    lifetimeSeconds: 180,
    warnSeconds: 90,
    keepAliveUrl: '/session/keep-alive',
    loginUrl: '/login',
    logoutUrl: '/logout',
};

/** When the warning shows and when the countdown ends, in ms after a renewal. */
const countdownEndsAt = (settings.lifetimeSeconds - SIGN_OUT_MARGIN_SECONDS) * 1000;
const warningAt = countdownEndsAt - settings.warnSeconds * 1000;

type Storage = Pick<globalThis.Storage, 'getItem' | 'setItem'>;

/** localStorage shared by the tabs of one site, which, like the browser, tells every tab but the writer. */
function sharedStorage() {
    const values = new Map<string, string>();
    const tabs = new Set<(key: string, value: string) => void>();

    return {
        values,
        forTab(onStorageEvent: (key: string, value: string) => void, { deliverEvents = true } = {}): Storage {
            if (deliverEvents) {
                tabs.add(onStorageEvent);
            }

            return {
                getItem: (key) => values.get(key) ?? null,
                setItem: (key, value) => {
                    values.set(key, value);
                    tabs.forEach((tab) => tab !== onStorageEvent && tab(key, value));
                },
            };
        },
    };
}

/** A stand-in browser tab: records what the clock shows, requests and where it goes. */
function browserTab({
    keepAliveStatus = 204,
    shared = sharedStorage(),
    storage,
    deliverEvents = true,
}: { keepAliveStatus?: number; shared?: ReturnType<typeof sharedStorage>; storage?: Storage | null; deliverEvents?: boolean } = {}) {
    const visitListeners: Array<(requestedAt: number) => void> = [];
    const renewalListeners: Array<(renewedAt: number) => void> = [];
    const visibleListeners: Array<() => void> = [];
    const state = {
        remaining: null as number | null,
        navigatedTo: [] as string[],
        fetch: vi.fn(async (input: RequestInfo | URL) =>
            new Response(null, { status: String(input) === settings.keepAliveUrl ? keepAliveStatus : 302 }),
        ),
        /** A page visit the server answered, requested at `requestedAt` (default: just now). */
        visit: (requestedAt = Date.now()) => visitListeners.forEach((listener) => listener(requestedAt)),
        comeBackIntoView: () => visibleListeners.forEach((listener) => listener()),
        listeners: () => visitListeners.length + renewalListeners.length + visibleListeners.length,
        postedLogout: () => state.fetch.mock.calls.some(([url]) => String(url) === settings.logoutUrl),
    };
    const onStorageEvent = (key: string, value: string) => {
        if (key === RENEWED_AT_KEY) {
            renewalListeners.forEach((listener) => listener(Number(value)));
        }
    };

    const subscribe =
        <T>(listeners: T[]) =>
        (callback: T) => {
            listeners.push(callback);

            return () => listeners.splice(listeners.indexOf(callback), 1);
        };

    const environment = {
        onRemainingChange: (remaining: number | null) => {
            state.remaining = remaining;
        },
        onVisit: subscribe(visitListeners),
        onOtherTabRenewal: subscribe(renewalListeners),
        onVisible: subscribe(visibleListeners),
        storage: storage === undefined ? shared.forTab(onStorageEvent, { deliverEvents }) : storage,
        now: () => Date.now(),
        fetch: state.fetch as unknown as typeof window.fetch,
        navigate: (url: string) => state.navigatedTo.push(url),
        xsrfToken: () => 'xsrf-cookie-value',
    };

    return { state, environment };
}

describe('startSessionTimeout', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date('2026-12-12T09:00:00Z'));
    });
    afterEach(() => vi.useRealTimers());

    it('shows the warning only once the countdown is within the warning time', () => {
        const { state, environment } = browserTab();
        startSessionTimeout(settings, environment);

        vi.advanceTimersByTime(warningAt - 1000);
        expect(state.remaining).toBeNull();

        vi.advanceTimersByTime(1000);
        expect(state.remaining).toBe(90);
    });

    it('counts the warning down a second at a time', () => {
        const { state, environment } = browserTab();
        startSessionTimeout(settings, environment);

        vi.advanceTimersByTime(warningAt + 3_000);
        expect(state.remaining).toBe(87);

        vi.advanceTimersByTime(80_000);
        expect(state.remaining).toBe(7);
    });

    it('works out the time left from the deadline, so slowed timers in a background tab do not fall behind', () => {
        const { state, environment } = browserTab();
        startSessionTimeout(settings, environment);

        // The browser held this tab's timers back for two minutes; the wall clock moved on.
        vi.setSystemTime(Date.now() + 120_000);
        vi.advanceTimersByTime(1_000);

        expect(state.remaining).toBe(settings.lifetimeSeconds - SIGN_OUT_MARGIN_SECONDS - 121);
    });

    it('signs out with the XSRF header a few seconds before the server would end the session', async () => {
        const { state, environment } = browserTab();
        startSessionTimeout(settings, environment);

        await vi.advanceTimersByTimeAsync(countdownEndsAt - 1);
        expect(state.fetch).not.toHaveBeenCalled();

        await vi.advanceTimersByTimeAsync(1);
        expect(countdownEndsAt).toBe((settings.lifetimeSeconds - 5) * 1000);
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

    it('"Stay signed in" calls the keep-alive, hides the warning and starts the clock again', async () => {
        const { state, environment } = browserTab();
        const clock = startSessionTimeout(settings, environment);
        vi.advanceTimersByTime(warningAt + 10_000);
        expect(state.remaining).toBe(80);

        await clock.staySignedIn();

        expect(state.fetch).toHaveBeenCalledWith(settings.keepAliveUrl, expect.objectContaining({ credentials: 'same-origin' }));
        expect(state.remaining).toBeNull();

        // Past the original end of the session: still signed in, and the warning comes a full cycle later.
        vi.advanceTimersByTime(warningAt - 1000);
        expect(state.remaining).toBeNull();
        expect(state.navigatedTo).toEqual([]);
        vi.advanceTimersByTime(1000);
        expect(state.remaining).toBe(90);
    });

    it.each([200, 401, 419])('"Stay signed in" counts only a 204 as alive: a %i goes to the sign-in page', async (status) => {
        const { state, environment } = browserTab({ keepAliveStatus: status });
        const clock = startSessionTimeout(settings, environment);
        vi.advanceTimersByTime(warningAt + 10_000);

        await clock.staySignedIn();

        expect(state.navigatedTo).toEqual([settings.loginUrl]);
        await vi.advanceTimersByTimeAsync(countdownEndsAt);
        expect(state.postedLogout()).toBe(false);
    });

    it('"Sign out now" signs out at once and goes to the sign-in page, even if the request fails', async () => {
        const { state, environment } = browserTab();
        state.fetch.mockRejectedValueOnce(new TypeError('offline'));
        const clock = startSessionTimeout(settings, environment);
        vi.advanceTimersByTime(warningAt + 5_000);

        await clock.signOut();

        expect(state.fetch).toHaveBeenCalledWith(settings.logoutUrl, expect.objectContaining({ method: 'POST' }));
        expect(state.navigatedTo).toEqual([settings.loginUrl]);
    });

    it('a page visit starts the clock again', () => {
        const { state, environment } = browserTab();
        startSessionTimeout(settings, environment);

        vi.advanceTimersByTime(warningAt - 5_000);
        state.visit();
        vi.advanceTimersByTime(warningAt - 5_000);
        expect(state.remaining).toBeNull();

        vi.advanceTimersByTime(5_000);
        expect(state.remaining).toBe(90);

        // A visit while the warning shows hides it.
        state.visit();
        expect(state.remaining).toBeNull();
    });

    it('counts a slow visit from when it was requested, not from when its answer arrived', () => {
        const { state, environment } = browserTab();
        startSessionTimeout(settings, environment);

        vi.advanceTimersByTime(60_000);
        const requestedAt = Date.now();
        // The server took 30 s to answer.
        vi.advanceTimersByTime(30_000);
        state.visit(requestedAt);

        vi.advanceTimersByTime(warningAt - 30_000 - 1000);
        expect(state.remaining).toBeNull();
        vi.advanceTimersByTime(1000);
        expect(state.remaining).toBe(90);
    });

    it('counts "Stay signed in" from when the keep-alive was requested', async () => {
        const { state, environment } = browserTab();
        let answer: (response: Response) => void = () => undefined;
        state.fetch.mockImplementationOnce(() => new Promise<Response>((resolve) => (answer = resolve)));
        const clock = startSessionTimeout(settings, environment);
        vi.advanceTimersByTime(warningAt + 1_000);

        const staying = clock.staySignedIn();
        const requestedAt = Date.now();
        await vi.advanceTimersByTimeAsync(20_000);
        answer(new Response(null, { status: 204 }));
        await staying;

        expect(state.remaining).toBeNull();
        vi.advanceTimersByTime(warningAt - 20_000 - 1000);
        expect(state.remaining).toBeNull();
        vi.advanceTimersByTime(1000);
        expect(Date.now() - requestedAt).toBe(warningAt);
        expect(state.remaining).toBe(90);
    });

    it('counts the first page from when it was requested', () => {
        const { state, environment } = browserTab();
        startSessionTimeout(settings, { ...environment, pageRequestedAt: Date.now() - 20_000 });

        vi.advanceTimersByTime(warningAt - 20_000);
        expect(state.remaining).toBe(90);
    });

    it('an older answer never moves the clock back', () => {
        const { state, environment } = browserTab();
        startSessionTimeout(settings, environment);
        const startedAt = Date.now();

        vi.advanceTimersByTime(60_000);
        state.visit();
        state.visit(startedAt + 10_000);

        vi.advanceTimersByTime(warningAt - 1000);
        expect(state.remaining).toBeNull();
    });

    it('stopping it stops listening and cancels the warning', () => {
        const { state, environment } = browserTab();
        const clock = startSessionTimeout(settings, environment);
        expect(state.listeners()).toBe(3);

        clock.stop();
        vi.advanceTimersByTime(settings.lifetimeSeconds * 1000 * 2);

        expect(state.listeners()).toBe(0);
        expect(state.remaining).toBeNull();
        expect(state.fetch).not.toHaveBeenCalled();
    });

    describe('across tabs', () => {
        it('shares each renewal: the page load, every visit and "Stay signed in"', async () => {
            const shared = sharedStorage();
            const { state, environment } = browserTab({ shared });
            const clock = startSessionTimeout(settings, environment);
            expect(shared.values.get(RENEWED_AT_KEY)).toBe(String(Date.now()));

            vi.advanceTimersByTime(30_000);
            state.visit();
            expect(shared.values.get(RENEWED_AT_KEY)).toBe(String(Date.now()));

            vi.advanceTimersByTime(warningAt + 1_000);
            await clock.staySignedIn();
            expect(shared.values.get(RENEWED_AT_KEY)).toBe(String(Date.now()));
        });

        it('adopts a later renewal from another tab, which hides the warning', () => {
            const shared = sharedStorage();
            const idle = browserTab({ shared });
            const working = browserTab({ shared });
            startSessionTimeout(settings, idle.environment);
            startSessionTimeout(settings, working.environment);

            vi.advanceTimersByTime(warningAt);
            expect(idle.state.remaining).toBe(90);

            working.state.visit();

            expect(idle.state.remaining).toBeNull();
            vi.advanceTimersByTime(warningAt - 1000);
            expect(idle.state.remaining).toBeNull();
        });

        it('ignores an older renewal from another tab', () => {
            const { state, environment } = browserTab({ storage: null });
            const renewalListeners: Array<(renewedAt: number) => void> = [];
            startSessionTimeout(settings, {
                ...environment,
                onOtherTabRenewal: (callback) => {
                    renewalListeners.push(callback);

                    return () => undefined;
                },
            });
            const startedAt = Date.now();

            vi.advanceTimersByTime(warningAt + 10_000);
            renewalListeners.forEach((listener) => listener(startedAt - 60_000));

            expect(state.remaining).toBe(80);
        });

        it('carries on at zero when another tab renewed and the storage event never arrived', async () => {
            const shared = sharedStorage();
            const idle = browserTab({ shared, deliverEvents: false });
            const working = browserTab({ shared });
            startSessionTimeout(settings, idle.environment);

            await vi.advanceTimersByTimeAsync(60_000);
            startSessionTimeout(settings, working.environment);

            await vi.advanceTimersByTimeAsync(countdownEndsAt - 60_000);

            expect(idle.state.postedLogout()).toBe(false);
            expect(idle.state.navigatedTo).toEqual([]);
            // It now counts from the other tab's renewal, 60 s after its own: 60 s are left.
            expect(idle.state.remaining).toBe(60);
        });

        it('looks at the shared time again when the tab comes back into view', () => {
            const shared = sharedStorage();
            const idle = browserTab({ shared, deliverEvents: false });
            const working = browserTab({ shared });
            startSessionTimeout(settings, idle.environment);

            vi.advanceTimersByTime(warningAt + 1_000);
            startSessionTimeout(settings, working.environment);
            expect(idle.state.remaining).toBe(89);

            idle.state.comeBackIntoView();

            expect(idle.state.remaining).toBeNull();
        });

        it('an idle tab never signs out someone moving between pages in another', async () => {
            const shared = sharedStorage();
            const idle = browserTab({ shared });
            const working = browserTab({ shared });
            startSessionTimeout(settings, idle.environment);
            startSessionTimeout(settings, working.environment);

            for (let minute = 0; minute < 10; minute++) {
                await vi.advanceTimersByTimeAsync(60_000);
                working.state.visit();
            }

            expect(idle.state.postedLogout()).toBe(false);
            expect(idle.state.navigatedTo).toEqual([]);
            expect(idle.state.remaining).toBeNull();
        });

        it.each([
            ['no storage', null],
            [
                'storage that throws',
                {
                    getItem: () => {
                        throw new Error('blocked');
                    },
                    setItem: () => {
                        throw new Error('blocked');
                    },
                },
            ],
        ])('with %s, the tab counts on its own clock', async (_name, storage) => {
            const { state, environment } = browserTab({ storage });
            startSessionTimeout(settings, environment);

            await vi.advanceTimersByTimeAsync(warningAt);
            expect(state.remaining).toBe(90);

            await vi.advanceTimersByTimeAsync(countdownEndsAt - warningAt);
            expect(state.postedLogout()).toBe(true);
            expect(state.navigatedTo).toEqual([settings.loginUrl]);
        });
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
