import type { router } from '@inertiajs/react';

type VisitOptions = NonNullable<Parameters<typeof router.visit>[1]>;

/**
 * Whether a visit animates the change of page, with the browser's View Transitions API (the animation is in app.css).
 * Only going to another page does: a form submit, another filter or page of the same list, a partial reload and a
 * prefetch stay instant. A visit that passes its own transition callback keeps it. Inertia's Link always sends
 * `viewTransition: false`, so false is no opt-out; browsers without the API just swap the page.
 */
export function animatesPageChange(href: string, options: VisitOptions, current: string): boolean {
    if (options.prefetch || typeof options.viewTransition === 'function') {
        return false;
    }

    if ((options.method ?? 'get') !== 'get' || (options.only?.length ?? 0) > 0 || (options.except?.length ?? 0) > 0) {
        return false;
    }

    const from = new URL(current);
    const to = new URL(href, current);

    return to.origin === from.origin && to.pathname !== from.pathname;
}

/** Inertia's `visitOptions` default: turns the page change animation on for the visits that get one. */
export function pageTransitionOptions(href: string, options: VisitOptions): VisitOptions {
    return animatesPageChange(href, options, window.location.href) ? { viewTransition: true } : {};
}
