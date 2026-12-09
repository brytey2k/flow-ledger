import { Head, Link } from '@inertiajs/react';
import { IconChevronRightFilled } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/reports';

/**
 * The top of a report: the "Reports ›" trail, the report's name and what it shows, with its actions (the export
 * links) on the end, as the Blade report pages drew it. Sets the document title too.
 */
export function ReportHeader({
    title,
    description,
    descriptionClassName = 'max-w-2xl',
    actions,
}: {
    title: string;
    description: ReactNode;
    descriptionClassName?: string;
    actions?: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={title} />
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
                    <div className="flex flex-col justify-center gap-2">
                        <div className="flex items-center gap-2 text-sm text-secondary-foreground">
                            <Link href={index()} className="hover:text-primary">
                                {t('reports.title')}
                            </Link>
                            <IconChevronRightFilled className="text-xs" aria-hidden />
                            <span>{title}</span>
                        </div>
                        <h1 className="text-xl font-medium leading-none text-mono">{title}</h1>
                        <p className={`text-sm text-secondary-foreground ${descriptionClassName}`.trim()}>{description}</p>
                    </div>
                    {actions}
                </div>
            </div>
        </>
    );
}

/**
 * The column a report's cards sit in, below its header.
 */
export function ReportBody({ children }: { children: ReactNode }) {
    return (
        <div className="sgh-container-fixed">
            <div className="grid gap-5 lg:gap-7.5">{children}</div>
        </div>
    );
}
