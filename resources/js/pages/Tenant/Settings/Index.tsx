import { Form, Head } from '@inertiajs/react';
import { IconCheckFilled } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { Card } from '@/components/ui/Card';
import { PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { update } from '@/routes/settings';
import type { OptionData, SettingsIndexProps } from '@/generated/data';

type LogoName = 'logo_light' | 'logo_dark' | 'logo_small';

export default function Index({
    logos,
    costCodes,
    defaultAdvanceCostCodeId,
    requireExpenseSourceDocuments,
    requireRetirementSourceDocuments,
    retirementReminders,
    roles,
    branches,
    ssoDefaultBranchId,
    ssoStaffRoleName,
    eaziHrStaffSync,
    eaziHrConfigured,
    eaziHrLinkedStaff,
    eaziHrState,
    eaziHrUnlinkedStaff,
}: SettingsIndexProps) {
    const { t } = useTranslation();

    const logoFields: { name: LogoName; key: string; url: string | null; imageClass: string }[] = [
        { name: 'logo_light', key: 'logo_light', url: logos.lightUrl, imageClass: 'default-logo' },
        { name: 'logo_dark', key: 'logo_dark', url: logos.darkUrl, imageClass: 'default-logo' },
        { name: 'logo_small', key: 'logo_small', url: logos.smallUrl, imageClass: 'small-logo' },
    ];

    return (
        <>
            <Head title={t('settings.title')} />
            <PageHeader title={t('settings.title')} subtitle={t('settings.subtitle')} />
            <div className="sgh-container-fixed">
                {/* A file upload cannot travel as a PUT, so the form posts with the method spoofed. */}
                <Form action={{ url: update().url, method: 'post' }} className="grid gap-5 lg:gap-7.5" options={{ preserveScroll: true }} resetOnSuccess={['logo_light', 'logo_dark', 'logo_small']}>
                    {({ errors, processing }) => (
                        <>
                            <input type="hidden" name="_method" value="put" />

                            <Card title={t('settings.branding_card')}>
                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-3">
                                    {logoFields.map((logo) => (
                                        <div key={logo.name}>
                                            <label className="sgh-form-label mb-2 block" htmlFor={logo.name}>
                                                {t(`settings.fields.${logo.key}`)}
                                            </label>

                                            {logo.url && (
                                                <div className="mb-3 flex items-center gap-4">
                                                    <img
                                                        src={logo.url}
                                                        alt={t(`settings.fields.${logo.key}_preview_alt`)}
                                                        className={`${logo.imageClass} rounded border border-border bg-muted p-2`}
                                                    />
                                                    <div className="flex items-center gap-2">
                                                        <input type="checkbox" id={`remove_${logo.name}`} name={`remove_${logo.name}`} value="1" className="form-checkbox" />
                                                        <label htmlFor={`remove_${logo.name}`} className="sgh-form-label mb-0 text-sm text-destructive">
                                                            {t(`settings.fields.remove_${logo.key}`)}
                                                        </label>
                                                    </div>
                                                </div>
                                            )}

                                            <input
                                                id={logo.name}
                                                name={logo.name}
                                                type="file"
                                                accept="image/png,image/jpeg,image/webp"
                                                className="sgh-input w-full"
                                                aria-invalid={errors[logo.name] ? true : false}
                                            />
                                            <Hint>{t(`settings.fields.${logo.key}_hint`)}</Hint>
                                            <FieldError message={errors[logo.name]} />
                                        </div>
                                    ))}
                                </div>
                            </Card>

                            <Card title={t('settings.advance_defaults_card')}>
                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                    <div>
                                        <label className="sgh-form-label mb-2 block" htmlFor="default_advance_cost_code_id">
                                            {t('settings.fields.default_advance_cost_code')}
                                        </label>
                                        <OptionSelect
                                            name="default_advance_cost_code_id"
                                            value={defaultAdvanceCostCodeId}
                                            empty={t('settings.fields.no_default_cost_code')}
                                            options={costCodes}
                                            invalid={Boolean(errors.default_advance_cost_code_id)}
                                        />
                                        <Hint>{t('settings.fields.default_advance_cost_code_hint')}</Hint>
                                        <FieldError message={errors.default_advance_cost_code_id} />
                                    </div>
                                </div>
                            </Card>

                            <Card title={t('settings.expense_settings_card')}>
                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                    <Toggle
                                        name="require_expense_source_documents"
                                        checked={requireExpenseSourceDocuments}
                                        label={t('settings.fields.require_expense_source_documents')}
                                        hint={t('settings.fields.require_expense_source_documents_hint')}
                                    />
                                </div>
                            </Card>

                            <Card title={t('settings.retirement_settings_card')}>
                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                    <Toggle
                                        name="require_retirement_source_documents"
                                        checked={requireRetirementSourceDocuments}
                                        label={t('settings.fields.require_retirement_source_documents')}
                                        hint={t('settings.fields.require_retirement_source_documents_hint')}
                                    />
                                </div>
                            </Card>

                            <Card title={t('settings.retirement_reminders_card')}>
                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                    {(['grace_period_days', 'frequency_days'] as const).map((field) => {
                                        const name = `retirement_reminder_${field}` as const;

                                        return (
                                            <div key={field}>
                                                <label className="sgh-form-label mb-2 block" htmlFor={name}>
                                                    {t(`settings.fields.${name}`)}
                                                </label>
                                                <input
                                                    type="number"
                                                    id={name}
                                                    name={name}
                                                    min={1}
                                                    defaultValue={field === 'grace_period_days' ? retirementReminders.gracePeriodDays : retirementReminders.frequencyDays}
                                                    className="sgh-input w-full"
                                                    aria-invalid={errors[name] ? true : false}
                                                />
                                                <Hint>{t(`settings.fields.${name}_hint`)}</Hint>
                                                <FieldError message={errors[name]} />
                                            </div>
                                        );
                                    })}

                                    <Toggle
                                        name="retirement_reminder_notify_submitter"
                                        checked={retirementReminders.notifySubmitter}
                                        label={t('settings.fields.retirement_reminder_notify_submitter')}
                                        hint={t('settings.fields.retirement_reminder_notify_submitter_hint')}
                                    />
                                    <Toggle
                                        name="retirement_reminder_notify_approvers"
                                        checked={retirementReminders.notifyApprovers}
                                        label={t('settings.fields.retirement_reminder_notify_approvers')}
                                        hint={t('settings.fields.retirement_reminder_notify_approvers_hint')}
                                    />

                                    <div className="lg:col-span-2">
                                        <label className="sgh-form-label mb-2 block">{t('settings.fields.retirement_reminder_notify_role_ids')}</label>
                                        <div className="flex flex-wrap gap-4">
                                            {roles.map((role) => (
                                                <div key={role.value} className="flex items-center gap-2">
                                                    <input
                                                        type="checkbox"
                                                        id={`retirement_reminder_role_${role.value}`}
                                                        name="retirement_reminder_notify_role_ids[]"
                                                        value={role.value}
                                                        defaultChecked={retirementReminders.notifyRoleIds.includes(Number(role.value))}
                                                    />
                                                    <label htmlFor={`retirement_reminder_role_${role.value}`} className="sgh-form-label mb-0 text-sm">
                                                        {role.label}
                                                    </label>
                                                </div>
                                            ))}
                                        </div>
                                        <Hint>{t('settings.fields.retirement_reminder_notify_role_ids_hint')}</Hint>
                                        <FieldError message={errors.retirement_reminder_notify_role_ids} />
                                    </div>
                                </div>
                            </Card>

                            <Card title={t('settings.sso_card')}>
                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                    <div>
                                        <label className="sgh-form-label mb-2 block" htmlFor="sso_default_branch_id">
                                            {t('settings.fields.sso_default_branch')}
                                        </label>
                                        <OptionSelect
                                            name="sso_default_branch_id"
                                            value={ssoDefaultBranchId}
                                            empty={t('settings.fields.no_default_branch')}
                                            options={branches}
                                            invalid={Boolean(errors.sso_default_branch_id)}
                                        />
                                        <Hint>{t('settings.fields.sso_default_branch_hint')}</Hint>
                                        <FieldError message={errors.sso_default_branch_id} />
                                    </div>
                                    <div>
                                        <label className="sgh-form-label mb-2 block" htmlFor="sso_staff_role_name">
                                            {t('settings.fields.sso_staff_role_name')}
                                        </label>
                                        <input
                                            type="text"
                                            id="sso_staff_role_name"
                                            name="sso_staff_role_name"
                                            className="sgh-input w-full"
                                            defaultValue={ssoStaffRoleName ?? ''}
                                            placeholder={t('settings.fields.sso_staff_role_name_placeholder')}
                                            aria-invalid={errors.sso_staff_role_name ? true : false}
                                        />
                                        <Hint>{t('settings.fields.sso_staff_role_name_hint')}</Hint>
                                        <FieldError message={errors.sso_staff_role_name} />
                                    </div>
                                </div>
                            </Card>

                            <Card title={t('eazi_hr.settings.card')}>
                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                    <div>
                                        <Toggle
                                            name="eazi_hr_staff_sync"
                                            checked={eaziHrStaffSync}
                                            label={t('eazi_hr.settings.staff_sync')}
                                            hint={t('eazi_hr.settings.staff_sync_hint')}
                                        />
                                        {!eaziHrConfigured && <p className="mt-2 text-sm text-destructive">{t('eazi_hr.settings.not_configured')}</p>}
                                        {eaziHrLinkedStaff > 0 && <Hint>{t('eazi_hr.settings.linked_staff', { count: eaziHrLinkedStaff })}</Hint>}
                                    </div>
                                    <div>
                                        <p className="text-sm text-muted-foreground">{t('eazi_hr.settings.state_label')}</p>
                                        <p className="mt-1 text-sm font-medium text-mono">{t(`eazi_hr.states.${eaziHrState}.label`)}</p>
                                        <Hint>{t(`eazi_hr.states.${eaziHrState}.hint`)}</Hint>
                                        {eaziHrState !== 'off' && eaziHrUnlinkedStaff > 0 && (
                                            <Hint>{t('eazi_hr.settings.unlinked_staff', { count: eaziHrUnlinkedStaff })}</Hint>
                                        )}
                                    </div>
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

function Hint({ children }: { children: ReactNode }) {
    return <div className="mt-1 text-xs text-muted-foreground">{children}</div>;
}

function FieldError({ message }: { message?: string }) {
    return message ? <p className="mt-1 text-sm text-destructive">{message}</p> : null;
}

/**
 * A yes/no setting: the checkbox, with its label and hint beside it. A hidden "0" goes first, so an unticked box is
 * sent as off.
 */
function Toggle({ name, checked, label, hint }: { name: string; checked: boolean; label: string; hint: string }) {
    return (
        <div className="flex items-start gap-3">
            <input type="hidden" name={name} value="0" />
            <input type="checkbox" id={name} name={name} value="1" className="mt-1" defaultChecked={checked} />
            <div>
                <label className="sgh-form-label mb-0" htmlFor={name}>
                    {label}
                </label>
                <p className="mt-1 text-xs text-muted-foreground">{hint}</p>
            </div>
        </div>
    );
}

/**
 * The browser's own select over a list of records, with a "none" choice first, as the Blade page drew it.
 */
function OptionSelect({ name, value, empty, options, invalid }: { name: string; value: number | null; empty: string; options: OptionData[]; invalid: boolean }) {
    return (
        <select id={name} name={name} className="sgh-select w-full" defaultValue={value === null ? '' : String(value)} aria-invalid={invalid}>
            <option value="">{empty}</option>
            {options.map((option) => (
                <option key={option.value} value={option.value}>
                    {option.label}
                </option>
            ))}
        </select>
    );
}
