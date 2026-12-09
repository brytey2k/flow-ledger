import { Head } from '@inertiajs/react';
import { IconMessageCircleFilled } from '@tabler/icons-react';
import { BackLink } from '@/components/ui/BackLink';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { UserCreateForm } from '@/components/users/UserCreateForm';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/users';
import { store } from '@/routes/users/invite';
import type { UserCreateProps } from '@/generated/data';

export default function Invite({ options }: UserCreateProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('users.invite_title')} />
            <PageHeader title={t('users.invite_title')} subtitle={t('users.invite_subtitle')} actions={<BackLink href={index()} label={t('users.back')} />} />
            <PageBody>
                <UserCreateForm
                    action={store()}
                    options={options}
                    invite
                    submitLabel={t('users.buttons.invite')}
                    submitIcon={<IconMessageCircleFilled aria-hidden />}
                />
            </PageBody>
        </>
    );
}
