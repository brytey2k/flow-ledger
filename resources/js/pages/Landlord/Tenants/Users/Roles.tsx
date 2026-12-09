import { Head } from '@inertiajs/react';
import { IconArrowLeft } from '@tabler/icons-react';
import { HeaderLink, TenantAccessHeader } from '@/components/landlord/TenantAccessHeader';
import { TenantAccessForm } from '@/components/landlord/TenantAccessForm';
import { useTranslation } from '@/lib/i18n';
import { index as tenantsIndex } from '@/routes/landlord/tenants';
import { update } from '@/routes/landlord/tenants/users/roles';
import { index as usersIndex } from '@/routes/landlord/tenants/users-permissions';
import type { TenantUserRolesProps } from '@/generated/data';

export default function Roles({ tenant, user, roles, selectedRoleIds }: TenantUserRolesProps) {
    const { t } = useTranslation();
    const back = usersIndex(tenant.id);

    return (
        <>
            <Head title={t('landlord.users.roles_title', { user: user.name })} />
            <TenantAccessHeader
                title={t('landlord.users.roles_title', { user: user.name })}
                crumbs={[{ label: t('landlord.breadcrumb_tenants'), href: tenantsIndex() }, { label: tenant.name, href: back }, { label: user.email ?? '' }]}
                actions={<HeaderLink href={back} icon={<IconArrowLeft className="rtl:rotate-180" aria-hidden />} label={t('landlord.users.back')} />}
            />
            <TenantAccessForm
                title={t('landlord.users.roles_card')}
                action={update({ tenant: tenant.id, user: user.id })}
                warning={t('landlord.users.roles_warning')}
                errorField="roles"
                submitLabel={t('landlord.users.update_roles')}
                cancelHref={back}
            >
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-2 xl:grid-cols-3">
                    {roles.length === 0 ? (
                        <div className="col-span-full">
                            <p className="text-sm text-muted-foreground">{t('landlord.roles.empty_subtext')}</p>
                        </div>
                    ) : (
                        roles.map((role) => (
                            <div key={role.id} className="flex items-start gap-2">
                                <input
                                    type="checkbox"
                                    id={`role-${role.id}`}
                                    name="roles[]"
                                    value={role.id}
                                    defaultChecked={selectedRoleIds.includes(role.id)}
                                    className="mt-1"
                                />
                                <label htmlFor={`role-${role.id}`} className="cursor-pointer text-sm">
                                    {role.name}
                                </label>
                            </div>
                        ))
                    )}
                </div>
            </TenantAccessForm>
        </>
    );
}
