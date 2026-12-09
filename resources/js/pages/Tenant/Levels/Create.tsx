import { Head } from '@inertiajs/react';
import { IconPlusFilled } from '@tabler/icons-react';
import { LevelForm } from '@/components/levels/LevelForm';
import { BackLink } from '@/components/ui/BackLink';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { index, store } from '@/routes/levels';
import type { LevelCreateProps } from '@/generated/data';

export default function Create({ nextPosition }: LevelCreateProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('levels.create_title')} />
            <PageHeader title={t('levels.create_title')} subtitle={t('levels.create_subtitle')} actions={<BackLink href={index()} label={t('levels.back')} />} />
            <PageBody>
                <LevelForm action={store()} name="" position={nextPosition} submitLabel={t('levels.buttons.create')} submitIcon={<IconPlusFilled aria-hidden />} />
            </PageBody>
        </>
    );
}
