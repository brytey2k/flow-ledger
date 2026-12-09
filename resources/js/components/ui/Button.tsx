import { Link } from '@inertiajs/react';
import type { ButtonHTMLAttributes, ComponentProps } from 'react';
import { cn } from '@/lib/cn';

export type ButtonVariant = 'primary' | 'outline' | 'ghost' | 'danger';

interface ButtonStyle {
    variant?: ButtonVariant;
    size?: 'md' | 'sm';
    /** A square button holding only an icon. Give it an aria-label. */
    iconOnly?: boolean;
}

export function buttonClasses({ variant = 'primary', size = 'md', iconOnly = false }: ButtonStyle, className?: string): string {
    return cn('sgh-btn', `sgh-btn-${variant}`, size === 'sm' && 'sgh-btn-sm', iconOnly && 'sgh-btn-icon', className);
}

/**
 * A button styled like the Blade pages' `sgh-btn`. It is `type="button"` unless told otherwise, so it never submits a
 * form by accident.
 */
export function Button({
    variant,
    size,
    iconOnly,
    className,
    type = 'button',
    ...props
}: ButtonStyle & ButtonHTMLAttributes<HTMLButtonElement>) {
    return <button type={type} className={buttonClasses({ variant, size, iconOnly }, className)} {...props} />;
}

/**
 * A link to another Inertia page that looks like a button. For a page that is still Blade, use a plain `<a>` with
 * `buttonClasses()`.
 */
export function ButtonLink({ variant, size, iconOnly, className, ...props }: ButtonStyle & ComponentProps<typeof Link>) {
    return <Link className={buttonClasses({ variant, size, iconOnly }, className)} {...props} />;
}
