import { Head } from '@inertiajs/react';
import { IconPlusFilled } from '@tabler/icons-react';
import { CurrencyForm } from '@/components/currencies/CurrencyForm';
import { BackLink } from '@/components/ui/BackLink';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { index, store } from '@/routes/currencies';

export default function Create() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('currencies.create_title')} />
            <PageHeader title={t('currencies.create_title')} subtitle={t('currencies.create_subtitle')} actions={<BackLink href={index()} label={t('currencies.back')} />} />
            <PageBody>
                <CurrencyForm action={store()} name="" shortName="" symbol="" submitLabel={t('currencies.buttons.create')} submitIcon={<IconPlusFilled aria-hidden />} />
            </PageBody>
        </>
    );
}
