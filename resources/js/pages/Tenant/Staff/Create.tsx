import { Head } from '@inertiajs/react';
import { IconPlusFilled } from '@tabler/icons-react';
import { StaffForm } from '@/components/staff/StaffForm';
import { BackLink } from '@/components/ui/BackLink';
import { PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { index, store } from '@/routes/staff';
import type { StaffCreateProps } from '@/generated/data';

export default function Create({ options }: StaffCreateProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('staff.create_title')} />
            <PageHeader title={t('staff.create_title')} subtitle={t('staff.create_subtitle')} actions={<BackLink href={index()} label={t('staff.back')} />} />
            <StaffForm action={store()} staff={null} options={options} submitLabel={t('staff.buttons.create')} submitIcon={<IconPlusFilled aria-hidden />} />
        </>
    );
}
