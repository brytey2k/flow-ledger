import { IconCreditCardFilled } from '@tabler/icons-react';
import { useTranslation } from '@/lib/i18n';
import type { Shell } from '@/types/inertia';

/** What Eazi billing needs the tenant to know: a payment overdue, the account on hold, or more staff than the plan covers. */
export function BillingNotice({ notice }: { notice: Shell['billing'] }) {
    const { t } = useTranslation();

    if (notice === null) {
        return null;
    }

    return (
        <div className="sgh-container-fixed">
            <div
                className={`sgh-alert ${notice.kind === 'over_limit' ? 'sgh-alert-warning' : 'sgh-alert-danger'} mb-4 flex flex-wrap items-center justify-between gap-3`}
                role="status"
            >
                <span>{notice.message}</span>
                {notice.payUrl !== null && (
                    <a href={notice.payUrl} className="sgh-btn sgh-btn-sm sgh-btn-outline">
                        <IconCreditCardFilled aria-hidden />
                        {t('billing.pay')}
                    </a>
                )}
            </div>
        </div>
    );
}
