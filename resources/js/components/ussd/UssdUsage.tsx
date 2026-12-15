import { Card } from '@/components/ui/Card';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import type { UssdUsageData, UssdUsageRowData } from '@/generated/data';

/** Sessions per month, by code and, for the shared codes, by tenant too. */
export function UssdUsage({ usage, isShared = false }: { usage: UssdUsageData; isShared?: boolean }) {
    const { t } = useTranslation();

    return (
        <Card title={t('ussd.usage.title')} subtitle={t('ussd.usage.subtitle')} flush>
            {usage.byCode.length === 0 ? (
                <p className="p-8 text-center text-sm text-muted-foreground">{t('ussd.usage.empty')}</p>
            ) : (
                <>
                    <UsageTable heading={t(isShared ? 'ussd.usage.by_code' : 'ussd.usage.code')} months={usage.months} rows={usage.byCode} />
                    {isShared &&
                        (usage.byTenant.length === 0 ? (
                            <p className="p-8 text-center text-sm text-muted-foreground">{t('ussd.usage.empty_tenants')}</p>
                        ) : (
                            <UsageTable heading={t('ussd.usage.by_tenant')} months={usage.months} rows={usage.byTenant} />
                        ))}
                </>
            )}
        </Card>
    );
}

function UsageTable({ heading, months, rows }: { heading: string; months: string[]; rows: UssdUsageRowData[] }) {
    const { number } = useFormatters();

    return (
        <DataTable>
            <thead>
                <tr>
                    <Th className="min-w-[200px]">{heading}</Th>
                    {months.map((month) => (
                        <Th key={month} className="text-end whitespace-nowrap">
                            {month}
                        </Th>
                    ))}
                </tr>
            </thead>
            <tbody>
                {rows.map((row, index) => (
                    <tr key={index}>
                        <td className="text-sm text-foreground">{row.label}</td>
                        {row.sessions.map((sessions, month) => (
                            <td key={months[month]} className="text-end text-sm tabular-nums">
                                {number(sessions)}
                            </td>
                        ))}
                    </tr>
                ))}
            </tbody>
        </DataTable>
    );
}
