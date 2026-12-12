import { Form, Link } from '@inertiajs/react';
import { IconInfoSquareRoundedFilled, IconUserCircle } from '@tabler/icons-react';
import { type ReactNode, useState } from 'react';
import { Field } from '@/components/ui/Field';
import { Input, NativeSelect } from '@/components/ui/Input';
import { PhoneInput } from '@/components/ui/PhoneInput';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/staff';
import type { OptionData, StaffData, StaffFormOptionsData } from '@/generated/data';

type Errors = Partial<Record<string, string>>;

/**
 * The staff form, for adding a staff member or changing one. Below the details it offers a login: a new account or
 * an existing one to link. Its fields are only sent while the login box is ticked, so a staff member can be saved
 * without one.
 */
export function StaffForm({
    action,
    staff,
    options,
    submitLabel,
    submitIcon,
    extraActions,
}: {
    action: { url: string; method: 'post' | 'put' };
    /** The staff member being changed; null when adding one. */
    staff: StaffData | null;
    options: StaffFormOptionsData;
    submitLabel: string;
    submitIcon: ReactNode;
    /** Shown at the far end of the button row: deleting. */
    extraActions?: ReactNode;
}) {
    const { t } = useTranslation();
    const withPlaceholder = (placeholder: string, list: OptionData[]): OptionData[] => [{ value: '', label: placeholder }, ...list];
    /** eazi-hr owns a linked staff member's details: they are shown but not sent, and the server keeps them. */
    const managed = staff?.managedInEaziHr ?? false;

    return (
        <div className="sgh-container-fixed">
            <Form action={action} className="grid gap-5 lg:gap-7.5" disableWhileProcessing>
                {({ errors, processing }) => (
                    <>
                        <div className="sgh-card">
                            <div className="sgh-card-header">
                                <h3 className="sgh-card-title">{t('staff.details_card')}</h3>
                                {managed && (
                                    <span className="sgh-badge sgh-badge-info sgh-badge-outline text-xs">{t('staff.managed_in_eazi_hr')}</span>
                                )}
                            </div>
                            <div className="sgh-card-content">
                                {managed && (
                                    <div className="sgh-alert sgh-alert-light sgh-alert-info mb-5">
                                        <span className="sgh-alert-icon">
                                            <IconInfoSquareRoundedFilled className="text-xl" aria-hidden />
                                        </span>
                                        <div className="sgh-alert-content">
                                            <div className="sgh-alert-description">{t('staff.managed_in_eazi_hr_hint')}</div>
                                        </div>
                                    </div>
                                )}
                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                    <Field className="col-span-1" label={t('staff.fields.first_name')} error={errors.first_name} required>
                                        <Input id="first_name" name="first_name" defaultValue={staff?.firstName ?? ''} placeholder={t('staff.placeholders.first_name')} required disabled={managed} />
                                    </Field>
                                    <Field className="col-span-1" label={t('staff.fields.last_name')} error={errors.last_name} required>
                                        <Input id="last_name" name="last_name" defaultValue={staff?.lastName ?? ''} placeholder={t('staff.placeholders.last_name')} required disabled={managed} />
                                    </Field>
                                    <Field className="col-span-1" label={t('staff.fields.email')} error={errors.email}>
                                        <Input id="email" name="email" type="email" defaultValue={staff?.email ?? ''} placeholder={t('staff.placeholders.email')} disabled={managed} />
                                    </Field>
                                    <div className="col-span-1">
                                        <PhoneInput
                                            name="phone"
                                            label={t('staff.fields.phone')}
                                            defaultCountry={staff?.phoneCountry ?? 'GH'}
                                            defaultNumber={staff?.phoneNumber ?? ''}
                                            errors={errors}
                                            disabled={managed}
                                        />
                                    </div>
                                    <Field className="col-span-1" label={t('staff.fields.department')} error={errors.department_id} required>
                                        <NativeSelect
                                            id="department_id"
                                            name="department_id"
                                            defaultValue={staff ? String(staff.departmentId) : ''}
                                            options={withPlaceholder(t('staff.fields.select_department'), options.departments)}
                                            required
                                            disabled={managed}
                                        />
                                    </Field>
                                    <Field className="col-span-1" label={t('staff.fields.position')} error={errors.position_id} required>
                                        <NativeSelect
                                            id="position_id"
                                            name="position_id"
                                            defaultValue={staff ? String(staff.positionId) : ''}
                                            options={withPlaceholder(t('staff.fields.select_position'), options.positions)}
                                            required
                                            disabled={managed}
                                        />
                                    </Field>
                                    <Field className="col-span-1" label={t('staff.fields.branch')} error={errors.branch_id}>
                                        <NativeSelect
                                            id="branch_id"
                                            name="branch_id"
                                            defaultValue={staff?.branchId != null ? String(staff.branchId) : ''}
                                            options={withPlaceholder(t('staff.fields.select_branch'), options.branches)}
                                            disabled={managed}
                                        />
                                    </Field>
                                    <Field className="col-span-1" label={t('staff.fields.status')} error={errors.status}>
                                        <NativeSelect id="status" name="status" defaultValue={staff?.status ?? 'active'} options={options.statuses} disabled={managed} />
                                    </Field>
                                </div>
                            </div>
                        </div>

                        <div className="sgh-card">
                            <div className="sgh-card-header">
                                <h3 className="sgh-card-title">{t('staff.fields.login_access_card')}</h3>
                            </div>
                            {staff === null ? (
                                <div className="sgh-card-content grid gap-5">
                                    <LoginAccess
                                        toggleId="create_user_toggle"
                                        toggleLabel={t('staff.fields.create_user_toggle')}
                                        hint={<p className="-mt-3 text-sm text-muted-foreground">{t('staff.fields.create_user_hint')}</p>}
                                        fieldsId="create_user_fields"
                                        fieldsClassName="mt-2 grid gap-5 border-t border-border pt-2"
                                        defaultUserEmail=""
                                        userEmailPlaceholder={t('staff.placeholders.email')}
                                        options={options}
                                        errors={errors}
                                    />
                                </div>
                            ) : (
                                <div className="sgh-card-content">
                                    {staff.user !== null ? (
                                        <>
                                            <div className="flex items-center gap-3 rounded-lg border border-border bg-muted/50 p-4">
                                                <IconUserCircle className="text-2xl text-muted-foreground" aria-hidden />
                                                <div>
                                                    <p className="text-sm font-medium text-mono">{staff.user.name}</p>
                                                    <p className="text-xs text-muted-foreground">{staff.user.email}</p>
                                                </div>
                                                <span className="sgh-badge sgh-badge-success sgh-badge-outline ml-auto text-xs">{t('staff.linked')}</span>
                                            </div>
                                            <p className="mt-2 text-xs text-muted-foreground">{t('staff.fields.linked_account_readonly')}</p>
                                        </>
                                    ) : (
                                        <div>
                                            <LoginAccess
                                                toggleId="assign_login_toggle"
                                                toggleLabel={t('staff.fields.assign_login_toggle')}
                                                hint={<p className="mt-1 text-sm text-muted-foreground">{t('staff.fields.assign_login_hint')}</p>}
                                                fieldsId="assign_login_fields"
                                                fieldsClassName="mt-5 grid gap-5 border-t border-border pt-5"
                                                defaultUserEmail={staff.email ?? ''}
                                                options={options}
                                                errors={errors}
                                            />
                                        </div>
                                    )}
                                </div>
                            )}
                        </div>

                        <div className={staff === null ? 'flex items-center justify-start gap-2.5 pb-5' : 'flex items-center justify-between pb-5'}>
                            {staff === null ? (
                                <FormButtons submitLabel={submitLabel} submitIcon={submitIcon} processing={processing} />
                            ) : (
                                <>
                                    <div className="flex items-center gap-2.5">
                                        <FormButtons submitLabel={submitLabel} submitIcon={submitIcon} processing={processing} />
                                    </div>
                                    {extraActions}
                                </>
                            )}
                        </div>
                    </>
                )}
            </Form>
        </div>
    );
}

