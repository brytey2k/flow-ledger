import { Head } from '@inertiajs/react';
import { IconCheckFilled, IconTrashFilled } from '@tabler/icons-react';
import { DepartmentForm } from '@/components/departments/DepartmentForm';
import { BackLink } from '@/components/ui/BackLink';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { destroy, index, update } from '@/routes/departments';
import type { DepartmentEditProps } from '@/generated/data';

export default function Edit({ department, can }: DepartmentEditProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('departments.edit_title')} />
            <PageHeader title={t('departments.edit_title')} subtitle={t('departments.edit_subtitle')} actions={<BackLink href={index()} label={t('departments.back')} />} />
            <PageBody>
                <DepartmentForm
                    action={update(department)}
                    name={department.name}
                    submitLabel={t('departments.buttons.update')}
                    submitIcon={<IconCheckFilled aria-hidden />}
                    extraActions={
                        can.delete && (
                            <ConfirmButton action={destroy(department)} message={t('departments.confirm_delete')} confirmLabel={t('departments.buttons.delete')} buttonClassName="sgh-btn sgh-btn-danger">
                                <IconTrashFilled aria-hidden />
                                {t('departments.buttons.delete')}
                            </ConfirmButton>
                        )
                    }
                />
            </PageBody>
        </>
    );
}
