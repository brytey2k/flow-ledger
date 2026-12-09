import { Form, Head, Link } from '@inertiajs/react';
import { IconArrowLeft, IconFileArrowRight, IconUpload } from '@tabler/icons-react';
import { Card } from '@/components/ui/Card';
import { Field } from '@/components/ui/Field';
import { Input } from '@/components/ui/Input';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/staff';
import { store, template } from '@/routes/staff/import';
import type { StaffImportProps } from '@/generated/data';

export default function Import({ importErrors }: StaffImportProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('staff.import_title')} />
            <PageHeader
                title={t('staff.import_title')}
                subtitle={t('staff.import_subtitle')}
                actions={
                    <>
                        <a className="sgh-btn sgh-btn-outline" href={template.url()}>
                            <IconFileArrowRight aria-hidden />
                            {t('staff.buttons.download_template')}
                        </a>
                        <Link className="sgh-btn sgh-btn-light" href={index()}>
                            <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                            {t('staff.back')}
                        </Link>
                    </>
                }
            />
            <PageBody>
                <Card title={t('staff.sample_card')}>
                    <p className="text-sm text-secondary-foreground">{t('staff.import_notes')}</p>
                </Card>
                <Card title={t('staff.import_card')}>
                    {importErrors.length > 0 && (
                        <details className="mb-6 rounded-lg border border-warning/30 bg-warning/5 p-4">
                            <summary className="cursor-pointer text-sm font-medium text-warning">{t('staff.import_errors.title', { count: importErrors.length })}</summary>
                            <ul className="mt-3 list-disc space-y-1 ps-5 text-sm text-warning">
                                {importErrors.map((error, position) => (
                                    <li key={position}>{error}</li>
                                ))}
                            </ul>
                        </details>
                    )}
                    <Form action={store()} className="grid gap-7" disableWhileProcessing resetOnSuccess>
                        {({ errors, processing }) => (
                            <>
                                <div className="grid grid-cols-1 gap-5">
                                    <Field className="col-span-1" label={t('staff.fields.file')} hint={t('staff.fields.file_hint')} error={errors.file} required>
                                        <Input id="file" name="file" type="file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required />
                                    </Field>
                                </div>
                                <div className="mt-2 flex items-center justify-start gap-2.5 pt-5">
                                    <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                        <IconUpload aria-hidden />
                                        {t('staff.buttons.import')}
                                    </button>
                                    <Link className="sgh-btn sgh-btn-light" href={index()}>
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
