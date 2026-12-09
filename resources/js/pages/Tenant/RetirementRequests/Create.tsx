import { Form, Head, Link } from '@inertiajs/react';
import { IconArrowLeft, IconCheckFilled } from '@tabler/icons-react';
import { AdvanceSummaryCard, ExpenditureItemsCard, NEW_ROWS, NotesField, RetirementTotals, useExpenditureRows } from '@/components/retirements/RetirementForm';
import { PageHeader } from '@/components/ui/PageHeader';
import { DataTable, Th } from '@/components/ui/Table';
import { useTranslation } from '@/lib/i18n';
import { show as showPaymentRequest } from '@/routes/payment-requests';
import { store } from '@/routes/retirement-requests';
import type { RetirementRequestCreateProps } from '@/generated/data';

export default function Create({ advance, advanceItems, costCodes }: RetirementRequestCreateProps) {
    const { t, tChoice } = useTranslation();
    const items = useExpenditureRows(NEW_ROWS, false);
    const title = t('retirements.create.title', { id: advance.id });

    return (
        <>
            <Head title={title} />
            <PageHeader
                title={title}
                subtitle={t('retirements.create.subtitle', { name: advance.staffName ?? '' })}
                actions={
                    <Link className="sgh-btn sgh-btn-outline" href={showPaymentRequest(advance.id)}>
                        <IconArrowLeft aria-hidden />
                        {t('retirements.create.back')}
                    </Link>
                }
            />

            <div className="sgh-container-fixed">
                <Form action={store(advance.id)} id="retirement-form" disableWhileProcessing onError={items.settle}>
                    {({ errors, processing }) => (
                        <div className="flex flex-col gap-5 lg:gap-7.5">
                            <AdvanceSummaryCard advance={advance} />

                            {advanceItems.length > 0 && (
                                <div className="sgh-card">
                                    <div className="sgh-card-header">
                                        <h3 className="sgh-card-title">{t('payment_requests.show.line_items')}</h3>
                                        <span className="text-sm text-secondary-foreground">{tChoice('retirements.items_count', advanceItems.length)}</span>
                                    </div>
                                    <DataTable>
                                        <thead>
                                            <tr>
                                                <Th>{t('common.columns.description')}</Th>
                                                <Th>{t('payment_requests.fields.cost_code')}</Th>
                                                <Th>{t('payment_requests.show.receipt')}</Th>
                                                <Th className="w-[160px] text-end" colClassName="justify-end">
                                                    {t('common.columns.amount')}
                                                </Th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {advanceItems.map((item, index) => (
                                                <tr key={index}>
                                                    <td>
                                                        <span className="text-sm text-foreground">{item.description}</span>
                                                    </td>
                                                    <td>
                                                        <span className="text-sm text-mono">
                                                            {item.costCode ?? '—'}{' '}
                                                            {item.costCode !== null && <span className="font-normal text-secondary-foreground">— {item.costCodeName}</span>}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span className="text-sm text-secondary-foreground">{item.receiptNumber ?? '—'}</span>
                                                    </td>
                                                    <td className="text-end">
                                                        <span className="text-sm font-medium text-mono">
                                                            {advance.currencySymbol} {item.amount}
                                                        </span>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <td className="text-end text-sm font-medium text-secondary-foreground" colSpan={3}>
                                                    {t('common.total')}
                                                </td>
                                                <td className="text-end">
                                                    <span className="text-base font-semibold text-mono">
                                                        {advance.currencySymbol} {advance.totalAmount}
                                                    </span>
                                                </td>
                                            </tr>
                                        </tfoot>
                                    </DataTable>
                                </div>
                            )}

                            <ExpenditureItemsCard items={items} costCodes={costCodes} errors={errors} layout="flex" />

                            <div className="grid grid-cols-1 gap-5 lg:grid-cols-3 lg:gap-7.5">
                                <div className="sgh-card lg:col-span-2">
                                    <div className="sgh-card-header">
                                        <h3 className="sgh-card-title">{t('common.notes')}</h3>
                                    </div>
                                    <div className="sgh-card-content p-5">
                                        <NotesField defaultValue="" error={errors.notes} />
                                    </div>
                                </div>

                                <div className="sgh-card">
                                    <div className="sgh-card-header">
                                        <h3 className="sgh-card-title">{t('retirements.fields.summary')}</h3>
                                    </div>
                                    <RetirementTotals advance={advance} items={items}>
                                        <button type="submit" className="sgh-btn sgh-btn-primary mt-2 w-full" disabled={processing}>
                                            <IconCheckFilled aria-hidden />
                                            {t('retirements.buttons.save_draft')}
                                        </button>
                                    </RetirementTotals>
                                </div>
                            </div>
                        </div>
                    )}
                </Form>
            </div>
        </>
    );
}
