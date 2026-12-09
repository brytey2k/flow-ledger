import { Head, Link } from '@inertiajs/react';
import { IconCalculatorFilled, IconCurrencyDollar, IconEditFilled, IconPlusFilled, IconTrashFilled } from '@tabler/icons-react';
import { Badge } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { EmptyState } from '@/components/ui/EmptyState';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { create, destroy, edit, index } from '@/routes/currencies';
import { index as denominationsIndex } from '@/routes/currency/denominations';
import type { CurrenciesIndexProps } from '@/generated/data';

export default function Index({ currencies, query, can }: CurrenciesIndexProps) {
    const { t, tChoice } = useTranslation();
    const { date, time } = useFormatters();

    const addButton = (label: string) =>
        can.create && (
            <Link className="sgh-btn sgh-btn-primary" href={create()}>
                <IconPlusFilled aria-hidden />
                {label}
            </Link>
        );

    return (
        <>
            <Head title={t('currencies.title')} />
            <PageHeader title={t('currencies.title')} subtitle={t('currencies.subtitle')} actions={addButton(t('currencies.add_new'))} />
            <PageBody top={<IndexFilters action={index.url()} query={query} searchPlaceholder={t('currencies.search_placeholder')} />}>
                <Card
                    title={t('currencies.all')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('currencies.count', currencies.length)}
                        </Badge>
                    }
                >
                    {currencies.length === 0 ? (
                        <EmptyState
                            icon={IconCurrencyDollar}
                            title={t('currencies.empty.heading')}
                            subtitle={t('currencies.empty.subtext')}
                            action={addButton(t('currencies.buttons.add'))}
                        />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[250px]" sortSlot>
                                        {t('common.columns.name')}
                                    </Th>
                                    <Th className="min-w-[120px]" sortSlot>
                                        {t('common.columns.code')}
                                    </Th>
                                    <Th className="min-w-[100px]" sortSlot>
                                        {t('common.columns.symbol')}
                                    </Th>
                                    <Th className="min-w-[150px]" sortSlot>
                                        {t('common.columns.created')}
                                    </Th>
                                    <Th className="min-w-[100px] text-center">{t('common.columns.actions')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {currencies.map((currency) => (
                                    <tr key={currency.id}>
                                        <td>
                                            <span className="text-sm font-medium leading-none text-mono">{currency.name}</span>
                                        </td>
                                        <td>
                                            <Badge size="sm" outline>
                                                {currency.shortName}
                                            </Badge>
                                        </td>
                                        <td>
                                            <span className="text-sm font-medium text-foreground">{currency.symbol}</span>
                                        </td>
                                        <td>
                                            {currency.createdAt && (
                                                <div className="flex flex-col gap-0.5">
                                                    <span className="text-sm text-foreground">{date(currency.createdAt)}</span>
                                                    <span className="text-2sm text-secondary-foreground">{time(currency.createdAt)}</span>
                                                </div>
                                            )}
                                        </td>
                                        <td className="text-center">
                                            <div className="flex items-center justify-center gap-2">
                                                {can.manageDenominations && (
                                                    <Link
                                                        href={denominationsIndex(currency)}
                                                        className="sgh-btn sgh-btn-sm sgh-btn-light"
                                                        title={t('cash_count.denominations.title')}
                                                    >
                                                        <IconCalculatorFilled className="text-sm" aria-hidden />
                                                        {t('cash_count.denominations.title')}
                                                    </Link>
                                                )}
                                                {can.edit && (
                                                    <Link
                                                        href={edit(currency)}
                                                        className="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-primary"
                                                        title={t('common.edit')}
                                                        aria-label={`${t('common.edit')}: ${currency.name}`}
                                                    >
                                                        <IconEditFilled className="text-lg" aria-hidden />
                                                    </Link>
                                                )}
                                                {can.delete && (
                                                    <ConfirmButton
                                                        action={destroy(currency)}
                                                        message={t('currencies.confirm_delete_short')}
                                                        confirmLabel={t('common.delete')}
                                                        buttonClassName="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-danger"
                                                        buttonLabel={`${t('common.delete')}: ${currency.name}`}
                                                    >
                                                        <IconTrashFilled className="text-lg" aria-hidden />
                                                    </ConfirmButton>
                                                )}
                                            </div>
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
