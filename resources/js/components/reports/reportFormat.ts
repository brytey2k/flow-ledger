/** The badge colour of each request status, as the Blade report pages coloured them. */
export const STATUS_BADGES: Record<string, string> = {
    draft: 'sgh-badge-outline',
    in_workflow: 'sgh-badge-primary',
    approved: 'sgh-badge-success',
    disbursed: 'sgh-badge-info',
    retired: 'sgh-badge-neutral',
    sent_back: 'sgh-badge-warning',
    cancelled: 'sgh-badge-danger',
    denied: 'sgh-badge-danger',
    settled: 'sgh-badge-success',
};

/** A value in words, as PHP's ucwords(str_replace('_', ' ', ...)) wrote it: "in_workflow" → "In Workflow". */
export function humanize(value: string): string {
    return value.replace(/_/g, ' ').replace(/(^|\s)(\S)/g, (_match, space: string, letter: string) => space + letter.toUpperCase());
}

/**
 * The line for `key`, or `fallback` when there is none (the translator gives back the key itself).
 */
export function translateOr(t: (key: string) => string, key: string, fallback: string): string {
    const line = t(key);

    return line === key ? fallback : line;
}
