import { Head } from '@inertiajs/react';
import { IconArrowLeft } from '@tabler/icons-react';
import { HeaderLink, TenantAccessHeader } from '@/components/landlord/TenantAccessHeader';
import { TenantAccessForm } from '@/components/landlord/TenantAccessForm';
import { PermissionSelector } from '@/components/permissions/PermissionSelector';
import { useTranslation } from '@/lib/i18n';
import { index as tenantsIndex } from '@/routes/landlord/tenants';
import { update } from '@/routes/landlord/tenants/users/permissions';
import { index as usersIndex } from '@/routes/landlord/tenants/users-permissions';
import type { TenantUserPermissionsProps } from '@/generated/data';

export default function Permissions({ tenant, user, permissionGroups, selectedPermissionIds }: TenantUserPermissionsProps) {
    const { t } = useTranslation();
    const back = usersIndex(tenant.id);

    return (
        <>
            <Head title={t('landlord.users.permissions_title', { user: user.name })} />
            <TenantAccessHeader
                title={t('landlord.users.permissions_title', { user: user.name })}
                crumbs={[{ label: t('landlord.breadcrumb_tenants'), href: tenantsIndex() }, { label: tenant.name, href: back }, { label: user.email ?? '' }]}
                actions={<HeaderLink href={back} icon={<IconArrowLeft className="rtl:rotate-180" aria-hidden />} label={t('landlord.users.back')} />}
            />
            <TenantAccessForm
                title={t('landlord.users.permissions_card')}
                action={update({ tenant: tenant.id, user: user.id })}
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
