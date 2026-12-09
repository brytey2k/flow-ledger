import { Head, Link } from '@inertiajs/react';
import { IconArrowLeft, IconPencilFilled, IconTrashFilled } from '@tabler/icons-react';
import { Badge } from '@/components/ui/Badge';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { PageHeader } from '@/components/ui/PageHeader';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { show as staffShow } from '@/routes/staff';
import { destroy, edit, index } from '@/routes/users';
import type { UserShowProps } from '@/generated/data';

export default function Show({ user, branchName, staffProfileId, staffProfileName, can }: UserShowProps) {
    const { t } = useTranslation();
    const { date, time } = useFormatters();
    const name = `${user.firstName} ${user.lastName}`;

    return (
        <>
            <Head title={name} />
            <PageHeader
                title={name}
                subtitle={
                    <>
                        <span className="text-sm text-muted-foreground">{user.email}</span>
                        {branchName && (
                            <>
                                <span>&bull;</span>
                                <span className="text-sm text-muted-foreground">{branchName}</span>
                            </>
                        )}
                    </>
                }
                actions={
                    <>
                        {can.edit && (
                            <Link className="sgh-btn sgh-btn-outline" href={edit(user)}>
                                <IconPencilFilled aria-hidden />
                                {t('users.edit_title')}
                            </Link>
                        )}
                        {can.delete && (
                            <ConfirmButton action={destroy(user)} message={t('users.confirm_delete')} confirmLabel={t('users.buttons.delete')} buttonClassName="sgh-btn sgh-btn-danger">
                                <IconTrashFilled aria-hidden />
                                {t('users.buttons.delete')}
                            </ConfirmButton>
                        )}
                        <Link className="sgh-btn sgh-btn-outline" href={index()}>
                            <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                            {t('common.back')}
                        </Link>
                    </>
                }
            />

            <div className="sgh-container-fixed">
                <div className="sgh-card">
                    <div className="sgh-card-header">
                        <h3 className="sgh-card-title">{t('users.details_card')}</h3>
                    </div>
                    <div className="sgh-card-content grid gap-4 p-5 lg:p-7.5">
                        <div>
                            <p className="text-sm text-muted-foreground">{t('common.columns.name')}</p>
                            <p className="text-lg font-medium text-mono">{name}</p>
                        </div>

                        <div>
                            <p className="text-sm text-muted-foreground">{t('common.columns.email')}</p>
                            <p className="text-sm text-foreground">{user.email}</p>
                        </div>

                        <div>
                            <p className="text-sm text-muted-foreground">{t('users.fields.branch')}</p>
                            <p className="text-sm text-foreground">{branchName ?? '-'}</p>
                        </div>

                        <div>
                            <p className="text-sm text-muted-foreground">{t('users.columns.roles')}</p>
                            <div className="mt-1 flex flex-wrap gap-2">
                                {user.roles.length === 0 ? (
                                    <span className="text-2sm text-muted-foreground">{t('users.columns.no_roles')}</span>
                                ) : (
                                    user.roles.map((role) => (
                                        <Badge key={role} size="sm" tone="primary">
                                            {role}
                                        </Badge>
                                    ))
                                )}
                            </div>
                        </div>

                        <div>
                            <p className="text-sm text-muted-foreground">{t('users.linked_staff')}</p>
                            {staffProfileId !== null ? (
                                <a href={staffShow.url(staffProfileId)} className="text-sm font-medium text-primary hover:underline">
                                    {staffProfileName}
                                </a>
                            ) : (
                                <p className="text-sm text-muted-foreground">{t('users.no_staff')}</p>
                            )}
                        </div>

                        <div>
                            <p className="text-sm text-muted-foreground">{t('common.columns.created')}</p>
                            <p className="text-sm text-foreground">{user.createdAt && `${date(user.createdAt)} ${time(user.createdAt)}`}</p>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
