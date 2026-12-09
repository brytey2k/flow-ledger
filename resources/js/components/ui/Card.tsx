import type { ReactNode } from 'react';
import { cn } from '@/lib/cn';

/**
 * A card, as the Blade pages' `sgh-card` drew it. `flush` leaves out the padded content wrapper, for a table (DataTable)
 * or an empty state that space themselves.
 */
export function Card({
    title,
    subtitle,
    actions,
    flush = false,
    className,
    contentClassName,
    children,
}: {
    title?: ReactNode;
    subtitle?: ReactNode;
    actions?: ReactNode;
    flush?: boolean;
    className?: string;
    contentClassName?: string;
    children?: ReactNode;
}) {
    return (
        <div className={cn('sgh-card', flush && 'sgh-card-grid', className)}>
            {(title || actions) && (
                <div className="sgh-card-header">
                    {subtitle ? (
                        <div>
                            {title && <h3 className="sgh-card-title">{title}</h3>}
                            <p className="sgh-card-subtitle">{subtitle}</p>
                        </div>
                    ) : (
                        title && <h3 className="sgh-card-title">{title}</h3>
                    )}
                    {actions && <div className="flex items-center gap-2">{actions}</div>}
                </div>
            )}
            {flush ? children : <div className={cn('sgh-card-content', contentClassName)}>{children}</div>}
        </div>
    );
}
