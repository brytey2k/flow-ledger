import { Head } from '@inertiajs/react';
import { IconPlusFilled } from '@tabler/icons-react';
import { DepartmentForm } from '@/components/departments/DepartmentForm';
import { BackLink } from '@/components/ui/BackLink';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { index, store } from '@/routes/departments';

export default function Create() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('departments.create_title')} />
            <PageHeader title={t('departments.create_title')} subtitle={t('departments.create_subtitle')} actions={<BackLink href={index()} label={t('departments.back')} />} />
            <PageBody>
                <DepartmentForm action={store()} name="" submitLabel={t('departments.buttons.create')} submitIcon={<IconPlusFilled aria-hidden />} />
            </PageBody>
        </>
    );
}
