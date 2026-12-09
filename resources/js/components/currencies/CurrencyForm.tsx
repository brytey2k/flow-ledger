import { Form, Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { Card } from '@/components/ui/Card';
import { Field } from '@/components/ui/Field';
import { Input } from '@/components/ui/Input';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/currencies';

/**
 * The currency form, for adding one or changing one.
 */
export function CurrencyForm({
    action,
    name,
    shortName,
    symbol,
    submitLabel,
    submitIcon,
}: {
    action: { url: string; method: 'post' | 'put' };
    name: string;
    shortName: string;
    symbol: string;
    submitLabel: string;
    submitIcon: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <Card title={t('currencies.details_card')}>
            <Form action={action} className="grid gap-7" disableWhileProcessing>
                {({ errors, processing }) => (
                    <>
                        <div className="grid grid-cols-1 gap-5">
                            <Field label={t('currencies.fields.name')} hint={t('currencies.fields.name_hint')} error={errors.name} required>
                                <Input id="name" name="name" type="text" defaultValue={name} placeholder={t('currencies.fields.name_placeholder')} required />
                            </Field>
                            <Field label={t('currencies.fields.code')} hint={t('currencies.fields.code_hint')} error={errors.short_name} required>
                                <Input
                                    id="short_name"
                                    name="short_name"
                                    type="text"
                                    defaultValue={shortName}
                                    placeholder={t('currencies.fields.code_placeholder')}
                                    maxLength={10}
                                    required
                                />
                            </Field>
                            <Field label={t('currencies.fields.symbol')} hint={t('currencies.fields.symbol_hint')} error={errors.symbol} required>
                                <Input
                                    id="symbol"
                                    name="symbol"
                                    type="text"
                                    defaultValue={symbol}
                                    placeholder={t('currencies.fields.symbol_placeholder')}
                                    maxLength={10}
                                    required
                                />
                            </Field>
                        </div>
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
