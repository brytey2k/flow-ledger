import { Head, Link } from '@inertiajs/react';
import { IconArrowLeft, IconEditFilled, IconShieldCheckFilled, IconUsersGroup } from '@tabler/icons-react';
import { HeaderLink, TenantAccessHeader } from '@/components/landlord/TenantAccessHeader';
import { IndexFilters } from '@/components/ui/IndexFilters';
import { Th } from '@/components/ui/Table';
import { useTranslation } from '@/lib/i18n';
import { index as tenantsIndex } from '@/routes/landlord/tenants';
import { index } from '@/routes/landlord/tenants/roles';
import { edit as editPermissions } from '@/routes/landlord/tenants/roles/permissions';
import { index as usersIndex } from '@/routes/landlord/tenants/users-permissions';
import type { TenantRolesIndexProps } from '@/generated/data';

export default function Index({ tenant, roles, query }: TenantRolesIndexProps) {
    const { t, tChoice } = useTranslation();

    return (
        <>
            <Head title={`${t('landlord.roles.title')} — ${tenant.name}`} />
            <TenantAccessHeader
                title={t('landlord.roles.title')}
                crumbs={[{ label: t('landlord.breadcrumb_tenants'), href: tenantsIndex() }, { label: tenant.name }, { label: t('landlord.roles.title') }]}
                actions={
                    <>
                        <HeaderLink href={usersIndex(tenant.id)} icon={<IconUsersGroup aria-hidden />} label={t('landlord.roles.manage_users')} />
                        <HeaderLink href={tenantsIndex()} icon={<IconArrowLeft className="rtl:rotate-180" aria-hidden />} label={t('landlord.back_to_tenants')} />
                    </>
                }
            />

            <div className="sgh-container-fixed">
                <IndexFilters action={index.url(tenant.id)} query={query} searchPlaceholder={t('landlord.roles.search_placeholder')} />

                <div className="grid gap-5 lg:gap-7.5">
                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title">{t('landlord.roles.card', { tenant: tenant.name })}</h3>
                            <div className="flex items-center gap-2">
                                <span className="sgh-badge sgh-badge-sm sgh-badge-outline">{tChoice('landlord.roles.count', roles.length)}</span>
                            </div>
                        </div>
                        <div className="sgh-card-content">
                            {roles.length === 0 ? (
                                <div className="flex flex-col items-center justify-center py-12">
                                    <IconShieldCheckFilled className="mb-4 text-6xl text-muted-foreground" aria-hidden />
                                    <h3 className="mb-2 text-lg font-medium text-foreground">{t('landlord.roles.empty_heading')}</h3>
                                    <p className="text-sm text-secondary-foreground">{t('landlord.roles.empty_subtext')}</p>
                                </div>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="sgh-table sgh-table-border table-fixed">
                                        <thead>
                                            <tr>
                                                <Th className="min-w-[200px]">{t('landlord.roles.columns.name')}</Th>
                                                <Th className="min-w-[120px]">{t('landlord.roles.columns.users')}</Th>
                                                <Th className="min-w-[150px]">{t('landlord.roles.columns.permissions')}</Th>
                                                <Th className="min-w-[100px] text-center">{t('landlord.roles.columns.action')}</Th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {roles.map((role) => (
                                                <tr key={role.id}>
                                                    <td>
                                                        <span className="text-sm font-medium leading-none text-mono">{role.name}</span>
                                                    </td>
                                                    <td>
                                                        <span className="sgh-badge sgh-badge-sm sgh-badge-outline">{tChoice('landlord.roles.users_count', role.usersCount ?? 0)}</span>
                                                    </td>
                                                    <td>
                                                        <span className="sgh-badge sgh-badge-sm sgh-badge-primary">{tChoice('landlord.roles.permissions_count', role.permissionsCount ?? 0)}</span>
                                                    </td>
                                                    <td className="text-center">
                                                        <Link href={editPermissions({ tenant: tenant.id, role: role.id })} className="sgh-btn sgh-btn-sm sgh-btn-outline">
                                                            <IconEditFilled aria-hidden />
                                                            {t('landlord.roles.manage_permissions')}
                                                        </Link>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}

