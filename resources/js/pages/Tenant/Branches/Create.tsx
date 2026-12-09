import { Head } from '@inertiajs/react';
import { IconPlusFilled } from '@tabler/icons-react';
import { BranchForm } from '@/components/branches/BranchForm';
import { BackLink } from '@/components/ui/BackLink';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { index, store } from '@/routes/branches';
import type { BranchCreateProps } from '@/generated/data';

export default function Create({ options }: BranchCreateProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('branches.create_title')} />
            <PageHeader title={t('branches.create_title')} subtitle={t('branches.create_subtitle')} actions={<BackLink href={index()} label={t('branches.back')} />} />
            <PageBody>
                <BranchForm
                    action={store()}
                    values={{ name: '', code: null, levelId: null, currencyId: null, parentId: null }}
                    options={options}
                    submitLabel={t('branches.buttons.create')}
                    submitIcon={<IconPlusFilled aria-hidden />}
                />
            </PageBody>
        </>
    );
}
