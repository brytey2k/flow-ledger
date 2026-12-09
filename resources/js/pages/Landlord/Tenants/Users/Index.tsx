import { Head, Link } from '@inertiajs/react';
import { IconArrowLeft, IconEditFilled, IconShieldCheckFilled, IconUserFilled } from '@tabler/icons-react';
import { HeaderLink, TenantAccessHeader } from '@/components/landlord/TenantAccessHeader';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { Pagination } from '@/components/ui/Pagination';
import { Th } from '@/components/ui/Table';
import { useTranslation } from '@/lib/i18n';
import { index as tenantsIndex } from '@/routes/landlord/tenants';
import { index as rolesIndex } from '@/routes/landlord/tenants/roles';
import { edit as editPermissions } from '@/routes/landlord/tenants/users/permissions';
import { edit as editRoles } from '@/routes/landlord/tenants/users/roles';
import { index } from '@/routes/landlord/tenants/users-permissions';
import type { TenantUsersIndexProps } from '@/generated/data';

export default function Index({ tenant, users, pagination, roles, query, roleId }: TenantUsersIndexProps) {
    const { t, tChoice } = useTranslation();

    return (
        <>
            <Head title={`${t('landlord.users.title')} — ${tenant.name}`} />
            <TenantAccessHeader
                title={t('landlord.users.title')}
                crumbs={[{ label: t('landlord.breadcrumb_tenants'), href: tenantsIndex() }, { label: tenant.name }, { label: t('landlord.users.title') }]}
                actions={
                    <>
                        <HeaderLink href={rolesIndex(tenant.id)} icon={<IconShieldCheckFilled aria-hidden />} label={t('landlord.users.manage_roles')} />
                        <HeaderLink href={tenantsIndex()} icon={<IconArrowLeft className="rtl:rotate-180" aria-hidden />} label={t('landlord.back_to_tenants')} />
                    </>
                }
            />

            <div className="sgh-container-fixed">
                <IndexFilters action={index.url(tenant.id)} query={query} searchPlaceholder={t('landlord.users.search_placeholder')}>
                    <div className="flex flex-col gap-1">
                        <label htmlFor="role_id" className="sgh-form-label">
                            {t('landlord.users.role')}
                        </label>
                        <select id="role_id" name="role_id" className="sgh-select w-full" defaultValue={roleId !== null ? String(roleId) : ''}>
                            <option value="">{t('landlord.users.all_roles')}</option>
                            {roles.map((role) => (
                                <option key={role.value} value={role.value}>
                                    {role.label}
                                </option>
                            ))}
                        </select>
                    </div>
                </IndexFilters>

                <div className="grid gap-5 lg:gap-7.5">
                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title">{t('landlord.users.card', { tenant: tenant.name })}</h3>
                            <div className="flex items-center gap-2">
                                <span className="sgh-badge sgh-badge-sm sgh-badge-outline">{tChoice('landlord.users.count', pagination.total)}</span>
                            </div>
                        </div>
                        <div className="sgh-card-content">
                            {users.length === 0 ? (
                                <div className="flex flex-col items-center justify-center py-12">
                                    <IconUserFilled className="mb-4 text-6xl text-muted-foreground" aria-hidden />
                                    <h3 className="mb-2 text-lg font-medium text-foreground">{t('landlord.users.empty_heading')}</h3>
                                    <p className="text-sm text-secondary-foreground">{t('landlord.users.empty_subtext')}</p>
                                </div>
                            ) : (
                                <>
                                    <div className="overflow-x-auto">
                                        <table className="sgh-table sgh-table-border table-fixed">
                                            <thead>
                                                <tr>
                                                    <Th className="min-w-[200px]">{t('landlord.users.columns.name')}</Th>
                                                    <Th className="min-w-[200px]">{t('landlord.users.columns.email')}</Th>
                                                    <Th className="min-w-[200px]">{t('landlord.users.columns.roles')}</Th>
                                                    <Th className="min-w-[150px]">{t('landlord.users.columns.direct_permissions')}</Th>
                                                    <Th className="min-w-[180px] text-center">{t('landlord.users.columns.actions')}</Th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {users.map((user) => (
                                                    <tr key={user.id}>
                                                        <td>
                                                            <span className="text-sm font-medium text-foreground">{user.name}</span>
                                                        </td>
                                                        <td>
                                                            <span className="text-sm text-secondary-foreground">{user.email}</span>
                                                        </td>
                                                        <td>
                                                            <div className="flex flex-wrap items-center gap-1.5">
                                                                {user.roles.length > 0 ? (
                                                                    user.roles.map((role) => (
                                                                        <span key={role} className="sgh-badge sgh-badge-sm sgh-badge-outline">
                                                                            {role}
                                                                        </span>
                                                                    ))
                                                                ) : (
                                                                    <span className="text-2sm text-muted-foreground">{t('landlord.users.no_roles')}</span>
                                                                )}
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span className="sgh-badge sgh-badge-sm sgh-badge-primary">{tChoice('landlord.users.permissions_count', user.permissionsCount)}</span>
                                                        </td>
                                                        <td className="text-center">
                                                            <div className="flex items-center justify-center gap-2">
                                                                <Link href={editRoles({ tenant: tenant.id, user: user.id })} className="sgh-btn sgh-btn-sm sgh-btn-outline">
                                                                    <IconShieldCheckFilled aria-hidden />
                                                                    {t('landlord.users.roles_button')}
                                                                </Link>
                                                                <Link href={editPermissions({ tenant: tenant.id, user: user.id })} className="sgh-btn sgh-btn-sm sgh-btn-outline">
                                                                    <IconEditFilled aria-hidden />
                                                                    {t('landlord.users.permissions_button')}
                                                                </Link>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>

                                    {pagination.lastPage > 1 && (
                                        <div className="flex justify-center pt-4">
                                            <Pagination pagination={pagination} />
                                        </div>
                                    )}
                                </>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
