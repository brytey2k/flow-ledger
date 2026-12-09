import type { ReactNode } from 'react';

/**
 * The title row at the top of a page, with its actions on the end, as the Blade pages drew it.
 */
export function PageHeader({ title, subtitle, actions }: { title: ReactNode; subtitle?: ReactNode; actions?: ReactNode }) {
    return (
        <div className="sgh-container-fixed">
            <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
                <div className="flex flex-col justify-center gap-2">
                    <h1 className="text-xl font-medium leading-none text-mono">{title}</h1>
                    {subtitle && <div className="flex items-center gap-2 text-sm font-normal text-secondary-foreground">{subtitle}</div>}
                </div>
                {actions && <div className="flex flex-wrap items-center gap-2.5">{actions}</div>}
            </div>
        </div>
    );
}

/**
 * The column a page's cards sit in, below the PageHeader. `top` (a filter form, say) sits above the cards' grid.
 */
export function PageBody({ top, children }: { top?: ReactNode; children: ReactNode }) {
    return (
        <div className="sgh-container-fixed">
            {top}
            <div className="grid gap-5 lg:gap-7.5">{children}</div>
        </div>
    );
}
