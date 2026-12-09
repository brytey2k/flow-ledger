import { Form, Head, Link } from '@inertiajs/react';
import { IconCheckFilled } from '@tabler/icons-react';
import { IdpTenantField, TenantFormLayout, TenantTextField } from '@/components/landlord/TenantFormParts';
import { useTranslation } from '@/lib/i18n';
import { index, update } from '@/routes/landlord/tenants';
import type { TenantEditProps } from '@/generated/data';

export default function Edit({ id, name, idpTenantId, idpTenants }: TenantEditProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('landlord.tenants.edit_title')} />
            <TenantFormLayout title={t('landlord.tenants.edit_title')} subtitle={t('landlord.tenants.edit_subtitle')}>
                <Form action={update(id)} className="grid gap-7" disableWhileProcessing>
                    {({ errors, processing }) => (
                        <>
                            <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                <div>
                                    <label className="sgh-form-label mb-2 block" htmlFor="id">
                                        {t('landlord.tenants.fields.subdomain')}
                                    </label>
                                    <input id="id" type="text" value={id} className="sgh-input w-full" disabled readOnly />
                                    <div className="mt-1 text-xs text-muted-foreground">{t('landlord.tenants.fields.subdomain_locked')}</div>
                                </div>

                                <TenantTextField
                                    id="name"
                                    label={t('landlord.tenants.fields.name')}
                                    defaultValue={name}
                                    placeholder={t('landlord.tenants.fields.name_placeholder')}
                                    error={errors.name}
                                />

                                <IdpTenantField idpTenants={idpTenants} value={idpTenantId ?? ''} error={errors.idp_tenant_id} />
                            </div>

                            <div className="mt-2 flex items-center justify-start gap-2.5 pt-5">
                                <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                    <IconCheckFilled aria-hidden />
                                    {t('common.save_changes')}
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
