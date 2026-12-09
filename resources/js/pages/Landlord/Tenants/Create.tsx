import { Form, Head, Link } from '@inertiajs/react';
import { IconPlusFilled } from '@tabler/icons-react';
import { useState } from 'react';
import { PasswordRequirements } from '@/components/auth/PasswordRequirements';
import { IdpTenantField, TenantFormLayout, TenantTextField } from '@/components/landlord/TenantFormParts';
import { useTranslation } from '@/lib/i18n';
import { index, store } from '@/routes/landlord/tenants';
import type { TenantCreateProps } from '@/generated/data';

export default function Create({ idpTenants }: TenantCreateProps) {
    const { t } = useTranslation();
    const [password, setPassword] = useState('');

    return (
        <>
            <Head title={t('landlord.tenants.create_title')} />
            <TenantFormLayout title={t('landlord.tenants.create_title')} subtitle={t('landlord.tenants.create_subtitle')}>
                <Form action={store()} className="grid gap-7" disableWhileProcessing resetOnError={['admin_password']} onError={() => setPassword('')}>
                    {({ errors, processing }) => (
                        <>
                            <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                <TenantTextField
                                    id="id"
                                    label={t('landlord.tenants.fields.subdomain')}
                                    placeholder={t('landlord.tenants.fields.subdomain_placeholder')}
                                    hint={t('landlord.tenants.fields.subdomain_hint')}
                                    error={errors.id}
                                />
                                <TenantTextField id="name" label={t('landlord.tenants.fields.name')} placeholder={t('landlord.tenants.fields.name_placeholder')} error={errors.name} />
                                <TenantTextField
                                    id="admin_email"
                                    type="email"
                                    label={t('landlord.tenants.fields.admin_email')}
                                    placeholder={t('landlord.tenants.fields.admin_email_placeholder')}
                                    error={errors.admin_email}
                                />
                                <TenantTextField
                                    id="admin_password"
                                    type="password"
                                    label={t('landlord.tenants.fields.admin_password')}
                                    placeholder={t('landlord.tenants.fields.admin_password_placeholder')}
                                    error={errors.admin_password}
                                    onChange={setPassword}
                                >
                                    <PasswordRequirements inputId="admin_password" password={password} />
                                </TenantTextField>
                                <IdpTenantField idpTenants={idpTenants} value="" error={errors.idp_tenant_id} />
                            </div>

                            <div className="mt-2 flex items-center justify-start gap-2.5 pt-5">
                                <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                    <IconPlusFilled aria-hidden />
                                    {t('landlord.tenants.create_submit')}
                                </button>
                                <Link className="sgh-btn sgh-btn-light" href={index()}>
                                    {t('common.cancel')}
                                </Link>
                            </div>
                        </>
                    )}
                </Form>
            </TenantFormLayout>
        </>
    );
}
