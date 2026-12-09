import { Head } from '@inertiajs/react';
import { IconCheckFilled, IconTrashFilled } from '@tabler/icons-react';
import { PositionForm } from '@/components/positions/PositionForm';
import { BackLink } from '@/components/ui/BackLink';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { destroy, index, update } from '@/routes/positions';
import type { PositionEditProps } from '@/generated/data';

export default function Edit({ position, can }: PositionEditProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('positions.edit_title')} />
            <PageHeader title={t('positions.edit_title')} subtitle={t('positions.edit_subtitle')} actions={<BackLink href={index()} label={t('positions.back')} />} />
            <PageBody>
                <PositionForm
                    action={update(position)}
                    name={position.name}
                    submitLabel={t('positions.buttons.update')}
                    submitIcon={<IconCheckFilled aria-hidden />}
                    extraActions={
                        can.delete && (
                            <ConfirmButton action={destroy(position)} message={t('positions.confirm_delete')} confirmLabel={t('positions.buttons.delete')} buttonClassName="sgh-btn sgh-btn-danger">
                                <IconTrashFilled aria-hidden />
                                {t('positions.buttons.delete')}
                            </ConfirmButton>
                        )
                    }
                />
            </PageBody>
        </>
    );
}
