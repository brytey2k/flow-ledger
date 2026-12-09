import { type Icon, IconInfoCircleFilled } from '@tabler/icons-react';
import type { ReactNode } from 'react';

/**
 * What a list's card shows while it has nothing in it, as the Blade index pages drew it.
 */
export function EmptyState({ title, subtitle, action, icon: EmptyIcon = IconInfoCircleFilled }: { title: ReactNode; subtitle?: ReactNode; action?: ReactNode; icon?: Icon }) {
    return (
        <div className="sgh-card-content flex flex-col gap-4 p-5 lg:p-7.5 lg:pt-4">
            <div className="flex flex-col items-center justify-center py-12">
                <EmptyIcon className="mb-4 text-6xl text-muted-foreground" aria-hidden />
                <h3 className="mb-2 text-lg font-medium text-foreground">{title}</h3>
                {subtitle && <p className="mb-4 text-sm text-secondary-foreground">{subtitle}</p>}
                {action}
            </div>
        </div>
    );
}
