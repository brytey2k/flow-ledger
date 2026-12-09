import type { ReactNode, ThHTMLAttributes } from 'react';
import { cn } from '@/lib/cn';

/**
 * A table filling a card, as the Blade index pages drew it: `sgh-card-table` around a horizontally scrolling frame.
 * Pass <thead> and <tbody> as children; head cells are <Th>.
 */
export function DataTable({ className, children }: { className?: string; children: ReactNode }) {
    return (
        <div className="sgh-card-table">
            <div className="sgh-scrollable-x-auto border-b border-border">
                <table className={cn('sgh-table sgh-table-border', className)}>{children}</table>
            </div>
        </div>
    );
}

/**
 * A column heading, in the Blade tables' `sgh-table-col` label. `sortSlot` keeps the empty `sgh-table-col-sort` mark
 * some Blade tables put after the label (with the space before it, where a narrow heading wraps), which takes up room.
 * `colClassName` adds classes to the `sgh-table-col` span.
 */
export function Th({
    className,
    children,
    sortSlot = false,
    colClassName,
    ...props
}: ThHTMLAttributes<HTMLTableCellElement> & { sortSlot?: boolean; colClassName?: string }) {
    return (
        <th className={className} {...props}>
            <span className={cn('sgh-table-col', colClassName)}>
                <span className="sgh-table-col-label">{children}</span>
                {sortSlot && (
                    <>
                        {' '}
                        <span className="sgh-table-col-sort" />
                    </>
                )}
            </span>
        </th>
    );
}
