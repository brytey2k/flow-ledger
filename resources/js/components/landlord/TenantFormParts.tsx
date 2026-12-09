import { Link, usePage } from '@inertiajs/react';
import { IconArrowLeft } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/landlord/tenants';
import type { IdpTenantOptionData } from '@/generated/data';

/**
 * The header and error summary the tenant create and edit pages share, around their card.
 */
export function TenantFormLayout({ title, subtitle, children }: { title: string; subtitle: string; children: ReactNode }) {
    const { t } = useTranslation();
    const messages = Object.values(usePage().props.errors ?? {});

    return (
        <>
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
                    <div className="flex flex-col justify-center gap-2">
                        <h1 className="text-xl font-medium leading-none text-mono">{title}</h1>
                        <div className="flex items-center gap-2 text-sm font-normal text-secondary-foreground">{subtitle}</div>
                    </div>
                    <div className="flex items-center gap-2.5">
                        <Link className="sgh-btn sgh-btn-outline" href={index()}>
                            <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                            {t('landlord.back_to_tenants')}
                        </Link>
                    </div>
                </div>
            </div>

            <div className="sgh-container-fixed">
                {messages.length > 0 && (
                    <div className="mb-5 rounded-lg border border-destructive/30 bg-destructive/10 p-4 text-destructive">
                        <div className="mb-2 font-medium">{t('landlord.tenants.fix_errors')}</div>
                        <ul className="list-disc ps-5 text-sm">
                            {messages.map((message) => (
                                <li key={message}>{message}</li>
                            ))}
                        </ul>
                    </div>
                )}

                <div className="grid gap-5 lg:gap-7.5">
                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title">{t('landlord.tenants.details')}</h3>
                        </div>
                        <div className="sgh-card-content">{children}</div>
                    </div>
                </div>
            </div>
        </>
    );
}

/**
 * The IdP tenant a tenant is linked to: a select of the IdP's tenants, or a text box when the IdP could not be asked.
 */
export function IdpTenantField({ idpTenants, value, error }: { idpTenants: IdpTenantOptionData[]; value: string; error?: string }) {
    const { t } = useTranslation();

    return (
        <div className="lg:col-span-2">
            <label className="sgh-form-label mb-2 block" htmlFor="idp_tenant_id">
                {t('landlord.tenants.fields.idp_tenant')}
            </label>
            {idpTenants.length > 0 ? (
                <select id="idp_tenant_id" name="idp_tenant_id" className="sgh-select w-full" defaultValue={value}>
                    <option value="">{t('landlord.tenants.fields.idp_none')}</option>
                    {idpTenants.map((idpTenant) => (
                        <option key={idpTenant.id} value={idpTenant.id}>
                            {idpTenant.name} ({idpTenant.slug})
                        </option>
                    ))}
                </select>
            ) : (
                <>
                    <input
                        id="idp_tenant_id"
                        name="idp_tenant_id"
                        type="text"
                        defaultValue={value}
                        className="sgh-input w-full"
                        placeholder={t('landlord.tenants.fields.idp_placeholder')}
                    />
                    <p className="mt-1 text-sm text-secondary-foreground">{t('landlord.tenants.fields.idp_unavailable')}</p>
                </>
            )}
            {error && <p className="mt-1 text-sm text-destructive">{error}</p>}
        </div>
    );
}

/**
 * A required text field of the tenant forms, with its error under it as the Blade form drew it.
 */
export function TenantTextField({
    id,
    label,
    type = 'text',
    defaultValue,
    placeholder,
    hint,
    error,
    onChange,
    children,
}: {
    id: string;
    label: string;
    type?: 'text' | 'email' | 'password';
    defaultValue?: string;
    placeholder: string;
    hint?: string;
    error?: string;
    onChange?: (value: string) => void;
    /** Drawn under the input: the password checklist. */
    children?: ReactNode;
}) {
    return (
        <div>
            <label className="sgh-form-label mb-2 block" htmlFor={id}>
                {label} <span className="text-destructive">*</span>
            </label>
            <input
                id={id}
                name={id}
                type={type}
                defaultValue={defaultValue}
                className="sgh-input w-full"
                placeholder={placeholder}
                required
                aria-invalid={error ? 'true' : 'false'}
                onChange={onChange ? (event) => onChange(event.target.value) : undefined}
            />
            {hint && <div className="mt-1 text-xs text-muted-foreground">{hint}</div>}
            {children}
            {error && <p className="mt-1 text-sm text-destructive">{error}</p>}
        </div>
    );
}
