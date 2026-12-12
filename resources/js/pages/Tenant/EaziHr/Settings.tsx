import { Form, Head } from '@inertiajs/react';
import { IconCheckFilled } from '@tabler/icons-react';
import { Card } from '@/components/ui/Card';
import { PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { update } from '@/routes/eazi-hr-integration';
import type { EaziHrSettingsProps } from '@/generated/data';

/**
 * Settings > eazi-hr Integration: whether eazi-hr may manage the staff list, the IAM client it signs in with, and the
 * eazi-hr address advances are sent to for recovery through payroll.
 */
export default function Settings({ enabled, clientId, baseUrl, resource, employeesEndpoint, linkedStaff }: EaziHrSettingsProps) {
    const { t, tChoice } = useTranslation();

    return (
        <>
            <Head title={t('eazi_hr.settings.title')} />
            <PageHeader title={t('eazi_hr.settings.title')} subtitle={t('eazi_hr.settings.subtitle')} />

            <div className="sgh-container-fixed">
                <Form action={update()} className="grid gap-5 lg:gap-7.5" options={{ preserveScroll: true }}>
                    {({ errors, processing }) => (
                        <>
                            <Card title={t('eazi_hr.settings.connection_card')} contentClassName="grid gap-5">
                                <div className="flex items-start gap-3">
                                    <input type="hidden" name="enabled" value="0" />
                                    <input type="checkbox" id="enabled" name="enabled" value="1" className="mt-1" defaultChecked={enabled} />
                                    <div>
                                        <label className="sgh-form-label mb-0" htmlFor="enabled">
                                            {t('eazi_hr.settings.enabled')}
                                        </label>
                                        <p className="mt-1 text-xs text-muted-foreground">{t('eazi_hr.settings.enabled_hint')}</p>
                                        <p className="mt-1 text-xs text-muted-foreground">{tChoice('eazi_hr.settings.linked_staff', linkedStaff, { count: linkedStaff })}</p>
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                    <TextSetting
                                        id="client_id"
                                        label={t('eazi_hr.settings.client_id')}
                                        hint={t('eazi_hr.settings.client_id_hint')}
                                        defaultValue={clientId ?? ''}
                                        maxLength={255}
                                        error={errors.client_id}
                                    />
                                    <TextSetting
                                        id="base_url"
                                        type="url"
                                        label={t('eazi_hr.settings.base_url')}
                                        hint={t('eazi_hr.settings.base_url_hint')}
                                        defaultValue={baseUrl ?? ''}
                                        placeholder="https://acme.eazi-hr.example.com"
                                        maxLength={2000}
                                        error={errors.base_url}
                                    />
                                    <ReadOnlySetting
                                        id="resource"
                                        label={t('eazi_hr.settings.resource')}
                                        value={resource ?? ''}
                                        hint={resource === null ? t('eazi_hr.settings.resource_missing') : t('eazi_hr.settings.resource_hint')}
                                    />
                                    <ReadOnlySetting
                                        id="employees_endpoint"
                                        label={t('eazi_hr.settings.employees_endpoint')}
                                        value={employeesEndpoint}
                                        hint={t('eazi_hr.settings.employees_endpoint_hint')}
                                    />
                                </div>
                            </Card>

                            <div className="flex items-center justify-start gap-2.5">
                                <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                    <IconCheckFilled aria-hidden />
                                    {t('common.save')}
                                </button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

function TextSetting({
    id,
    type = 'text',
    label,
    hint,
    defaultValue,
    placeholder,
    maxLength,
    error,
}: {
    id: string;
    type?: 'text' | 'url';
    label: string;
    hint: string;
    defaultValue: string;
    placeholder?: string;
    maxLength: number;
    error?: string;
}) {
    return (
        <div>
            <label className="sgh-form-label mb-2 block" htmlFor={id}>
                {label}
            </label>
            <input
                id={id}
                name={id}
                type={type}
                maxLength={maxLength}
                className="sgh-input w-full"
                defaultValue={defaultValue}
                placeholder={placeholder}
                aria-describedby={`${id}_hint`}
                aria-invalid={error ? true : false}
            />
            <div id={`${id}_hint`} className="mt-1 text-xs text-muted-foreground">
                {hint}
            </div>
            {error && <p className="mt-1 text-sm text-destructive">{error}</p>}
        </div>
    );
}

function ReadOnlySetting({ id, label, value, hint }: { id: string; label: string; value: string; hint: string }) {
    return (
        <div>
            <label className="sgh-form-label mb-2 block" htmlFor={id}>
                {label}
            </label>
            <input id={id} type="text" readOnly className="sgh-input w-full" value={value} aria-describedby={`${id}_hint`} />
            <div id={`${id}_hint`} className="mt-1 text-xs text-muted-foreground">
                {hint}
            </div>
        </div>
    );
}
