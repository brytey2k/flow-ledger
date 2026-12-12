import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';

/**
 * Exports the translations and permission names the React app imports (`php artisan app:export-frontend-data`):
 * once before every build or dev server start, and again whenever a file in lang/ changes.
 */
function exportFrontendData() {
    const run = () => execFileSync('php', ['artisan', 'app:export-frontend-data'], { stdio: 'inherit' });

    return {
        name: 'export-frontend-data',
        buildStart() {
            run();
        },
        configureServer(server) {
            server.watcher.add('lang/**/*.php');
            server.watcher.on('change', (file) => {
                if (/[\\/]lang[\\/].+\.php$/.test(file)) {
                    run();
                }
            });
        },
    };
}

/**
 * Keeps resources/js/generated/data.ts (the page prop types, from app/Http/Inertia/Data) current while the dev server
 * runs. Types only matter to the type check, so builds skip it: production installs lack the dev package it needs.
 */
function pagePropTypes() {
    const run = () => {
        try {
            execFileSync('php', ['artisan', 'typescript:transform', '--quiet'], { stdio: 'inherit' });
        } catch {
            // A half-written PHP file fails the run; the next save runs it again.
        }
    };

    return {
        name: 'page-prop-types',
        apply: 'serve',
        buildStart() {
            run();
        },
        configureServer(server) {
            server.watcher.add('app/Http/Inertia/Data/**/*.php');
            server.watcher.on('change', (file) => {
                if (/[\\/]app[\\/]Http[\\/]Inertia[\\/]Data[\\/].+\.php$/.test(file)) {
                    run();
                }
            });
        },
    };
}

/**
 * Lets the build leave out the Wayfinder route helpers nothing uses. Each route group's generated index.ts ends in a
 * default export built from `Object.assign()` calls, and Rollup has to assume a call has side effects: importing one
 * route from a group would bring in every route under it (the layout's sign-out link, all of sys-admin's routes).
 * The calls only build that default export, so marking them pure drops it, and the groups under it, when no module
 * imports it. TypeScript types the named exports without what those calls merge in, so no code relies on it.
 */
function pureWayfinderGroups() {
    const generated = /[\\/]resources[\\/]js[\\/](routes|actions)[\\/].+\.ts$/;

    return {
        name: 'pure-wayfinder-groups',
        enforce: 'pre',
        transform(code, id) {
            if (!generated.test(id)) {
                return null;
            }

            const plain = code
                // Copies a route onto itself: a no-op, but one Rollup must keep in case another module sees the change.
                .replace(/: Object\.assign\(([\w$]+), \1\)/g, ': $1')
                // Merges a group into the route of the same name: only the default export sees it.
                .replace(/: Object\.assign\(/g, ': /* @__PURE__ */ Object.assign(');

            // The files only define routes: one whose routes nothing here uses need not load with its group.
            return { code: plain, map: null, moduleSideEffects: false };
        },
    };
}

/**
 * Puts the libraries every page loads (React, Inertia, Headless UI and the rest) in a file of their own, apart from the
 * app's code, which changes far more often: a deploy that leaves the libraries as they were leaves that file, and
 * browsers' cached copy of it, as it was. Only what the app's entry imports up front goes in; a library a page loads
 * on demand stays with that page, so no page loads more than it did.
 *
 * Headless UI and the Tabler icons are left where Rollup puts them. Each has one index file that imports every
 * component or icon, so following imports from the entry would reach the ones only some pages use (the combobox and
 * the virtual list behind it, most icons) and load them on every page.
 */
function eagerLibraries(entry) {
    const indexedPackages = /[\\/]node_modules[\\/](@headlessui[\\/]react|@tabler[\\/]icons-react)[\\/]/;
    let eager = null;

    return (id, { getModuleInfo }) => {
        if (eager === null) {
            eager = new Set();
            const queue = [entry];
            while (queue.length > 0) {
                const info = getModuleInfo(queue.pop());
                if (info && !eager.has(info.id) && !indexedPackages.test(info.id)) {
                    eager.add(info.id);
                    queue.push(...info.importedIds);
                }
            }
        }

        if (!eager.has(id)) {
            return undefined;
        }

        // The build's own helpers get a small file of their own: the Blade pages' script uses them too, and would
        // otherwise load the libraries with them.
        if (id === '\0commonjsHelpers.js' || id === '\0vite/preload-helper.js') {
            return 'helpers';
        }

        if (id.includes('/node_modules/')) {
            return 'vendor';
        }

        return undefined;
    };
}

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/css/landing.css', 'resources/js/app.js', 'resources/js/app.tsx'],
            refresh: true,
            fonts: [
                bunny('Geist', {
                    weights: [300, 400, 500, 600, 700],
                    preload: [{ weight: 400 }, { weight: 600 }],
                }),
                bunny('Geist Mono', {
                    weights: [400, 500, 600],
                }),
                // The marketing page's headings (resources/css/landing.css); its body text is Geist, like the app.
                bunny('Space Grotesk', {
                    weights: [500, 600],
                    preload: [{ weight: 600 }],
                }),
            ],
        }),
        exportFrontendData(),
        // Without the `localhost` central domain, which local development adds, so central routes are written once.
        wayfinder({ command: 'TENANCY_CENTRAL_LOCALHOST=false php artisan wayfinder:generate' }),
        pagePropTypes(),
        pureWayfinderGroups(),
        react(),
        tailwindcss(),
    ],
    build: {
        rollupOptions: {
            output: {
                manualChunks: eagerLibraries(fileURLToPath(new URL('./resources/js/app.tsx', import.meta.url))),
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
