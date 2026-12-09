import { Head, Link } from '@inertiajs/react';
import { IconCalculatorFilled } from '@tabler/icons-react';
import { Card } from '@/components/ui/Card';
import { EmptyState } from '@/components/ui/EmptyState';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/cashbook';
import type { CashbookBranchesProps } from '@/generated/data';

export default function Branches({ branches }: CashbookBranchesProps) {
    const { t, tChoice } = useTranslation();

    return (
        <>
            <Head title={t('cashbook.title')} />
            <PageHeader title={t('cashbook.title')} subtitle={t('cashbook.branches.subtitle')} />
            <PageBody>
                <Card
                    title={t('cashbook.branches.card_heading')}
                    flush
                    actions={<span className="sgh-badge sgh-badge-sm sgh-badge-outline">{tChoice('cashbook.branches_count', branches.length)}</span>}
                >
                    {branches.length === 0 ? (
                        <EmptyState icon={IconCalculatorFilled} title={t('cashbook.branches.empty_heading')} subtitle={t('cashbook.branches.empty_subtext')} />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[200px]">{t('common.columns.branch')}</Th>
                                    <Th className="min-w-[140px]">{t('common.columns.level')}</Th>
                                    <th className="min-w-[160px] text-right">
                                        <span className="sgh-table-col justify-end">
                                            <span className="sgh-table-col-label">{t('cashbook.columns.balance')}</span>
                                        </span>
                                    </th>
                                    <th className="min-w-[80px] text-center">
                                        <span className="sgh-table-col justify-center">
                                            <span className="sgh-table-col-label">{t('common.columns.actions')}</span>
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {branches.map((branch) => (
                                    <tr key={branch.id}>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{branch.name}</span>
                                        </td>
                                        <td>
                                            <span className="text-sm text-foreground">{branch.levelName}</span>
                                        </td>
                                        <td className="text-right">
                                            {branch.balance !== null ? (
                                                <span className={cn('text-sm font-medium', branch.isOverdrawn ? 'text-danger' : 'text-success')}>
                                                    {branch.currencySymbol} {branch.balance}
                                                </span>
                                            ) : (
                                                <span className="text-sm text-secondary-foreground">—</span>
                                            )}
                                        </td>
                                        <td className="text-center">
                                            <Link
                                                href={index(branch)}
                                                className="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-primary"
                                                title={t('cashbook.branches.view_cashbook')}
                                                aria-label={`${t('cashbook.branches.view_cashbook')}: ${branch.name}`}
                                            >
                                                <IconCalculatorFilled className="text-lg" aria-hidden />
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </DataTable>
                    )}
                </Card>
            </PageBody>
        </>
    );
}
