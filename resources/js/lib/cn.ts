/**
 * Joins the class names that are set, skipping false, null and undefined.
 */
export function cn(...classes: (string | false | null | undefined)[]): string {
    return classes.filter(Boolean).join(' ');
}
