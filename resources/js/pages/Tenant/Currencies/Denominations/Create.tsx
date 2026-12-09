import { Head } from '@inertiajs/react';
import { DenominationForm, DenominationFormPage } from '@/components/currencies/DenominationForm';
import { useTranslation } from '@/lib/i18n';
import { store } from '@/routes/currency/denominations';
import type { CurrencyDenominationCreateProps } from '@/generated/data';

export default function Create({ currency, types }: CurrencyDenominationCreateProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('cash_count.denominations.add')} />
            <DenominationFormPage title={t('cash_count.denominations.add')} cardTitle={t('cash_count.denominations.add')} currency={currency}>
                <DenominationForm action={store(currency)} currency={currency} types={types} submitLabel={t('common.save')} />
            </DenominationFormPage>
        </>
    );
}
