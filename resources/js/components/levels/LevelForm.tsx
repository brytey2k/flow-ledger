import { Form, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Card } from '@/components/ui/Card';
import { Field } from '@/components/ui/Field';
import { Input } from '@/components/ui/Input';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/levels';

/**
 * The level form, for adding one or changing one.
 */
export function LevelForm({
    action,
    name,
    position,
    submitLabel,
    submitIcon,
    extraActions,
}: {
    action: { url: string; method: 'post' | 'put' };
    name: string;
    position: number;
    submitLabel: string;
    submitIcon: ReactNode;
    /** Shown at the far end of the button row: deleting. */
    extraActions?: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <Card title={t('levels.details_card')}>
            <Form action={action} className="grid gap-7" disableWhileProcessing>
                {({ errors, processing }) => (
                    <>
                        <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                            <Field label={t('levels.fields.name')} hint={t('levels.fields.name_hint')} error={errors.name} required>
                                <Input id="name" name="name" defaultValue={name} placeholder={t('levels.placeholders.name')} required />
                            </Field>
                            <Field label={t('levels.fields.position')} hint={t('levels.fields.position_hint')} error={errors.position} required>
                                <Input id="position" name="position" type="number" min={1} defaultValue={position} placeholder={t('levels.placeholders.position')} required />
                            </Field>
                        </div>
                        <div className="mt-2 flex items-center justify-between pt-5">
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
