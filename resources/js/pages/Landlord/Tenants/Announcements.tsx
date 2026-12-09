import { Form, Head } from '@inertiajs/react';
import { TenantAdminNav } from '@/components/landlord/TenantAdminNav';
import { useTranslation } from '@/lib/i18n';
import { update } from '@/routes/landlord/tenants/announcements';
import type { TenantAnnouncementsProps } from '@/generated/data';

export default function Announcements({ tenant, announcementMessage, announcementLevel, maintenanceMode, maintenanceMessage }: TenantAnnouncementsProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('landlord.announcements.title')} />
            <TenantAdminNav tenantId={tenant.id} current="announcements" />
            <div className="sgh-container-fixed">
                <div className="flex flex-col gap-2 pb-7.5">
                    <h1 className="text-xl font-medium leading-none text-mono">{t('landlord.announcements.title')}</h1>
                    <p className="text-sm text-secondary-foreground">{t('landlord.announcements.subtitle')}</p>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <Form action={update(tenant.id)} className="grid gap-5 lg:gap-7.5" disableWhileProcessing>
                    {({ errors }) => (
                        <>
                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('landlord.announcements.banner')}</h3>
                                    <p className="sgh-card-subtitle">{t('landlord.announcements.banner_subtitle')}</p>
                                </div>
                                <div className="sgh-card-content grid gap-4">
                                    <div className="grid gap-2">
                                        <label className="sgh-form-label" htmlFor="announcement_message">
                                            {t('landlord.announcements.message')}
                                        </label>
                                        <textarea
                                            id="announcement_message"
                                            name="announcement_message"
                                            rows={2}
                                            maxLength={500}
                                            className="sgh-input"
                                            defaultValue={announcementMessage}
                                            aria-invalid={errors.announcement_message ? true : undefined}
                                        />
                                        {errors.announcement_message && <p className="text-sm text-destructive">{errors.announcement_message}</p>}
                                    </div>
                                    <div className="grid gap-2">
                                        <label className="sgh-form-label" htmlFor="announcement_level">
                                            {t('landlord.announcements.style')}
                                        </label>
                                        <select id="announcement_level" name="announcement_level" className="sgh-select w-48" defaultValue={announcementLevel}>
                                            <option value="info">{t('landlord.announcements.style_info')}</option>
                                            <option value="warning">{t('landlord.announcements.style_warning')}</option>
                                        </select>
                                        {errors.announcement_level && <p className="text-sm text-destructive">{errors.announcement_level}</p>}
                                    </div>
                                </div>
                            </div>

                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('landlord.announcements.maintenance')}</h3>
                                    <p className="sgh-card-subtitle">{t('landlord.announcements.maintenance_subtitle')}</p>
                                </div>
                                <div className="sgh-card-content grid gap-4">
                                    <label className="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="maintenance_mode" value="1" className="sgh-checkbox" defaultChecked={maintenanceMode} />
                                        {t('landlord.announcements.maintenance_on')}
                                    </label>
                                    <div className="grid gap-2">
                                        <label className="sgh-form-label" htmlFor="maintenance_message">
                                            {t('landlord.announcements.maintenance_message')}
                                        </label>
                                        <textarea
                                            id="maintenance_message"
                                            name="maintenance_message"
                                            rows={2}
                                            maxLength={500}
                                            className="sgh-input"
                                            defaultValue={maintenanceMessage}
                                            aria-invalid={errors.maintenance_message ? true : undefined}
                                        />
                                        {errors.maintenance_message && <p className="text-sm text-destructive">{errors.maintenance_message}</p>}
                                    </div>
                                </div>
                            </div>

                            <div>
                                <button className="sgh-btn sgh-btn-primary" type="submit">
                                    {t('landlord.announcements.save')}
                                </button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
