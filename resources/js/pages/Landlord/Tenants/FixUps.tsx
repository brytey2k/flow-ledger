import { Form, Head } from '@inertiajs/react';
import { TenantAdminNav } from '@/components/landlord/TenantAdminNav';
import { useTranslation } from '@/lib/i18n';
import { run } from '@/routes/landlord/tenants/fix-ups';
import type { TenantFixUpsProps } from '@/generated/data';

export default function FixUps({ tenant, fixUps }: TenantFixUpsProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('landlord.fix_ups.title')} />
            <TenantAdminNav tenantId={tenant.id} current="fix_ups" />
            <div className="sgh-container-fixed">
                <div className="flex flex-col gap-2 pb-7.5">
                    <h1 className="text-xl font-medium leading-none text-mono">{t('landlord.fix_ups.title')}</h1>
                    <p className="text-sm text-secondary-foreground">{t('landlord.fix_ups.subtitle')}</p>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="grid gap-5 lg:gap-7.5">
                    {fixUps.map((fixUp) => (
                        <div key={fixUp.value} className="sgh-card">
                            <div className="sgh-card-header">
                                <h3 className="sgh-card-title">{fixUp.label}</h3>
                                <p className="sgh-card-subtitle">{fixUp.description}</p>
                            </div>
                            <div className="sgh-card-content">
                                <Form
                                    action={run({ tenant: tenant.id, fixUp: fixUp.value })}
                                    className="flex flex-wrap items-end gap-4"
                                    options={{ preserveScroll: true }}
                                    disableWhileProcessing
                                >
                                    {({ errors }) => (
                                        <>
                                            {fixUp.asksKind && (
                                                <div className="flex flex-col gap-1.5">
                                                    <label className="text-sm font-medium" htmlFor={`kind_${fixUp.value}`}>
                                                        {t('landlord.fix_ups.request_type')}
                                                    </label>
                                                    <select id={`kind_${fixUp.value}`} name="kind" className="sgh-select w-48" required>
                                                        <option value="payment">{t('landlord.fix_ups.kind_payment')}</option>
                                                        <option value="retirement">{t('landlord.fix_ups.kind_retirement')}</option>
                                                    </select>
                                                    {errors.kind && <p className="text-sm text-destructive">{errors.kind}</p>}
                                                </div>
                                            )}
                                            <div className="flex flex-col gap-1.5">
                                                <label className="text-sm font-medium" htmlFor={`record_${fixUp.value}`}>
                                                    {fixUp.recordLabel}
                                                </label>
                                                <input
                                                    id={`record_${fixUp.value}`}
                                                    name="record_id"
                                                    type="number"
                                                    min={1}
                                                    className="sgh-input w-48"
                                                    required={fixUp.recordRequired}
                                                    aria-invalid={errors.record_id ? true : undefined}
                                                />
                                                {errors.record_id && <p className="text-sm text-destructive">{errors.record_id}</p>}
                                            </div>
                                            <button type="submit" className="sgh-btn sgh-btn-primary">
                                                {t('landlord.fix_ups.run')}
                                            </button>
                                        </>
                                    )}
                                </Form>
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </>
    );
}
