import { Form, Head, Link } from '@inertiajs/react';
import { IconCheckFilled, IconCircleCheckFilled, IconCircleXFilled } from '@tabler/icons-react';
import { BackLink } from '@/components/ui/BackLink';
import { useTranslation } from '@/lib/i18n';
import { bulkUpdate } from '@/routes/landlord/feature-flags';
import { index as tenantsIndex } from '@/routes/landlord/tenants';
import { update } from '@/routes/landlord/tenants/feature-flags';
import type { TenantFeatureFlagsProps } from '@/generated/data';

export default function FeatureFlags({ tenant, flags }: TenantFeatureFlagsProps) {
    const { t } = useTranslation();
    const enabledCount = flags.filter((flag) => flag.enabled).length;

    return (
        <>
            <Head title={`${t('landlord.feature_flags.title')} - ${tenant.name}`} />
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
                    <div className="flex flex-col justify-center gap-2">
                        <h1 className="text-xl font-medium leading-none text-mono">{t('landlord.feature_flags.title')}</h1>
                        <div className="flex items-center gap-2 text-sm font-normal text-secondary-foreground">
                            <Link href={tenantsIndex()} className="hover:text-primary">
                                {t('landlord.breadcrumb_tenants')}
                            </Link>
                            <span>/</span>
                            <span>{tenant.name}</span>
                            <span>/</span>
                            <span>{t('landlord.feature_flags.title')}</span>
                        </div>
                    </div>
                    <div className="flex items-center gap-2.5">
                        <BackLink href={tenantsIndex()} label={t('landlord.back_to_tenants')} />
                    </div>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="grid gap-5 lg:gap-7.5">
                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title">{t('landlord.feature_flags.tenant_title', { tenant: tenant.name })}</h3>
                            <div className="flex items-center gap-2">
                                <span className="sgh-badge sgh-badge-sm sgh-badge-outline">
                                    {t('landlord.feature_flags.enabled_count', { enabled: enabledCount, total: flags.length })}
                                </span>
                            </div>
                        </div>
                        <div className="sgh-card-content">
                            <Form action={update(tenant.id)} disableWhileProcessing>
                                {({ errors }) => (
                                    <>
                                        <div className="overflow-x-auto">
                                            <table className="sgh-table sgh-table-border">
                                                <thead>
                                                    <tr>
                                                        <th className="w-12">
                                                            <span className="sgh-table-col">
                                                                <span className="sgh-table-col-label">{t('landlord.feature_flags.columns.enabled')}</span>
                                                            </span>
                                                        </th>
                                                        <th className="min-w-[200px]">
                                                            <span className="sgh-table-col">
                                                                <span className="sgh-table-col-label">{t('landlord.feature_flags.columns.feature')}</span>
                                                            </span>
                                                        </th>
                                                        <th className="min-w-[150px]">
                                                            <span className="sgh-table-col">
                                                                <span className="sgh-table-col-label">{t('landlord.feature_flags.columns.status')}</span>
                                                            </span>
                                                        </th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    {flags.map((flag) => (
                                                        <tr key={flag.value}>
                                                            <td className="text-center">
                                                                <input
                                                                    type="checkbox"
                                                                    name="flags[]"
                                                                    value={flag.value}
                                                                    className="sgh-checkbox"
                                                                    id={`flag_${flag.value}`}
                                                                    defaultChecked={flag.enabled}
                                                                />
                                                            </td>
                                                            <td>
                                                                <label htmlFor={`flag_${flag.value}`} className="cursor-pointer">
                                                                    <span className="text-sm font-medium text-foreground">{flag.label}</span>
                                                                    <span className="block text-2sm text-secondary-foreground">{flag.value}</span>
                                                                </label>
                                                            </td>
                                                            <td>
                                                                {flag.enabled ? (
                                                                    <span className="sgh-badge sgh-badge-sm sgh-badge-success sgh-badge-outline">{t('landlord.feature_flags.enabled')}</span>
                                                                ) : (
                                                                    <span className="sgh-badge sgh-badge-sm sgh-badge-neutral sgh-badge-outline">{t('landlord.feature_flags.disabled')}</span>
                                                                )}
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>

                                        {errors.flags && <div className="mt-2 text-sm text-destructive">{errors.flags}</div>}
                                        {Object.entries(errors)
                                            .filter(([field]) => field.startsWith('flags.'))
                                            .slice(0, 1)
                                            .map(([field, message]) => (
                                                <div key={field} className="mt-2 text-sm text-destructive">
                                                    {message}
                                                </div>
                                            ))}

                                        <div className="mt-6 flex justify-end">
                                            <button type="submit" className="sgh-btn sgh-btn-primary">
                                                <IconCheckFilled aria-hidden />
                                                {t('common.save_changes')}
                                            </button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </div>
                    </div>

                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title">{t('landlord.feature_flags.bulk_operations')}</h3>
                            <div className="flex items-center gap-2">
                                <span className="sgh-badge sgh-badge-sm sgh-badge-outline sgh-badge-warning">{t('landlord.feature_flags.affects_all')}</span>
                            </div>
                        </div>
                        <div className="sgh-card-content">
                            <p className="mb-4 text-sm text-secondary-foreground">{t('landlord.feature_flags.bulk_help')}</p>

                            <Form action={bulkUpdate()} className="flex flex-wrap items-end gap-4" disableWhileProcessing>
                                <div className="min-w-[200px] flex-1">
                                    <label className="sgh-form-label mb-2 block" htmlFor="bulk_flag">
                                        {t('landlord.feature_flags.select_feature')}
                                    </label>
                                    <select id="bulk_flag" name="flag" className="sgh-input w-full" required>
                                        <option value="">{t('landlord.feature_flags.choose_feature')}</option>
                                        {flags.map((flag) => (
                                            <option key={flag.value} value={flag.value}>
                                                {flag.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div className="flex gap-2">
                                    <button type="submit" name="action" value="enable" className="sgh-btn sgh-btn-success">
                                        <IconCircleCheckFilled aria-hidden />
                                        {t('landlord.feature_flags.enable_all')}
                                    </button>
                                    <button type="submit" name="action" value="disable" className="sgh-btn sgh-btn-danger">
                                        <IconCircleXFilled aria-hidden />
                                        {t('landlord.feature_flags.disable_all')}
                                    </button>
                                </div>
                            </Form>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
