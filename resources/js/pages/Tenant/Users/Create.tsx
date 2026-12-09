import { Head } from '@inertiajs/react';
import { IconPlusFilled } from '@tabler/icons-react';
import { BackLink } from '@/components/ui/BackLink';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { UserCreateForm } from '@/components/users/UserCreateForm';
import { useTranslation } from '@/lib/i18n';
import { index, store } from '@/routes/users';
import type { UserCreateProps } from '@/generated/data';

export default function Create({ options }: UserCreateProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('users.create_title')} />
            <PageHeader title={t('users.create_title')} subtitle={t('users.create_subtitle')} actions={<BackLink href={index()} label={t('users.back')} />} />
            <PageBody>
                <UserCreateForm action={store()} options={options} submitLabel={t('users.buttons.create')} submitIcon={<IconPlusFilled aria-hidden />} />
            </PageBody>
        </>
    );
}
