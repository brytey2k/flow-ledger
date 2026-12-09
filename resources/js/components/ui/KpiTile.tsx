import type { ReactNode } from 'react';
import { cn } from '@/lib/cn';

/**
 * A stat tile (label, big number, context line), as <x-kpi-tile> draws it. `tone` colours the context line.
 */
export function KpiTile({
    label,
    value,
    delta,
    tone = 'muted',
    icon,
    footer,
    className,
}: {
    label: ReactNode;
    value: ReactNode;
    delta?: ReactNode;
    tone?: 'up' | 'down' | 'muted';
    icon?: ReactNode;
    footer?: ReactNode;
    className?: string;
}) {
    const toneClass = { up: 'sgh-kpi-up', down: 'text-destructive', muted: 'text-muted-foreground' }[tone];

    return (
        <div className={cn('sgh-card', className)}>
            <div className="sgh-card-body flex flex-col gap-2">
                <div className="flex items-center justify-between">
                    <span className="sgh-kpi-label">{label}</span>
                    {icon && (
                        <span className="inline-flex size-7 items-center justify-center rounded-lg bg-accent text-accent-foreground">
                            {icon}
                        </span>
                    )}
                </div>
                <div className="text-3xl font-semibold text-foreground">{value}</div>
                {delta && <div className={cn('text-sm', toneClass)}>{delta}</div>}
                {footer}
            </div>
        </div>
    );
}
