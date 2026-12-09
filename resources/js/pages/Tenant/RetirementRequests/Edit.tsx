import { Form, Head, Link } from '@inertiajs/react';
import { IconArrowLeft, IconDeviceFloppyFilled } from '@tabler/icons-react';
import { AdvanceSummaryCard, ExpenditureItemsCard, NotesField, RetirementTotals, useExpenditureRows } from '@/components/retirements/RetirementForm';
import { PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { show, update } from '@/routes/retirement-requests';
import type { RetirementRequestEditProps } from '@/generated/data';

export default function Edit({ retirementId, notes, noMoneySpent, items: savedItems, advance, costCodes }: RetirementRequestEditProps) {
    const { t } = useTranslation();
    const items = useExpenditureRows(
        noMoneySpent
            ? []
            : savedItems.map((item) => ({
                  description: item.description,
                  costCodeId: item.costCodeId?.toString() ?? '',
                  amount: item.amount,
                  receiptNumber: item.receiptNumber ?? '',
              })),
        noMoneySpent,
    );
    const title = t('retirements.edit.title', { id: retirementId });

    return (
        <>
            <Head title={title} />
            <PageHeader
                title={title}
                subtitle={t('retirements.edit.subtitle')}
                actions={
                    <Link className="sgh-btn sgh-btn-outline" href={show(retirementId)}>
                        <IconArrowLeft aria-hidden />
                        {t('retirements.edit.back')}
                    </Link>
                }
            />

            <div className="sgh-container-fixed">
                <Form action={update(retirementId)} id="retirement-form" disableWhileProcessing onError={items.settle}>
                    {({ errors, processing }) => (
                        <div className="grid grid-cols-1 gap-5 lg:grid-cols-3 lg:gap-7.5">
                            <div className="flex flex-col gap-5 lg:col-span-2 lg:gap-7.5">
                                <AdvanceSummaryCard advance={advance} />

                                <ExpenditureItemsCard items={items} costCodes={costCodes} errors={errors} layout="grid" />

                                <div className="sgh-card">
                                    <div className="sgh-card-header">
                                        <h3 className="sgh-card-title">{t('common.notes')}</h3>
                                    </div>
                                    <div className="sgh-card-content p-5">
                                        <NotesField defaultValue={notes ?? ''} error={errors.notes} />
                                    </div>
                                </div>
                            </div>

                            <div className="flex flex-col gap-5 lg:gap-7.5">
                                <div className="sgh-card sticky top-5">
                                    <div className="sgh-card-header">
                                        <h3 className="sgh-card-title">{t('retirements.fields.summary')}</h3>
                                    </div>
                                    <RetirementTotals advance={advance} items={items}>
                                        <button type="submit" className="sgh-btn sgh-btn-primary mt-2 w-full" disabled={processing}>
                                            <IconDeviceFloppyFilled aria-hidden />
                                            {t('retirements.buttons.save_changes')}
                                        </button>
                                        <Link className="sgh-btn sgh-btn-light w-full" href={show(retirementId)}>
                                            {t('common.cancel')}
                                        </Link>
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