function FormButtons({ submitLabel, submitIcon, processing }: { submitLabel: string; submitIcon: ReactNode; processing: boolean }) {
    const { t } = useTranslation();

    return (
        <>
            <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                {submitIcon}
                {submitLabel}
            </button>
            <Link className="sgh-btn sgh-btn-light" href={index()}>
                {t('common.cancel')}
            </Link>
        </>
    );
}

/**
 * The "grant login access" box and, while it is ticked, the choice between creating an account and linking one.
 * Hidden fields are disabled so they are not sent: an unticked box saves the staff member without a login.
 */
function LoginAccess({
    toggleId,
    toggleLabel,
    hint,
    fieldsId,
    fieldsClassName,
    defaultUserEmail,
    userEmailPlaceholder,
    options,
    errors,
}: {
    toggleId: string;
    toggleLabel: string;
    hint: ReactNode;
    fieldsId: string;
    fieldsClassName: string;
    defaultUserEmail: string;
    userEmailPlaceholder?: string;
    options: StaffFormOptionsData;
    errors: Errors;
}) {
    const { t } = useTranslation();
    const [enabled, setEnabled] = useState(false);
    const [userAction, setUserAction] = useState<'create' | 'link'>('create');
    const isLink = userAction === 'link';

    return (
        <>
            <label className="flex cursor-pointer items-center gap-3">
                <input type="checkbox" id={toggleId} className="sgh-checkbox" checked={enabled} onChange={(event) => setEnabled(event.target.checked)} />
                <span className="sgh-form-label mb-0">{toggleLabel}</span>
            </label>
            {hint}

            <div id={fieldsId} className={fieldsClassName} style={enabled ? undefined : { display: 'none' }}>
                <div className="flex gap-4">
                    <label className="flex cursor-pointer items-center gap-2">
                        <input
                            type="radio"
                            id="user_action_create"
                            name="user_action"
                            value="create"
                            className="sgh-radio"
                            checked={!isLink}
                            disabled={!enabled}
                            onChange={() => setUserAction('create')}
                        />
                        <span className="sgh-form-label mb-0">{t('staff.fields.user_action_create')}</span>
                    </label>
                    <label className="flex cursor-pointer items-center gap-2">
                        <input
                            type="radio"
                            id="user_action_link"
                            name="user_action"
                            value="link"
                            className="sgh-radio"
                            checked={isLink}
                            disabled={!enabled}
                            onChange={() => setUserAction('link')}
                        />
                        <span className="sgh-form-label mb-0">{t('staff.fields.user_action_link')}</span>
                    </label>
                </div>

                <div id="user_action_create_fields" className="grid grid-cols-1 gap-5 lg:grid-cols-2" style={isLink ? { display: 'none' } : undefined}>
                    <Field className="col-span-1" label={t('staff.fields.user_email')} error={errors.user_email} required>
                        <Input id="user_email" name="user_email" type="email" defaultValue={defaultUserEmail} placeholder={userEmailPlaceholder} disabled={!enabled || isLink} />
                    </Field>
                    <div className="col-span-1">
                        <label className="sgh-form-label mb-2 block" htmlFor="user_roles">
                            {t('staff.fields.user_roles')}
                        </label>
                        <select id="user_roles" name="user_roles[]" className="sgh-select w-full" multiple aria-invalid={errors.user_roles ? true : undefined} disabled={!enabled || isLink}>
                            {options.roles.map((role) => (
                                <option key={role.value} value={role.value}>
                                    {role.label}
                                </option>
                            ))}
                        </select>
                        {errors.user_roles && <p className="mt-1 text-sm text-destructive">{errors.user_roles}</p>}
                    </div>
                    <div className="col-span-1 lg:col-span-2">
                        <p className="text-sm text-muted-foreground">{t('users.invite_notice')}</p>
                    </div>
                </div>

                <div id="user_action_link_fields" style={isLink ? undefined : { display: 'none' }}>
                    <Field label={t('staff.fields.link_user')} error={errors.user_id} required>
                        <NativeSelect
                            id="user_id"
                            name="user_id"
                            defaultValue=""
                            options={[{ value: '', label: t('staff.fields.select_user') }, ...options.unlinkedUsers]}
                            disabled={!enabled || !isLink}
                        />
                    </Field>
                </div>
            </div>
        </>
    );
}
