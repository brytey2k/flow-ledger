import { createInertiaApp, router } from '@inertiajs/react';
import type { ComponentType } from 'react';
import { createRoot } from 'react-dom/client';
import type { SharedProps } from '@/types/inertia';
import { AppLayout } from '@/layouts/AppLayout';
import { AuthLayout } from '@/layouts/AuthLayout';
import { applyDocumentLocale, loadLocale } from '@/lib/i18n';
import { pageTransitionOptions } from '@/lib/page-transitions';

const pages = import.meta.glob<{ default: ComponentType }>('./pages/**/*.tsx');

/** Pages under these folders are staff pages: they get the app layout unless they set their own `layout`. */
const STAFF_AREAS = ['Tenant/', 'Landlord/'];

/** Pages under this folder are the signed-out pages (sign-in, passwords, the two-step code): they get the auth layout. */
const GUEST_AREA = 'Auth/';

void createInertiaApp({
    title: (title) => {
        const appName = document.querySelector<HTMLMetaElement>('meta[name="application-name"]')?.content ?? 'Flow Ledger';

        return title ? `${title} - ${appName}` : appName;
    },
    resolve: (name) => {
        const page = pages[`./pages/${name}.tsx`];
        if (!page) {
            throw new Error(`Inertia page not found: resources/js/pages/${name}.tsx`);
        }

        return page().then((module) => module.default);
    },
    // Persistent: the sidebar keeps its state and scroll position between visits.
    layout: (name) => (STAFF_AREAS.some((area) => name.startsWith(area)) ? AppLayout : name.startsWith(GUEST_AREA) ? AuthLayout : null),
    setup({ el, App, props }) {
        if (!el) {
            throw new Error('The Inertia root element is missing from the page.');
        }

        const { locale } = props.initialPage.props as unknown as SharedProps;
        applyDocumentLocale(locale.htmlLang, locale.direction);

        // Render the first page in its own language, not keys that flip to text a moment later.
        void loadLocale(locale.code).then(() => createRoot(el).render(<App {...props} />));
    },
    // Going to another page animates the change: the content area fades and slides in (app.css), the shell stays.
    defaults: {
        visitOptions: pageTransitionOptions,
    },
    progress: {
        delay: 250,
        color: 'var(--primary)',
        showSpinner: false,
    },
    strictMode: true,
});

// After the language is switched, a visit brings back pages in the new locale: keep <html lang dir> in step.
// `success` covers every visit, including the redirect back to the same page (a replace, which fires no `navigate`);
// `navigate` covers going back and forward through history.
const followPageLocale = (page: { props: unknown }) => {
    const { locale } = page.props as SharedProps;

    applyDocumentLocale(locale.htmlLang, locale.direction);
};
router.on('success', (event) => followPageLocale(event.detail.page));
router.on('navigate', (event) => followPageLocale(event.detail.page));
