/**
 * ApexCharts, as the Blade layout loaded it: the vendored build in public/assets/vendors/apexcharts, put on the page
 * once (script and stylesheet) the first time a chart asks for it. No npm package is involved, so the chart keeps the
 * exact version and look the Blade pages had.
 *
 *     const ApexCharts = await loadApexCharts();
 *     const chart = new ApexCharts(element, options);
 *     await chart.render();
 *     // later: chart.destroy();
 */

/** The parts of an ApexCharts chart the pages use. */
export interface ApexChartInstance {
    render(): Promise<void>;
    destroy(): void;
}

/** The ApexCharts constructor the vendored script puts on `window`. */
export type ApexChartsConstructor = new (element: HTMLElement, options: object) => ApexChartInstance;

declare global {
    interface Window {
        ApexCharts?: ApexChartsConstructor;
    }
}

const SCRIPT_URL = '/assets/vendors/apexcharts/apexcharts.min.js';
const STYLESHEET_URL = '/assets/vendors/apexcharts/apexcharts.css';

let loading: Promise<ApexChartsConstructor> | null = null;

/**
 * Resolves `window.ApexCharts`, loading the vendored script and stylesheet first when the page does not have them yet.
 * Loads once however many charts ask; a failed load may be retried by asking again.
 */
export function loadApexCharts(): Promise<ApexChartsConstructor> {
    if (window.ApexCharts) {
        return Promise.resolve(window.ApexCharts);
    }

    if (loading) {
        return loading;
    }

    if (!document.querySelector(`link[href="${STYLESHEET_URL}"]`)) {
        const stylesheet = document.createElement('link');
        stylesheet.rel = 'stylesheet';
        stylesheet.href = STYLESHEET_URL;
        document.head.appendChild(stylesheet);
    }

    loading = new Promise<ApexChartsConstructor>((resolve, reject) => {
        const script = document.createElement('script');
        script.src = SCRIPT_URL;
        script.async = true;
        script.onload = () => {
            if (window.ApexCharts) {
                resolve(window.ApexCharts);
            } else {
                reject(new Error('ApexCharts loaded but did not define window.ApexCharts.'));
            }
        };
        script.onerror = () => reject(new Error(`Could not load ${SCRIPT_URL}.`));
        document.head.appendChild(script);
    }).catch((error: unknown) => {
        loading = null;
        throw error;
    });

    return loading;
}
