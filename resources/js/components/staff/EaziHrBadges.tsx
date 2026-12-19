import { Badge } from '@/components/ui/Badge';
import { useTranslation } from '@/lib/i18n';

/** Marks a staff member Eazi HR manages, and one who is no longer active (only Eazi HR suspends or ends employment). */
export function EaziHrBadges({ managedByEaziHr, employmentStatus }: { managedByEaziHr: boolean; employmentStatus: string }) {
    const { t } = useTranslation();

    return (
        <>
            {managedByEaziHr && (
                <Badge size="sm" tone="info">
                    {t('eazi_hr.managed_badge')}
                </Badge>
            )}
            {employmentStatus !== 'active' && (
                <Badge size="sm" tone={employmentStatus === 'terminated' ? 'danger' : 'warning'}>
                    {t(`eazi_hr.statuses.${employmentStatus}`)}
                </Badge>
            )}
        </>
    );
}
