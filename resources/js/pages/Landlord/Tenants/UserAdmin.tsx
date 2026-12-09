import { Form, Head } from '@inertiajs/react';
import { TenantAdminNav } from '@/components/landlord/TenantAdminNav';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { useTranslation } from '@/lib/i18n';
import { forceLogout, index, resendInvite, resetTwoStep, unlock } from '@/routes/landlord/tenants/user-admin';
import type { TenantUserAdminProps } from '@/generated/data';

export default function UserAdmin({ tenant, users, search }: TenantUserAdminProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('landlord.user_admin.title')} />
            <TenantAdminNav tenantId={tenant.id} current="user_admin" />
            <div className="sgh-container-fixed">
                <div className="flex flex-col gap-2 pb-7.5">
                    <h1 className="text-xl font-medium leading-none text-mono">{t('landlord.user_admin.title')}</h1>
                    <p className="text-sm text-secondary-foreground">{t('landlord.user_admin.subtitle')}</p>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="grid gap-5">
                    <Form action={index.url(tenant.id)} method="get" className="flex gap-2" options={{ preserveScroll: true }}>
                        <input name="q" defaultValue={search} className="sgh-input w-72" placeholder={t('landlord.user_admin.search_placeholder')} aria-label={t('landlord.user_admin.search')} />
                        <button className="sgh-btn sgh-btn-light" type="submit">
                            {t('landlord.user_admin.search')}
                        </button>
                    </Form>

                    <div className="sgh-card">
                        <div className="sgh-card-content p-0">
                            {users.length === 0 ? (
                                <div className="p-8 text-center text-muted-foreground">{t('landlord.user_admin.empty')}</div>
                            ) : (
                                <div className="divide-y">
                                    {users.map((user) => {
                                        const args = { tenant: tenant.id, userId: user.id };

                                        return (
                                            <div key={user.id} className="flex flex-wrap items-center justify-between gap-4 p-4 text-sm">
                                                <div className="flex flex-col gap-1">
                                                    <span className="font-medium">{user.name}</span>
                                                    <span className="text-2sm text-secondary-foreground">{user.email}</span>
                                                    <div className="flex gap-1.5">
                                                        <span className={`sgh-badge ${user.status === 'active' ? 'sgh-badge-success' : 'sgh-badge-warning'}`}>{user.statusLabel}</span>
                                                        <span className="sgh-badge sgh-badge-outline">
                                                            {user.isOidcUser
                                                                ? user.ssoLinked
                                                                    ? t('landlord.user_admin.sso_linked')
                                                                    : t('landlord.user_admin.sso_not_linked')
                                                                : t('landlord.user_admin.local_login')}
                                                        </span>
                                                        {user.twoStep && <span className="sgh-badge sgh-badge-outline">{t('landlord.user_admin.two_step_on')}</span>}
                                                    </div>
                                                </div>
                                                <div className="flex flex-wrap gap-2">
                                                    <ActionButton action={forceLogout(args)} label={t('landlord.user_admin.force_logout')} />
                                                    {user.status === 'invited' && <ActionButton action={resendInvite(args)} label={t('landlord.user_admin.resend_invite')} />}
                                                    {user.twoStep && (
                                                        <ConfirmButton
                                                            action={resetTwoStep(args)}
                                                            message={t('landlord.user_admin.reset_two_step_confirm', { name: user.name })}
                                                            confirmLabel={t('landlord.user_admin.reset_two_step')}
                                                            buttonClassName="sgh-btn sgh-btn-sm sgh-btn-light"
                                                        >
                                                            {t('landlord.user_admin.reset_two_step')}
                                                        </ConfirmButton>
                                                    )}
                                                    {user.status === 'suspended' && <ActionButton action={unlock(args)} label={t('landlord.user_admin.unlock')} primary />}
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}

/**
 * A one-click action on a user: a form holding just its button, as the Blade page had.
 */
function ActionButton({ action, label, primary = false }: { action: { url: string; method: 'post' }; label: string; primary?: boolean }) {
    return (
        <Form action={action} options={{ preserveScroll: true }} disableWhileProcessing>
            <button className={`sgh-btn sgh-btn-sm ${primary ? 'sgh-btn-primary' : 'sgh-btn-light'}`} type="submit">
                {label}
            </button>
        </Form>
    );
}
