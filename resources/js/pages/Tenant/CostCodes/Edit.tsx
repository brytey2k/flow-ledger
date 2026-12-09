import { Head } from '@inertiajs/react';
import { IconCheckFilled, IconTrashFilled } from '@tabler/icons-react';
import { CostCodeForm } from '@/components/cost-codes/CostCodeForm';
import { BackLink } from '@/components/ui/BackLink';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { destroy, index, update } from '@/routes/cost-codes';
import type { CostCodeEditProps } from '@/generated/data';

export default function Edit({ costCode, departments, can }: CostCodeEditProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('cost_codes.edit_title')} />
            <PageHeader title={t('cost_codes.edit_title')} subtitle={t('cost_codes.edit_subtitle')} actions={<BackLink href={index()} label={t('cost_codes.back')} />} />
            <PageBody>
                <CostCodeForm
                    action={update(costCode)}
                    code={costCode.code}
                    name={costCode.name}
                    departmentId={costCode.departmentId}
                    departments={departments}
                    submitLabel={t('cost_codes.buttons.update')}
                    submitIcon={<IconCheckFilled aria-hidden />}
                    extraActions={
                        can.delete && (
                            <ConfirmButton action={destroy(costCode)} message={t('cost_codes.confirm_delete')} confirmLabel={t('cost_codes.buttons.delete')} buttonClassName="sgh-btn sgh-btn-danger">
                                <IconTrashFilled aria-hidden />
                                {t('cost_codes.buttons.delete')}
                            </ConfirmButton>
                        )
                    }
                />
            </PageBody>
        </>
    );
}
