import { useTranslation } from '@/lib/i18n';
import type { CashCountData } from '@/generated/data';

/**
 * How far a cash count was off the cashbook, as the history list's Difference column shows it: "Balanced", or the
 * surplus or deficit with its sign.
 */
export function CashCountDifferenceBadge({ cashCount, symbol }: { cashCount: CashCountData; symbol: string }) {
    const { t } = useTranslation();

    if (cashCount.status === 'equal') {
        return <span className="badge badge-sm sgh-badge sgh-badge-success">{t('cash_count.status.equal')}</span>;
    }

    if (cashCount.status === 'surplus') {
        return (
            <span className="badge badge-sm sgh-badge sgh-badge-warning">
                +{symbol} {cashCount.difference}
            </span>
        );
    }

    return (
        <span className="badge badge-sm sgh-badge sgh-badge-danger">
            −{symbol} {cashCount.difference}
        </span>
    );
}
