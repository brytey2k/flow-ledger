import { Form, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Card } from '@/components/ui/Card';
import { Field } from '@/components/ui/Field';
import { Input, NativeSelect } from '@/components/ui/Input';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/cost-codes';
import type { OptionData } from '@/generated/data';

/**
 * The cost code form, for adding one or changing one.
 */
export function CostCodeForm({
    action,
    code,
    name,
    departmentId,
    departments,
    submitLabel,
    submitIcon,
    extraActions,
}: {
    action: { url: string; method: 'post' | 'put' };
    code: string;
    name: string;
    departmentId: number | null;
    departments: OptionData[];
    submitLabel: string;
    submitIcon: ReactNode;
    /** Shown at the far end of the button row: deleting. */
    extraActions?: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <Card title={t('cost_codes.details_card')}>
            <Form action={action} className="grid gap-7" disableWhileProcessing>
                {({ errors, processing }) => (
                    <>
                        <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                            <Field className="col-span-1" label={t('cost_codes.fields.code')} hint={t('cost_codes.fields.code_hint')} error={errors.code} required>
                                <Input id="code" name="code" type="text" defaultValue={code} placeholder={t('cost_codes.fields.code_placeholder')} required />
                            </Field>
                            <Field className="col-span-1" label={t('cost_codes.fields.name')} hint={t('cost_codes.fields.name_hint')} error={errors.name} required>
                                <Input id="name" name="name" type="text" defaultValue={name} placeholder={t('cost_codes.fields.name_placeholder')} required />
                            </Field>
                            <Field className="col-span-1" label={t('cost_codes.fields.department')} error={errors.department_id} required>
                                <NativeSelect
                                    id="department_id"
                                    name="department_id"
                                    defaultValue={departmentId === null ? '' : String(departmentId)}
                                    options={[{ value: '', label: t('cost_codes.fields.select_department') }, ...departments]}
                                    required
                                />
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
