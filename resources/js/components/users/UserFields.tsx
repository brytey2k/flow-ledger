import { Field } from '@/components/ui/Field';
import { Input } from '@/components/ui/Input';
import { useTranslation } from '@/lib/i18n';
import type { OptionData } from '@/generated/data';

type Errors = Partial<Record<string, string>>;

/**
 * The first name, last name and email fields of the user forms.
 */
export function UserIdentityFields({
    errors,
    firstName = '',
    lastName = '',
    email = '',
    emailPlaceholder = true,
}: {
    errors: Errors;
    firstName?: string;
    lastName?: string;
    email?: string;
    /** The edit form leaves the email example out. */
    emailPlaceholder?: boolean;
}) {
    const { t } = useTranslation();

    return (
        <>
            <Field label={t('users.fields.first_name')} error={errors.first_name} required>
                <Input id="first_name" name="first_name" type="text" defaultValue={firstName} placeholder={t('users.placeholders.first_name')} required />
            </Field>
            <Field label={t('users.fields.last_name')} error={errors.last_name} required>
                <Input id="last_name" name="last_name" type="text" defaultValue={lastName} placeholder={t('users.placeholders.last_name')} required />
            </Field>
            <Field label={t('users.fields.email')} error={errors.email} required>
                <Input
                    id="email"
                    name="email"
                    type="email"
                    defaultValue={email}
                    placeholder={emailPlaceholder ? t('users.placeholders.email') : undefined}
                    required
                />
            </Field>
        </>
    );
}

/**
 * The roles of the user forms: a checkbox for each role the acting user may give, submitted as `roles[]`.
 */
export function UserRoleCheckboxes({ roles, checkedIds, error }: { roles: OptionData[]; checkedIds: number[]; error?: string }) {
    const { t } = useTranslation();

    return (
        <div className="col-span-1 lg:col-span-2">
            <label className="sgh-form-label mb-2 block">{t('users.fields.roles')}</label>
            <div className="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                {roles.length === 0 ? (
                    <p className="col-span-full text-sm text-muted-foreground">{t('users.fields.no_roles')}</p>
                ) : (
                    roles.map((role) => (
                        <div key={role.value} className="flex items-start gap-2">
                            <input
                                type="checkbox"
                                id={`role-${role.value}`}
                                name="roles[]"
                                value={role.value}
                                defaultChecked={checkedIds.includes(Number(role.value))}
                                className="mt-1"
                            />
                            <label htmlFor={`role-${role.value}`} className="cursor-pointer text-sm">
                                {role.label}
                            </label>
                        </div>
                    ))
                )}
            </div>
            {error && <p className="mt-1 text-sm text-destructive">{error}</p>}
        </div>
    );
}
