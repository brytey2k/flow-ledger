import { Form, Head, Link } from '@inertiajs/react';
import { IconCheckFilled } from '@tabler/icons-react';
import type { ReactNode, TextareaHTMLAttributes } from 'react';
import { BackLink } from '@/components/ui/BackLink';
import { Card } from '@/components/ui/Card';
import { Field } from '@/components/ui/Field';
import { Input } from '@/components/ui/Input';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { index, store } from '@/routes/cashbook';
import type { CashbookCreateProps } from '@/generated/data';

/** The notes box, styled as an input as the Blade form had it. */
function NotesTextarea({ invalid, ...props }: { invalid?: boolean } & TextareaHTMLAttributes<HTMLTextAreaElement>) {
    return <textarea className="sgh-input w-full" aria-invalid={invalid || undefined} {...props} />;
}

export default function Create({ branch, currency, today }: CashbookCreateProps) {
    const { t } = useTranslation();
    const optional = (label: string): ReactNode => (
        <>
            {label} <span className="text-xs text-muted-foreground">({t('common.optional')})</span>
        </>
    );

    return (
        <>
            <Head title={t('cashbook.create.title', { branch: branch.name })} />
            <PageHeader
                title={t('cashbook.create.title', { branch: branch.name })}
                subtitle={t('cashbook.create.subtitle')}
                actions={<BackLink href={index(branch)} label={t('cashbook.create.back')} />}
            />
            <PageBody>
                <Card title={t('cashbook.create.card')}>
                    <Form action={store(branch)} className="grid gap-7" disableWhileProcessing>
                        {({ errors, processing }) => (
                            <>
                                <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                                    <Field label={t('cashbook.fields.amount', { symbol: currency.symbol })} error={errors.amount} required>
                                        <Input id="amount" name="amount" type="number" step="0.01" min="0.01" placeholder="0.00" required />
                                    </Field>
                                    <Field label={t('common.columns.date')} error={errors.entry_date} required>
                                        <Input id="entry_date" name="entry_date" type="date" defaultValue={today} max={today} required />
                                    </Field>
                                    <Field label={optional(t('cashbook.fields.reference'))} error={errors.reference}>
                                        <Input id="reference" name="reference" type="text" placeholder={t('cashbook.fields.reference_placeholder')} maxLength={100} />
                                    </Field>
                                </div>

                                <Field label={optional(t('common.notes'))} error={errors.notes}>
                                    <NotesTextarea id="notes" name="notes" rows={3} placeholder={t('cashbook.fields.notes_placeholder')} maxLength={5000} />
                                </Field>

                                <div className="mt-2 flex items-center justify-start gap-2.5 pt-5">
                                    <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                        <IconCheckFilled aria-hidden />
                                        {t('cashbook.create.save')}
                                    </button>
                                    <Link className="sgh-btn sgh-btn-light" href={index(branch)}>
                                        {t('common.cancel')}
                                    </Link>
                                </div>
                            </>
                        )}
                    </Form>
                </Card>
            </PageBody>
        </>
    );
}
