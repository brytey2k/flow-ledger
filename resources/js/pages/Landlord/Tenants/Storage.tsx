import { Head } from '@inertiajs/react';
import { TenantAdminNav } from '@/components/landlord/TenantAdminNav';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { cleanup } from '@/routes/landlord/tenants/storage';
import type { TenantStorageProps } from '@/generated/data';

export default function Storage({ tenant, usage, orphanedFiles, orphanedCount, orphanedSize, missingFiles, missingCount }: TenantStorageProps) {
    const { t } = useTranslation();
    const { number } = useFormatters();

    return (
        <>
            <Head title={t('landlord.storage.title')} />
            <TenantAdminNav tenantId={tenant.id} current="storage" />
            <div className="sgh-container-fixed">
                <div className="flex flex-col gap-2 pb-7.5">
                    <h1 className="text-xl font-medium leading-none text-mono">{t('landlord.storage.title')}</h1>
                    <p className="text-sm text-secondary-foreground">{t('landlord.storage.subtitle')}</p>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="grid gap-5 lg:gap-7.5">
                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title">{t('landlord.storage.usage')}</h3>
                        </div>
                        <div className="sgh-card-content grid gap-2 text-sm">
                            {usage.length > 0 ? (
                                usage.map((row) => (
                                    <div key={row.type} className="flex justify-between">
                                        <span>{t('landlord.storage.usage_row', { type: row.type })}</span>
                                        <span className="font-medium">{t('landlord.storage.usage_files', { files: number(row.files), size: row.size })}</span>
                                    </div>
                                ))
                            ) : (
                                <span className="text-muted-foreground">{t('landlord.storage.no_attachments')}</span>
                            )}
                        </div>
                    </div>

                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title">{t('landlord.storage.orphaned', { count: orphanedCount, size: orphanedSize })}</h3>
                            <p className="sgh-card-subtitle">{t('landlord.storage.orphaned_subtitle')}</p>
                        </div>
                        <div className="sgh-card-content grid gap-4">
                            {orphanedFiles.map((path) => (
                                <span key={path} className="break-all text-2sm">
                                    {path}
                                </span>
                            ))}
                            {orphanedCount > orphanedFiles.length && (
                                <span className="text-2sm text-muted-foreground">{t('landlord.storage.and_more', { count: orphanedCount - orphanedFiles.length })}</span>
                            )}
                            {orphanedCount > 0 && (
                                <div>
                                    <ConfirmButton
                                        action={cleanup(tenant.id)}
                                        message={t('landlord.storage.delete_orphans_confirm')}
                                        confirmLabel={t('landlord.storage.delete_orphans')}
                                        buttonClassName="sgh-btn sgh-btn-danger"
                                    >
                                        {t('landlord.storage.delete_orphans')}
                                    </ConfirmButton>
                                </div>
                            )}
                        </div>
                    </div>

                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title">{t('landlord.storage.missing', { count: missingCount })}</h3>
                            <p className="sgh-card-subtitle">{t('landlord.storage.missing_subtitle')}</p>
                        </div>
                        <div className="sgh-card-content grid gap-2">
                            {missingFiles.map((path) => (
                                <span key={path} className="break-all text-2sm">
                                    {path}
                                </span>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}
