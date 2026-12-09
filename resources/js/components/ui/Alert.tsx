import type { ReactNode } from 'react';
import { cn } from '@/lib/cn';

export type AlertTone = 'success' | 'danger' | 'warning' | 'info';

/**
 * A notice, as <x-alert> draws it.
 */
export function Alert({
    tone = 'info',
    title,
    icon,
    className,
    children,
}: {
    tone?: AlertTone;
    title?: ReactNode;
    icon?: ReactNode;
    className?: string;
    children?: ReactNode;
}) {
    return (
        <div role={tone === 'danger' ? 'alert' : 'status'} className={cn('sgh-alert', `sgh-alert-${tone}`, className)}>
            {icon && <span className="mt-0.5 shrink-0">{icon}</span>}
            <div className="min-w-0 flex-1">
                {title && <p className="font-medium">{title}</p>}
                {children && <div className={cn(Boolean(title) && 'mt-1')}>{children}</div>}
            </div>
        </div>
    );
}
