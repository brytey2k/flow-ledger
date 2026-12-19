import { Head, Link } from '@inertiajs/react';
import { IconPencilFilled, IconTrashFilled } from '@tabler/icons-react';
import { EaziHrBadges } from '@/components/staff/EaziHrBadges';
import { BackLink } from '@/components/ui/BackLink';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { PageHeader } from '@/components/ui/PageHeader';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { destroy, edit, index } from '@/routes/staff';
import { show as showUser } from '@/routes/users';
import type { StaffShowProps } from '@/generated/data';

export default function Show({ staff, can }: StaffShowProps) {
    const { t } = useTranslation();
    const { date, time } = useFormatters();

    return (
        <>
            <Head title={staff.fullName} />
            <PageHeader
                title={staff.fullName}
                subtitle={
                    <>
                        <span className="text-sm text-muted-foreground">{staff.email ?? '-'}</span>
                        {staff.branchName !== null && (
                            <>
                                <span>&bull;</span>
                                <span className="text-sm text-muted-foreground">{staff.branchName}</span>
                            </>
                        )}
                    </>
                }
                actions={
                    <>
                        {can.manage && (
                            <Link className="sgh-btn sgh-btn-outline" href={edit(staff)}>
                                <IconPencilFilled aria-hidden />
                                {t('staff.edit_title')}
                            </Link>
                        )}
                        {can.delete && !staff.managedByEaziHr && (
                            <ConfirmButton action={destroy(staff)} message={t('staff.confirm_delete')} confirmLabel={t('staff.buttons.delete')} buttonClassName="sgh-btn sgh-btn-danger">
                                <IconTrashFilled aria-hidden />
                                {t('staff.buttons.delete')}
                            </ConfirmButton>
                        )}
                        <BackLink href={index()} label={t('staff.back')} />
                    </>
                }
            />
            <div className="sgh-container-fixed">
                <div className="sgh-card">
                    <div className="sgh-card-header">
                        <h3 className="sgh-card-title">{t('staff.details_card')}</h3>
                    </div>
                    <div className="sgh-card-content grid gap-4 p-5 lg:p-7.5">
                        <div>
                            <p className="text-sm text-muted-foreground">{t('staff.fields.name')}</p>
                            <div className="flex flex-wrap items-center gap-2">
                                <p className="text-lg font-medium text-mono">{staff.fullName}</p>
                                <EaziHrBadges managedByEaziHr={staff.managedByEaziHr} employmentStatus={staff.employmentStatus} />
                            </div>
                            {staff.managedByEaziHr && <p className="mt-1 text-xs text-muted-foreground">{t('eazi_hr.managed_notice')}</p>}
                        </div>
                        <Detail label={t('staff.fields.email')} value={staff.email} />
                        <Detail label={t('staff.fields.phone')} value={staff.phone} />
                        <Detail label={t('staff.fields.department')} value={staff.departmentName} />
                        <Detail label={t('staff.fields.branch')} value={staff.branchName} />
                        <div>
                            <p className="text-sm text-muted-foreground">{t('staff.fields.linked_user')}</p>
                            {staff.user !== null ? (
                                <Link href={showUser(staff.user.id)} className="text-sm font-medium text-primary hover:underline">
                                    {staff.user.name} — {staff.user.email}
                                </Link>
                            ) : (
                                <p className="text-sm text-muted-foreground">{t('staff.fields.no_linked_user')}</p>
                            )}
                        </div>
                        <Detail label={t('common.columns.created')} value={staff.createdAt ? `${date(staff.createdAt)} ${time(staff.createdAt)}` : null} />
                    </div>
                </div>
            </div>
        </>
    );
}

function Detail({ label, value }: { label: string; value: string | null }) {
    return (
        <div>
            <p className="text-sm text-muted-foreground">{label}</p>
            <p className="text-sm text-foreground">{value ?? '-'}</p>
        </div>
    );
}
