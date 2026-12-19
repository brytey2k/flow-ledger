import { Head } from '@inertiajs/react';
import { IconCheckFilled, IconTrashFilled } from '@tabler/icons-react';
import { StaffForm } from '@/components/staff/StaffForm';
import { BackLink } from '@/components/ui/BackLink';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { destroy, index, update } from '@/routes/staff';
import type { StaffEditProps } from '@/generated/data';

export default function Edit({ staff, options, can }: StaffEditProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('staff.edit_title')} />
            <PageHeader title={t('staff.edit_title')} subtitle={t('staff.edit_subtitle')} actions={<BackLink href={index()} label={t('staff.back')} />} />
            <StaffForm
                action={update(staff)}
                staff={staff}
                options={options}
                submitLabel={t('staff.buttons.update')}
                submitIcon={<IconCheckFilled aria-hidden />}
                extraActions={
                    can.delete &&
                    !staff.managedByEaziHr && (
                        <ConfirmButton action={destroy(staff)} message={t('staff.confirm_delete')} confirmLabel={t('staff.buttons.delete')} buttonClassName="sgh-btn sgh-btn-danger">
                            <IconTrashFilled aria-hidden />
                            {t('staff.buttons.delete')}
                        </ConfirmButton>
                    )
                }
            />
        </>
    );
}
