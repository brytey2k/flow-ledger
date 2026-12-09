import { Form, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Card } from '@/components/ui/Card';
import { Field } from '@/components/ui/Field';
import { UserIdentityFields, UserRoleCheckboxes } from '@/components/users/UserFields';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/users';
import type { UserFormOptions } from '@/generated/data';

/**
 * The form for adding a user, or for inviting one where the IdP holds the users' identities.
 */
export function UserCreateForm({
    action,
    options,
    invite = false,
    submitLabel,
    submitIcon,
}: {
    action: { url: string; method: 'post' };
    options: UserFormOptions;
    /** The invite form: the operational branch takes the whole row. */
    invite?: boolean;
    submitLabel: string;
    submitIcon: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <Card title={t('users.details_card')}>
            <Form action={action} className="grid gap-7" disableWhileProcessing>
                {({ errors, processing }) => (
                    <>
                        <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                            <UserIdentityFields errors={errors} />

                            <Field label={t('users.fields.branch')} error={errors.branch_id} required>
                                <select id="branch_id" name="branch_id" className="sgh-select w-full" defaultValue="" required>
                                    <option value="">{t('users.fields.select_branch')}</option>
                                    {options.branches.map((branch) => (
                                        <option key={branch.value} value={branch.value}>
                                            {branch.label}
                                        </option>
                                    ))}
                                </select>
                            </Field>

                            <Field label={t('users.fields.operational_branch')} error={errors.operational_branch_id} className={invite ? 'lg:col-span-2' : undefined}>
                                <select id="operational_branch_id" name="operational_branch_id" className="sgh-select w-full" defaultValue="">
                                    <option value="">{t('users.fields.select_operational_branch')}</option>
                                    {options.branches.map((branch) => (
                                        <option key={branch.value} value={branch.value}>
                                            {branch.label}
                                        </option>
                                    ))}
                                </select>
                            </Field>

                            <UserRoleCheckboxes roles={options.roles} checkedIds={[]} error={errors.roles} />
                        </div>

                        <div className="text-sm text-muted-foreground">{t('users.invite_notice')}</div>

                        <div className="mt-2 flex items-center justify-start gap-2.5 pt-5">
                            <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                {submitIcon}
                                {submitLabel}
                            </button>
                            <Link className="sgh-btn sgh-btn-light" href={index()}>
                                {t('common.cancel')}
                            </Link>
                        </div>
                    </>
                )}
            </Form>
        </Card>
    );
}
