import { IconBuildingBank } from '@tabler/icons-react';
import { ExportButtons } from '@/components/reports/ExportButtons';
import { ReportCard, ReportEmpty } from '@/components/reports/ReportCard';
import { BranchFilter, DateRangeFilters, ReportFilters, SelectFilter } from '@/components/reports/ReportFilters';
import { ReportBody, ReportHeader } from '@/components/reports/ReportHeader';
import { humanize, translateOr } from '@/components/reports/reportFormat';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { disbursementRegister } from '@/routes/reports';
import { disbursementRegister as exportRoute } from '@/routes/reports/export';
import type { DisbursementRegisterProps } from '@/generated/data';

export default function DisbursementRegister({ dateFrom, dateTo, branches, branchId, method, methods, disbursements, pagination }: DisbursementRegisterProps) {
    const { t } = useTranslation();
    const { date } = useFormatters();
    const methodLabel = (value: string): string => translateOr(t, `reports.methods.${value}`, humanize(value));

    return (
        <>
            <ReportHeader
                title={t('reports.disbursement_register.title')}
                description={t('reports.disbursement_register.description')}
                actions={<ExportButtons route={exportRoute} />}
            />
            <ReportBody>
                <ReportFilters action={disbursementRegister.url()}>
                    <DateRangeFilters dateFrom={dateFrom} dateTo={dateTo} />
                    <BranchFilter branches={branches} branchId={branchId} />
                    <SelectFilter
                        name="method"
                        label={t('reports.filters.method')}
                        value={method}
                        allLabel={t('reports.filters.all_methods')}
                        options={methods.map((value) => ({ value, label: methodLabel(value) }))}
                    />
                </ReportFilters>

                <ReportCard title={t('reports.disbursement_register.card_title')} badge={t('reports.records', { count: pagination.total })} pagination={disbursements.length > 0 ? pagination : undefined}>
                    {disbursements.length === 0 ? (
                        <ReportEmpty icon={IconBuildingBank} message={t('reports.disbursement_register.empty')} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[60px]">{t('reports.columns.number')}</Th>
                                    <Th className="min-w-[150px]">{t('reports.columns.staff')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.columns.branch')}</Th>
                                    <Th className="min-w-[80px]">{t('reports.columns.type')}</Th>
                                    <Th className="min-w-[130px]">{t('reports.columns.amount')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.filters.method')}</Th>
                                    <Th className="min-w-[140px]">{t('reports.disbursement_register.reference')}</Th>
                                    <Th className="min-w-[130px]">{t('reports.disbursement_register.disbursed_by')}</Th>
                                    <Th className="min-w-[120px]">{t('reports.columns.date')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {disbursements.map((row) => (
                                    <tr key={row.id}>
                                        <td>
                                            <span className="text-sm text-secondary-foreground">#{row.id}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{row.staffName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.branchName ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className={`sgh-badge sgh-badge-sm ${row.type === 'advance' ? 'sgh-badge-primary' : 'sgh-badge-warning'}`}>
                                                {translateOr(t, `reports.types.${row.type}`, humanize(row.type))}
                                            </span>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium text-mono">
                                                {row.currencySymbol} {row.amount}
                                            </span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.method ? methodLabel(row.method) : '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground font-mono">{row.reference ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.disbursedBy ?? '—'}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{row.disbursedAt ? date(row.disbursedAt) : '—'}</span>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </DataTable>
                    )}
                </ReportCard>
            </ReportBody>
        </>
    );
}
