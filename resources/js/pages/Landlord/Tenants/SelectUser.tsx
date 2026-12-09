import { Head, Link } from '@inertiajs/react';
import { IconArrowLeft, IconInfoSquareFilled, IconUsersGroup } from '@tabler/icons-react';
import { Fragment } from 'react';
import { BOLD_SLOT } from '@/components/ui/BoldSlot';
import { Pagination } from '@/components/ui/Pagination';
import { useTranslation } from '@/lib/i18n';
import { impersonate } from '@/routes/landlord';
import { index } from '@/routes/landlord/tenants';
import type { TenantSelectUserProps } from '@/generated/data';

export default function SelectUser({ tenant, users, pagination, csrfToken }: TenantSelectUserProps) {
    const { t, tChoice } = useTranslation();
    const warning = t('landlord.select_user.warning', { tenant: BOLD_SLOT }).split(BOLD_SLOT);

    return (
        <>
            <Head title={`${t('landlord.select_user.title')} — ${tenant.name}`} />
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
                    <div className="flex flex-col justify-center gap-2">
                        <h1 className="text-xl font-medium leading-none text-mono">{t('landlord.select_user.title')}</h1>
                        <div className="flex items-center gap-2 text-sm font-normal text-secondary-foreground">
                            {t('landlord.select_user.tenant', { tenant: BOLD_SLOT })
                                .split(BOLD_SLOT)
                                .map((part, position, parts) => (
                                    <Fragment key={position}>
                                        {part}
                                        {position < parts.length - 1 && <span className="font-medium text-foreground">{tenant.name}</span>}
                                    </Fragment>
                                ))}
                        </div>
                    </div>
                    <div className="flex items-center gap-2.5">
                        <Link className="sgh-btn sgh-btn-ghost" href={index()}>
                            <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                            {t('landlord.back_to_tenants')}
                        </Link>
                    </div>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="mb-5 flex items-center gap-2 rounded-lg border border-warning/30 bg-warning/10 p-4 text-sm text-warning">
                    <IconInfoSquareFilled aria-hidden />
                    {warning.map((part, position) => (
                        <Fragment key={position}>
                            {part}
                            {position < warning.length - 1 && <span className="font-semibold">{tenant.name}</span>}
                        </Fragment>
                    ))}
                </div>

                <div className="sgh-card sgh-card-grid">
                    <div className="sgh-card-header">
                        <h3 className="sgh-card-title">{t('landlord.select_user.card')}</h3>
                        <div className="flex items-center gap-2">
                            <span className="sgh-badge sgh-badge-sm sgh-badge-outline">{tChoice('landlord.select_user.count', pagination.total)}</span>
                        </div>
                    </div>

                    {users.length === 0 ? (
                        <div className="sgh-card-content flex flex-col gap-4 p-5 lg:p-7.5 lg:pt-4">
                            <div className="flex flex-col items-center justify-center py-12">
                                <IconUsersGroup className="mb-4 text-6xl text-muted-foreground" aria-hidden />
                                <h3 className="mb-2 text-lg font-medium text-foreground">{t('landlord.select_user.empty_heading')}</h3>
                                <p className="text-sm text-secondary-foreground">{t('landlord.select_user.empty_subtext')}</p>
                            </div>
                        </div>
                    ) : (
                        <>
                            <div className="sgh-card-table">
                                <div className="sgh-scrollable-x-auto border-b border-border">
                                    <table className="sgh-table sgh-table-border table-fixed">
                                        <thead>
                                            <tr>
                                                <th className="min-w-[200px]">
                                                    <span className="sgh-table-col">
                                                        <span className="sgh-table-col-label">{t('landlord.select_user.columns.name')}</span>
                                                    </span>
                                                </th>
                                                <th className="min-w-[200px]">
                                                    <span className="sgh-table-col">
                                                        <span className="sgh-table-col-label">{t('landlord.select_user.columns.email')}</span>
                                                    </span>
                                                </th>
                                                <th className="min-w-[150px]">
                                                    <span className="sgh-table-col">
                                                        <span className="sgh-table-col-label">{t('landlord.select_user.columns.branch')}</span>
                                                    </span>
                                                </th>
                                                <th className="min-w-[120px] text-center">
                                                    <span className="sgh-table-col">
                                                        <span className="sgh-table-col-label">{t('landlord.select_user.columns.action')}</span>
                                                    </span>
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {users.map((user) => (
                                                <tr key={user.id}>
                                                    <td>
                                                        <span className="text-sm font-medium text-mono">{user.name}</span>
                                                    </td>
                                                    <td>
                                                        <span className="text-sm text-secondary-foreground">{user.email}</span>
                                                    </td>
                                                    <td>
                                                        <span className="text-sm text-secondary-foreground">{user.branch ?? t('landlord.dash')}</span>
                                                    </td>
                                                    <td className="text-center">
                                                        {/* A plain form: it opens the tenant's workspace, signed in as this user, in a new tab. */}
                                                        <form method="POST" action={impersonate.url(tenant.id)} target="_blank">
                                                            <input type="hidden" name="_token" value={csrfToken} />
                                                            <input type="hidden" name="user_identifier" value={user.id} />
                                                            <button type="submit" className="sgh-btn sgh-btn-sm sgh-btn-primary">
                                                                {t('landlord.select_user.impersonate')}
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            {pagination.lastPage > 1 && (
                                <div className="sgh-card-footer flex justify-end p-4">
                                    <Pagination pagination={pagination} />
                                </div>
                            )}
                        </>
                    )}
                </div>
            </div>
        </>
    );
}
