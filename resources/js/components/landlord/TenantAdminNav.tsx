import { Link } from '@inertiajs/react';
import { useTranslation } from '@/lib/i18n';
import { edit as announcements } from '@/routes/landlord/tenants/announcements';
import { index as dataTools } from '@/routes/landlord/tenants/data-tools';
import { index as failedJobs } from '@/routes/landlord/tenants/failed-jobs';
import { index as fixUps } from '@/routes/landlord/tenants/fix-ups';
import { index as health } from '@/routes/landlord/tenants/health';
import { index as phoneNumbers } from '@/routes/landlord/tenants/phone-numbers';
import { index as storage } from '@/routes/landlord/tenants/storage';
import { index as userAdmin } from '@/routes/landlord/tenants/user-admin';

export type TenantAdminPage = 'health' | 'data_tools' | 'fix_ups' | 'phone_numbers' | 'failed_jobs' | 'storage' | 'user_admin' | 'announcements';

const PAGES: [TenantAdminPage, (tenant: string) => { url: string; method: 'get' }][] = [
    ['health', health],
    ['data_tools', dataTools],
    ['fix_ups', fixUps],
    ['phone_numbers', phoneNumbers],
    ['failed_jobs', failedJobs],
    ['storage', storage],
    ['user_admin', userAdmin],
    ['announcements', announcements],
];

/**
 * The row of buttons above a tenant's admin pages (health, data tools, fix-ups and the rest), with the page shown
 * highlighted.
 */
export function TenantAdminNav({ tenantId, current }: { tenantId: string; current: TenantAdminPage }) {
    const { t } = useTranslation();

    return (
        <div className="sgh-container-fixed">
            <div className="flex flex-wrap items-center gap-2 pb-5">
                <span className="pe-2 text-sm font-medium text-mono">{tenantId}</span>
                {PAGES.map(([page, route]) => (
                    <Link
                        key={page}
                        href={route(tenantId)}
                        className={`sgh-btn sgh-btn-sm ${page === current ? 'sgh-btn-primary' : 'sgh-btn-light'}`}
                        aria-current={page === current ? 'page' : undefined}
                    >
                        {t(`landlord.admin_nav.${page}`)}
                    </Link>
                ))}
            </div>
        </div>
    );
}
