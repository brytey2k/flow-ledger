import { Head, Link } from '@inertiajs/react';
import { IconArrowLeft, IconCalculatorFilled, IconEditFilled, IconPlusFilled, IconTrashFilled } from '@tabler/icons-react';
import { Badge } from '@/components/ui/Badge';
import { Card } from '@/components/ui/Card';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { EmptyState } from '@/components/ui/EmptyState';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useTranslation } from '@/lib/i18n';
import { index as currenciesIndex } from '@/routes/currencies';
import { create, destroy, edit, index } from '@/routes/currency/denominations';
import type { CurrencyDenominationsIndexProps } from '@/generated/data';

export default function Index({ currency, denominations, query, type, types }: CurrencyDenominationsIndexProps) {
    const { t, tChoice } = useTranslation();

    const addButton = (
        <Link className="sgh-btn sgh-btn-primary" href={create(currency)}>
            <IconPlusFilled aria-hidden />
            {t('cash_count.denominations.add')}
        </Link>
    );

    return (
        <>
            <Head title={`${t('cash_count.denominations.title')} — ${currency.name}`} />
            <PageHeader
                title={`${t('cash_count.denominations.title')} — ${currency.name}`}
                subtitle={`${currency.symbol} · ${currency.shortName}`}
                actions={
                    <>
                        <Link href={currenciesIndex()} className="sgh-btn sgh-btn-light">
                            <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                            {t('common.back')}
                        </Link>
                        {addButton}
                    </>
                }
            />
            <PageBody
                top={
                    <IndexFilters action={index.url(currency)} query={query} searchPlaceholder={t('cash_count.denominations.search_placeholder')}>
                        <div className="flex flex-col gap-1">
                            <label htmlFor="type" className="sgh-form-label">
                                {t('common.columns.type')}
                            </label>
                            <select id="type" name="type" className="sgh-select w-full" defaultValue={type ?? ''}>
                                <option value="">{t('common.all_types')}</option>
                                {types.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </IndexFilters>
                }
            >
                <Card
                    title={t('cash_count.denominations.title')}
                    flush
                    actions={
                        <Badge size="sm" outline>
                            {tChoice('cash_count.denominations.count', denominations.length)}
                        </Badge>
                    }
                >
                    {denominations.length === 0 ? (
                        <EmptyState
                            icon={IconCalculatorFilled}
                            title={t('cash_count.denominations.empty_title')}
                            subtitle={t('cash_count.denominations.empty_description')}
                            action={addButton}
                        />
                    ) : (
                        <DataTable>
                            <thead>
                                <tr>
                                    <Th className="min-w-[200px]">{t('cash_count.denominations.labels.label')}</Th>
                                    <Th className="min-w-[100px]">{t('cash_count.denominations.labels.type')}</Th>
                                    <Th className="min-w-[160px] text-right" colClassName="justify-end">
                                        {t('cash_count.denominations.labels.value')} ({currency.symbol})
                                    </Th>
                                    <Th className="min-w-[100px] text-center">{t('common.columns.actions')}</Th>
                                </tr>
                            </thead>
                            <tbody>
                                {denominations.map((denomination) => (
                                    <tr key={denomination.id}>
                                        <td>
                                            <span className="text-sm font-medium text-mono">{denomination.label}</span>
                                        </td>
                                        <td>
                                            <Badge size="sm" outline>
                                                {t(`cash_count.denominations.types.${denomination.type}`)}
                                            </Badge>
                                        </td>
                                        <td className="text-right">
                                            <span className="text-sm font-medium text-foreground">
                                                {currency.symbol} {denomination.formattedValue}
                                            </span>
                                        </td>
                                        <td className="text-center">
                                            <div className="flex items-center justify-center gap-2">
                                                <Link
                                                    href={edit({ currency: currency.id, denomination: denomination.id })}
                                                    className="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-primary"
                                                    title={t('common.edit')}
                                                    aria-label={`${t('common.edit')}: ${denomination.label}`}
                                                >
                                                    <IconEditFilled className="text-lg" aria-hidden />
                                                </Link>
                                                <ConfirmButton
                                                    action={destroy({ currency: currency.id, denomination: denomination.id })}
                                                    message={t('cash_count.denominations.confirm_delete')}
                                                    confirmLabel={t('common.delete')}
                                                    buttonClassName="sgh-btn sgh-btn-sm sgh-btn-icon sgh-btn-ghost text-danger"
                                                    buttonLabel={`${t('common.delete')}: ${denomination.label}`}
                                                >
                                                    <IconTrashFilled className="text-lg" aria-hidden />
                                                </ConfirmButton>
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
