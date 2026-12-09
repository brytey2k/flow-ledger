import type { BadgeTone } from '@/components/ui/Badge';

/** The colour of each workflow template type's pill on the template pages; any other type is an uncoloured one. */
export const TEMPLATE_TYPE_TONES: Record<string, BadgeTone> = {
    advance: 'primary',
    expense: 'success',
    retirement: 'warning',
};

/** The translation key of each type's name. */
const TYPE_LABEL_KEYS: Record<string, string> = {
    advance: 'workflows.fields.type_advance',
    expense: 'workflows.fields.type_expense',
    retirement: 'workflows.fields.type_retirement',
};

/**
 * A request or template type's name: advance, expense or retirement in the page's language, any other with its first
 * letter capitalised, as the Blade pages' ucfirst() showed it.
 */
export function typeLabel(type: string, t: (key: string) => string): string {
    const key = TYPE_LABEL_KEYS[type];

    return key ? t(key) : type.charAt(0).toUpperCase() + type.slice(1);
}
