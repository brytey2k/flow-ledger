import { Link } from '@inertiajs/react';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { ShareBar } from './ReportCard';
import type { ReportSpendRowData } from '@/generated/data';

/**
 * The table of a spend report (Expenditure Summary, Top Spenders): each group, its requests and spend linking to the
 * breakdown, and its share of the total. `ranked` adds the Top Spenders' rank column and its wider share bar.
 */
export function SpendTable({
    rows,
    groupLabel,
    totalLabel,
    shareLabel,
    totalCount,
    grandTotal,
    ranked = false,
}: {
    rows: ReportSpendRowData[];
    groupLabel: string;
    totalLabel: string;
    shareLabel: string;
    totalCount: number;
    grandTotal: string;
    ranked?: boolean;
}) {
    const { t } = useTranslation();
    const { number } = useFormatters();

    return (
        <DataTable>
            <thead>
                <tr>
                    {ranked && <Th className="min-w-[50px]">{t('reports.top_spenders.rank')}</Th>}
                    <Th className="min-w-[200px]">{groupLabel}</Th>
                    <Th className="min-w-[100px]">{t('reports.columns.requests')}</Th>
                    <Th className="min-w-[150px]">{totalLabel}</Th>
                    <Th className={ranked ? 'min-w-[180px]' : 'min-w-[120px]'}>{shareLabel}</Th>
                </tr>
            </thead>
            <tbody>
                {rows.map((row, index) => (
                    <tr key={row.breakdownUrl}>
                        {ranked && (
                            <td>
                                <span className={`text-sm font-bold ${index === 0 ? 'text-warning' : 'text-secondary-foreground'}`}>#{index + 1}</span>
                            </td>
                        )}
                        <td>
                            <Link href={row.breakdownUrl} className="text-sm font-medium text-mono hover:text-primary hover:underline">
                                {row.label}
                            </Link>
                        </td>
                        <td>
                            <Link href={row.breakdownUrl} className="text-sm font-semibold text-primary hover:underline">
                                {number(row.count)}
                            </Link>
                        </td>
                        <td>
                            <span className={`text-sm ${ranked ? 'font-semibold' : 'font-medium'} text-mono`}>{row.total}</span>
                        </td>
                        <td>
                            <ShareBar
                                percent={row.percent}
                                trackClassName={ranked ? 'h-1.5 w-28' : 'h-1.5 w-24'}
                                label={<span className="text-xs text-secondary-foreground">{t('reports.percent', { value: row.percent })}</span>}
                            />
                        </td>
                    </tr>
                ))}
            </tbody>
            <tfoot>
                <tr className="bg-muted/30">
                    {ranked && <td></td>}
                    <td className={ranked ? 'text-sm font-semibold' : 'text-sm font-semibold text-mono'}>{t('reports.total')}</td>
                    <td className="text-sm font-semibold">{number(totalCount)}</td>
                    <td className="text-sm font-semibold text-mono">{grandTotal}</td>
                    <td></td>
                </tr>
            </tfoot>
        </DataTable>
    );
}
