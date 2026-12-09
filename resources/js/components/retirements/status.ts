import type { BadgeTone } from '@/components/ui/Badge';

/** A retirement's statuses, in the order the status filter lists them. */
export const RETIREMENT_STATUSES = ['draft', 'in_workflow', 'approved', 'settled', 'sent_back', 'cancelled'] as const;

/** The colour of each status's pill; draft (and anything unknown) is an outlined, uncoloured one. */
export const STATUS_TONES: Record<string, BadgeTone | undefined> = {
    in_workflow: 'primary',
    approved: 'success',
    settled: 'info',
    sent_back: 'warning',
    cancelled: 'danger',
};

/** "in_workflow" → "In Workflow", as the Blade pages printed a status they had no label for. */
export function headline(value: string): string {
    return value
        .split('_')
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
}

/** A status's label: the translated one for the known statuses, the status itself in title case otherwise. */
export function statusLabel(t: (key: string) => string, status: string): string {
    return (RETIREMENT_STATUSES as readonly string[]).includes(status) ? t(`retirements.statuses.${status}`) : headline(status);
}
