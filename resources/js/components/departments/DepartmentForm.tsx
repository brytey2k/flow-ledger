import { Form, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Card } from '@/components/ui/Card';
import { Field } from '@/components/ui/Field';
import { Input } from '@/components/ui/Input';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/departments';

/**
 * The department form, for adding one or changing one.
 */
export function DepartmentForm({
    action,
    name,
    submitLabel,
    submitIcon,
    extraActions,
}: {
    action: { url: string; method: 'post' | 'put' };
    name: string;
    submitLabel: string;
    submitIcon: ReactNode;
    /** Shown at the far end of the button row: deleting. */
    extraActions?: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <Card title={t('departments.details_card')}>
            <Form action={action} className="grid gap-7" disableWhileProcessing>
                {({ errors, processing }) => (
                    <>
                        <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                            <Field className="col-span-1 lg:col-span-1" label={t('departments.fields.name')} hint={t('departments.fields.name_hint')} error={errors.name} required>
                                <Input id="name" name="name" type="text" defaultValue={name} placeholder={t('departments.placeholders.name')} required />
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
