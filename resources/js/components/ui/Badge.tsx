import type { ReactNode } from 'react';
import { cn } from '@/lib/cn';

export type BadgeTone = 'neutral' | 'primary' | 'accent' | 'success' | 'warning' | 'danger' | 'info';

/**
 * A status pill, as the Blade pages' `sgh-badge` drew it. With no tone it is an outlined, uncoloured pill.
 */
export function Badge({
    tone,
    outline = tone === undefined,
    size,
    className,
    children,
}: {
    tone?: BadgeTone;
    outline?: boolean;
    size?: 'sm';
    className?: string;
    children: ReactNode;
}) {
    return <span className={cn('sgh-badge', size === 'sm' && 'sgh-badge-sm', tone && `sgh-badge-${tone}`, outline && 'sgh-badge-outline', className)}>{children}</span>;
}
