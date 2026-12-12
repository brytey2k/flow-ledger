import type { BadgeTone } from '@/components/ui/Badge';

type Translate = (key: string) => string;

/** The colour of each payment request status's pill; any other status is an uncoloured one. */
export const STATUS_TONES: Record<string, BadgeTone> = {
    in_workflow: 'primary',
    approved: 'success',
    disbursed: 'info',
    retired: 'neutral',
    sent_back: 'warning',
    cancelled: 'danger',
    denied: 'danger',
};

/** The colour of each retirement status's pill on an advance's page; any other status is an uncoloured one. */
export const RETIREMENT_STATUS_TONES: Record<string, BadgeTone> = {
    in_workflow: 'primary',
    approved: 'success',
    settled: 'info',
    sent_back: 'warning',
    cancelled: 'danger',
};

/** The colour of each request type's pill; any other type is an uncoloured one. */
export const TYPE_TONES: Record<string, BadgeTone> = {
    advance: 'primary',
    expense: 'warning',
};

/** A snake_case value with its underscores as spaces and each word capitalised, as Blade's ucwords(str_replace()) did. */
export function headline(value: string): string {
    return value.replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
}

/** A translated line under `key`, or `fallback` when there is none. */
function lineOr(t: Translate, key: string, fallback: string): string {
    const line = t(key);

    return line === key ? fallback : line;
}

/** A request or retirement status's name in the page's language. */
export function statusLabel(t: Translate, status: string): string {
    return lineOr(t, `payment_requests.statuses.${status}`, headline(status));
}

/** A request type's name in the page's language: Advance or Expense. */
export function typeLabel(t: Translate, type: string): string {
    return lineOr(t, `payment_requests.types.${type}`, type.charAt(0).toUpperCase() + type.slice(1));
}

/** How a retirement's difference is settled, in the page's language. */
export function differenceTypeLabel(t: Translate, type: string): string {
    return lineOr(t, `payment_requests.difference_types.${type}`, headline(type));
}

/** A disbursement method's name in the page's language. */
export function methodLabel(t: Translate, method: string): string {
    return lineOr(t, `payment_requests.methods.${method}`, headline(method));
}

/** The colour of each payroll deduction request status's pill. */
export const DEDUCTION_STATUS_TONES: Record<string, BadgeTone> = {
    queued: 'neutral',
    pending: 'primary',
    accepted: 'info',
    recovering: 'warning',
    recovered: 'success',
    rejected: 'danger',
    failed: 'danger',
};

/** A payroll deduction request status's name in the page's language. */
export function deductionStatusLabel(t: Translate, status: string): string {
    return lineOr(t, `eazi_hr.deductions.statuses.${status}`, headline(status));
}
