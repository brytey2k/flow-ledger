import type { Icon } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { Pagination } from '@/components/ui/Pagination';
import { cn } from '@/lib/cn';
import type { PaginationData } from '@/generated/data';

/**
 * A report's results card: a header with the title and an outlined badge (the period, or how many rows), then the
 * table or the empty state, and the pager when the list is paged.
 */
export function ReportCard({
    title,
    badge,
    pagination,
    children,
}: {
    title: ReactNode;
    badge?: ReactNode;
    pagination?: PaginationData;
    children: ReactNode;
}) {
    return (
        <div className="sgh-card sgh-card-grid">
            <div className="sgh-card-header">
                <h3 className="sgh-card-title">{title}</h3>
                {badge !== undefined && <span className="sgh-badge sgh-badge-sm sgh-badge-outline">{badge}</span>}
            </div>
            {children}
            {pagination && pagination.lastPage > 1 && (
                <div className="sgh-card-footer py-4 px-5 lg:px-7.5">
                    <Pagination pagination={pagination} />
                </div>
            )}
        </div>
    );
}

/**
 * The empty state inside a report's card: an icon (optional), a line, and an optional second, smaller line.
 */
export function ReportEmpty({
    icon: IconComponent,
    iconClassName = 'text-5xl text-muted-foreground mb-3',
    message,
    messageClassName = 'text-sm text-secondary-foreground',
    hint,
    className = 'py-12',
}: {
    icon?: Icon;
    iconClassName?: string;
    message: string;
    messageClassName?: string;
    hint?: string;
    className?: string;
}) {
    return (
        <div className={cn('sgh-card-content flex flex-col items-center justify-center', className)}>
            {IconComponent && <IconComponent className={iconClassName} aria-hidden />}
            <p className={messageClassName}>{message}</p>
            {hint && <p className="text-xs text-secondary-foreground mt-1">{hint}</p>}
        </div>
    );
}

/**
 * A thin bar showing a share, with the percentage beside it.
 */
export function ShareBar({
    percent,
    trackClassName = 'h-1.5 w-24',
    barClassName = 'bg-primary',
    label,
}: {
    percent: number;
    trackClassName?: string;
    barClassName?: string;
    label: ReactNode;
}) {
    return (
        <div className="flex items-center gap-2">
            <div className={cn(trackClassName, 'rounded-full bg-muted overflow-hidden')}>
                <div className={cn('h-full rounded-full', barClassName)} style={{ width: `${percent}%` }} />
            </div>
            {label}
        </div>
    );
}
