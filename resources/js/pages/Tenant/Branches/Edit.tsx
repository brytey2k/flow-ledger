import { Head } from '@inertiajs/react';
import { IconCheckFilled, IconInfoSquareRoundedFilled, IconTrashFilled } from '@tabler/icons-react';
import { BranchForm } from '@/components/branches/BranchForm';
import { BackLink } from '@/components/ui/BackLink';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { destroy, index, update } from '@/routes/branches';
import type { BranchEditProps } from '@/generated/data';

export default function Edit({ branch, options, descendantsCount, currencyLocked, can }: BranchEditProps) {
    const { t, tChoice } = useTranslation();

    return (
        <>
            <Head title={t('branches.edit_title')} />
            <PageHeader title={t('branches.edit_title')} subtitle={t('branches.edit_subtitle')} actions={<BackLink href={index()} label={t('branches.back')} />} />
            <PageBody
                top={
                    descendantsCount > 0 && (
                        <div className="sgh-alert sgh-alert-light sgh-alert-warning mb-5">
                            <span className="sgh-alert-icon">
                                <IconInfoSquareRoundedFilled className="text-xl" aria-hidden />
                            </span>
                            <div className="sgh-alert-content">
                                <h4 className="sgh-alert-title">{t('branches.descendants_warning')}</h4>
                                <div className="sgh-alert-description">{tChoice('branches.descendants_count', descendantsCount)}</div>
                            </div>
                        </div>
                    )
                }
            >
                <BranchForm
                    action={update(branch)}
                    values={branch}
                    options={options}
                    currencyLocked={currencyLocked}
                    submitLabel={t('branches.buttons.update')}
                    submitIcon={<IconCheckFilled aria-hidden />}
                    extraActions={
                        can.manage && (
                            <ConfirmButton action={destroy(branch)} message={t('branches.confirm_delete')} confirmLabel={t('branches.buttons.delete')} buttonClassName="sgh-btn sgh-btn-danger">
                                <IconTrashFilled aria-hidden />
                                {t('branches.buttons.delete')}
                            </ConfirmButton>
                        )
                    }
                />
            </PageBody>
        </>
    );
}
