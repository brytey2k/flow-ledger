import { Form, Link } from '@inertiajs/react';
import type { ReactNode, SelectHTMLAttributes } from 'react';
import { Card } from '@/components/ui/Card';
import { Field } from '@/components/ui/Field';
import { Input } from '@/components/ui/Input';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/branches';
import type { BranchFormOptions, OptionData } from '@/generated/data';

/** What the form starts with: blank for a new branch, the branch's own values when changing one. */
export interface BranchFormValues {
    name: string;
    code: string | null;
    levelId: number | null;
    currencyId: number | null;
    parentId: number | null;
}

/**
 * The branch form, for adding one or changing one. With `currencyLocked` the currency shows but cannot change: the
 * branch already keeps a cashbook in it, and a hidden field sends the current one.
 */
export function BranchForm({
    action,
    values,
    options,
    currencyLocked = false,
    submitLabel,
    submitIcon,
    extraActions,
}: {
    action: { url: string; method: 'post' | 'put' };
    values: BranchFormValues;
    options: BranchFormOptions;
    currencyLocked?: boolean;
    submitLabel: string;
    submitIcon: ReactNode;
    /** Shown at the far end of the button row: deleting. */
    extraActions?: ReactNode;
}) {
    const { t } = useTranslation();
    const selected = (id: number | null): string => (id === null ? '' : String(id));

    return (
        <Card title={t('branches.details_card')}>
            <Form action={action} className="grid gap-7" disableWhileProcessing>
                {({ errors, processing }) => (
                    <>
                        <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                            <Field className="col-span-1 lg:col-span-2" label={t('branches.fields.name')} hint={t('branches.fields.name_hint')} error={errors.name} required>
                                <Input id="name" name="name" type="text" defaultValue={values.name} placeholder={t('branches.fields.name_placeholder')} required />
                            </Field>
                            <Field className="col-span-1 lg:col-span-1" label={t('branches.fields.code')} hint={t('branches.fields.code_hint')} error={errors.code}>
                                <Input id="code" name="code" type="text" defaultValue={values.code ?? ''} placeholder={t('branches.fields.code_placeholder')} />
                            </Field>
                            <Field className="col-span-1 lg:col-span-1" label={t('branches.fields.level')} hint={t('branches.fields.level_hint')} error={errors.level_id} required>
                                <BranchSelect id="level_id" name="level_id" defaultValue={selected(values.levelId)} placeholder={t('branches.fields.select_level')} options={options.levels} required />
                            </Field>
                            <Field
                                className="col-span-1 lg:col-span-1"
                                label={t('branches.fields.currency')}
                                hint={currencyLocked ? t('branches.fields.currency_locked_hint') : t('branches.fields.currency_hint')}
                                error={errors.currency_id}
                                required
                            >
                                <BranchSelect
                                    id="currency_id"
                                    name="currency_id"
                                    defaultValue={selected(values.currencyId)}
                                    placeholder={t('branches.fields.select_currency')}
                                    options={options.currencies}
                                    disabled={currencyLocked}
                                    required
                                />
                            </Field>
                            {currencyLocked && <input type="hidden" name="currency_id" value={selected(values.currencyId)} />}
                            <Field className="col-span-1 lg:col-span-1" label={t('branches.fields.parent')} hint={t('branches.fields.parent_hint')} error={errors.parent_id}>
                                <BranchSelect id="parent_id" name="parent_id" defaultValue={selected(values.parentId)} placeholder={t('branches.fields.none_root')} options={options.parents} />
                            </Field>
                        </div>
                        <div className={extraActions === undefined ? 'mt-2 flex items-center justify-start gap-2.5 pt-5' : 'mt-2 flex items-center justify-between pt-5'}>
                            <div className="flex items-center gap-2.5">
                                <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                    {submitIcon}
                                    {submitLabel}
                                </button>
                                <Link className="sgh-btn sgh-btn-light" href={index()}>
                                    {t('common.cancel')}
                                </Link>
                            </div>
                            {extraActions}
                        </div>
                    </>
                )}
            </Form>
        </Card>
    );
}

/**
 * The branch form's selects, which the Blade form drew with the input's `sgh-input` look rather than `sgh-select`.
 */
function BranchSelect({
    invalid,
    placeholder,
    options,
    ...props
}: { invalid?: boolean; placeholder: string; options: OptionData[] } & Omit<SelectHTMLAttributes<HTMLSelectElement>, 'children' | 'className'>) {
    return (
        <select className="sgh-input w-full" aria-invalid={invalid || undefined} {...props}>
            <option value="">{placeholder}</option>
            {options.map((option) => (
                <option key={option.value} value={option.value}>
                    {option.label}
                </option>
            ))}
        </select>
    );
}
