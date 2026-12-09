import { Head } from '@inertiajs/react';
import { IconPlusFilled } from '@tabler/icons-react';
import { CostCodeForm } from '@/components/cost-codes/CostCodeForm';
import { BackLink } from '@/components/ui/BackLink';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { index, store } from '@/routes/cost-codes';
import type { CostCodeCreateProps } from '@/generated/data';

export default function Create({ departments }: CostCodeCreateProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('cost_codes.create_title')} />
            <PageHeader title={t('cost_codes.create_title')} subtitle={t('cost_codes.create_subtitle')} actions={<BackLink href={index()} label={t('cost_codes.back')} />} />
            <PageBody>
                <CostCodeForm
                    action={store()}
                    code=""
                    name=""
                    departmentId={null}
                    departments={departments}
                    submitLabel={t('cost_codes.buttons.create')}
                    submitIcon={<IconPlusFilled aria-hidden />}
                />
            </PageBody>
        </>
    );
}
