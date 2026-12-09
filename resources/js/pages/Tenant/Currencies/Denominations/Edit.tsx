import { Head } from '@inertiajs/react';
import { DenominationForm, DenominationFormPage } from '@/components/currencies/DenominationForm';
import { useTranslation } from '@/lib/i18n';
import { update } from '@/routes/currency/denominations';
import type { CurrencyDenominationEditProps } from '@/generated/data';

export default function Edit({ currency, denomination, types }: CurrencyDenominationEditProps) {
    const { t } = useTranslation();
    const title = `${t('common.edit')} — ${denomination.label}`;

    return (
        <>
            <Head title={title} />
            <DenominationFormPage title={title} cardTitle={t('cash_count.denominations.labels.label')} currency={currency}>
                <DenominationForm
                    action={update({ currency: currency.id, denomination: denomination.id })}
                    currency={currency}
                    denomination={denomination}
                    types={types}
                    submitLabel={t('common.save_changes')}
                />
            </DenominationFormPage>
        </>
    );
}
