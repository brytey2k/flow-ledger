import { Head } from '@inertiajs/react';
import { IconPlusFilled } from '@tabler/icons-react';
import { PositionForm } from '@/components/positions/PositionForm';
import { BackLink } from '@/components/ui/BackLink';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { index, store } from '@/routes/positions';

export default function Create() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('positions.create_title')} />
            <PageHeader title={t('positions.create_title')} subtitle={t('positions.create_subtitle')} actions={<BackLink href={index()} label={t('positions.back')} />} />
            <PageBody>
                <PositionForm action={store()} name="" submitLabel={t('positions.buttons.create')} submitIcon={<IconPlusFilled aria-hidden />} />
            </PageBody>
        </>
    );
}
