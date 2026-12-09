/**
 * Settings kept in the browser, under the same keys the Blade layouts (resources/js/app.js) use, so moving between a
 * Blade page and a React page keeps them.
 */
const THEME_KEY = 'sgh-theme';
const SIDEBAR_COLLAPSED_KEY = 'sgh-sidebar-collapsed';

export type Theme = 'light' | 'dark';

export function currentTheme(): Theme {
    return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
}

export function setTheme(theme: Theme): void {
    document.documentElement.classList.remove('light', 'dark');
    document.documentElement.classList.add(theme);
    write(THEME_KEY, theme);
}

export function isSidebarCollapsed(): boolean {
    return read(SIDEBAR_COLLAPSED_KEY) === '1';
}

export function setSidebarCollapsed(collapsed: boolean): void {
    write(SIDEBAR_COLLAPSED_KEY, collapsed ? '1' : '0');
}

function read(key: string): string | null {
    try {
        return localStorage.getItem(key);
    } catch {
        // localStorage is unavailable (private browsing): fall back to the default.
        return null;
    }
}

function write(key: string, value: string): void {
    try {
        localStorage.setItem(key, value);
    } catch {
        // localStorage is unavailable (private browsing): the setting just won't persist.
    }
}
