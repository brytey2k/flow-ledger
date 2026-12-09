import { Form, Head, Link } from '@inertiajs/react';
import { useTranslation } from '@/lib/i18n';
import { bulkUpdate } from '@/routes/landlord/feature-flags';
import { index as tenantFlags } from '@/routes/landlord/tenants/feature-flags';
import type { FeatureFlagsOverviewProps } from '@/generated/data';

export default function Index({ flags, tenants }: FeatureFlagsOverviewProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('landlord.feature_flags.title')} />
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5">
                    <div className="flex flex-col gap-2">
                        <h1 className="text-xl font-medium leading-none text-mono">{t('landlord.feature_flags.title')}</h1>
                        <p className="text-sm text-secondary-foreground">{t('landlord.feature_flags.subtitle')}</p>
                    </div>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="grid gap-5 lg:gap-7.5">
                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title">{t('landlord.feature_flags.bulk_actions')}</h3>
                        </div>
                        <div className="sgh-card-content">
                            <Form action={bulkUpdate()} className="flex flex-wrap items-end gap-4" disableWhileProcessing>
                                <div className="flex flex-col gap-1.5">
                                    <label className="text-sm font-medium" htmlFor="bulk_flag">
                                        {t('landlord.feature_flags.feature')}
                                    </label>
                                    <select id="bulk_flag" name="flag" className="sgh-select w-60" required>
                                        {flags.map((flag) => (
                                            <option key={flag.value} value={flag.value}>
                                                {flag.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="flex gap-2">
                                    <button type="submit" name="action" value="enable" className="sgh-btn sgh-btn-primary">
                                        {t('landlord.feature_flags.enable_all')}
                                    </button>
                                    <button type="submit" name="action" value="disable" className="sgh-btn sgh-btn-light">
                                        {t('landlord.feature_flags.disable_all')}
                                    </button>
                                </div>
                            </Form>
                        </div>
                    </div>

                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title">{t('landlord.feature_flags.tenants')}</h3>
                            <p className="sgh-card-subtitle">{t('landlord.feature_flags.tenants_subtitle')}</p>
                        </div>
                        <div className="sgh-card-content p-0">
                            {tenants.length === 0 ? (
                                <div className="p-8 text-center text-muted-foreground">{t('landlord.feature_flags.no_tenants')}</div>
                            ) : (
                                <div className="divide-y">
                                    {tenants.map((tenant) => (
                                        <div key={tenant.id} className="flex items-center justify-between gap-4 p-4 hover:bg-secondary/50">
                                            <div className="flex flex-col gap-0.5">
                                                <span className="text-sm font-medium">{tenant.id}</span>
                                                <span className="text-xs text-muted-foreground">{tenant.domain ?? t('landlord.dash')}</span>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                {tenant.suspended ? (
                                                    <span className="sgh-badge sgh-badge-danger sgh-badge-sm">{t('landlord.status_suspended')}</span>
                                                ) : (
                                                    <span className="sgh-badge sgh-badge-success sgh-badge-sm">{t('landlord.status_active')}</span>
                                                )}
                                                <Link href={tenantFlags(tenant.id)} className="sgh-btn sgh-btn-sm sgh-btn-light">
                                                    {t('landlord.feature_flags.manage')}
                                                </Link>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
