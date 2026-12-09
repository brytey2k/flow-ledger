import { Head } from '@inertiajs/react';
import { IconArrowLeft } from '@tabler/icons-react';
import { HeaderLink, TenantAccessHeader } from '@/components/landlord/TenantAccessHeader';
import { TenantAccessForm } from '@/components/landlord/TenantAccessForm';
import { PermissionSelector } from '@/components/permissions/PermissionSelector';
import { useTranslation } from '@/lib/i18n';
import { index as tenantsIndex } from '@/routes/landlord/tenants';
import { index as rolesIndex } from '@/routes/landlord/tenants/roles';
import { update } from '@/routes/landlord/tenants/roles/permissions';
import type { TenantRolePermissionsProps } from '@/generated/data';

export default function Permissions({ tenant, role, permissionGroups, selectedPermissionIds }: TenantRolePermissionsProps) {
    const { t } = useTranslation();
    const back = rolesIndex(tenant.id);

    return (
        <>
            <Head title={t('landlord.roles.permissions_title', { role: role.name })} />
            <TenantAccessHeader
                title={t('landlord.roles.permissions_title', { role: role.name })}
                crumbs={[{ label: t('landlord.breadcrumb_tenants'), href: tenantsIndex() }, { label: tenant.name, href: back }, { label: role.name }]}
                actions={<HeaderLink href={back} icon={<IconArrowLeft className="rtl:rotate-180" aria-hidden />} label={t('landlord.roles.back')} />}
            />
            <TenantAccessForm
                title={t('landlord.roles.manage_permissions')}
                action={update({ tenant: tenant.id, role: role.id })}
                warning={t('landlord.roles.permissions_warning')}
                errorField="permissions"
                submitLabel={t('landlord.roles.update_permissions')}
                cancelHref={back}
            >
                <PermissionSelector groups={permissionGroups} selectedIds={selectedPermissionIds} />
            </TenantAccessForm>
        </>
    );
}
