import { Head } from '@inertiajs/react';
import { IconCheckFilled, IconTrashFilled } from '@tabler/icons-react';
import { LevelForm } from '@/components/levels/LevelForm';
import { BackLink } from '@/components/ui/BackLink';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { destroy, index, update } from '@/routes/levels';
import type { LevelEditProps } from '@/generated/data';

export default function Edit({ level, can }: LevelEditProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('levels.edit_title')} />
            <PageHeader title={t('levels.edit_title')} subtitle={t('levels.edit_subtitle')} actions={<BackLink href={index()} label={t('levels.back')} />} />
            <PageBody>
                <LevelForm
                    action={update(level)}
                    name={level.name}
                    position={level.position}
                    submitLabel={t('levels.buttons.update')}
                    submitIcon={<IconCheckFilled aria-hidden />}
                    extraActions={
                        can.manage && (
                            <ConfirmButton action={destroy(level)} message={t('levels.confirm_delete')} confirmLabel={t('levels.buttons.delete')} buttonClassName="sgh-btn sgh-btn-danger">
                                <IconTrashFilled aria-hidden />
                                {t('levels.buttons.delete')}
                            </ConfirmButton>
                        )
                    }
                />
            </PageBody>
        </>
    );
}
