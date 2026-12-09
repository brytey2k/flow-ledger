import { Form, Head, Link, usePage } from '@inertiajs/react';
import { IconArrowLeft, IconFileArrowRight, IconUpload } from '@tabler/icons-react';
import { Card } from '@/components/ui/Card';
import { Field } from '@/components/ui/Field';
import { Input } from '@/components/ui/Input';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';

type Route = { url: string; method: 'get' };

/**
 * The bulk import page the Departments, Positions and Cost Codes lists share: the template to download, what the file
 * should hold, and the upload form. Every line comes from the module's own lang group (`<group>.import_title`,
 * `<group>.fields.file`, ...), so the pages differ only in their routes and the files they take.
 */
export function ImportPage({
    group,
    templateUrl,
    backHref,
    action,
    accept,
}: {
    /** The lang group holding the page's lines: `departments`, `positions`, `cost_codes`. */
    group: string;
    /** The sample file's download: a plain link, not an Inertia visit. */
    templateUrl: string;
    backHref: Route;
    action: { url: string; method: 'post' };
    /** The file types the picker offers. */
    accept: string;
}) {
    const { t } = useTranslation();
    const messages = Object.values((usePage().props.errors ?? {}) as Record<string, string>);

    return (
        <>
            <Head title={t(`${group}.import_title`)} />
            <PageHeader
                title={t(`${group}.import_title`)}
                subtitle={t(`${group}.import_subtitle`)}
                actions={
                    <>
                        <a className="sgh-btn sgh-btn-outline" href={templateUrl}>
                            <IconFileArrowRight aria-hidden />
                            {t(`${group}.buttons.download_sample`)}
                        </a>
                        <Link className="sgh-btn sgh-btn-light" href={backHref}>
                            <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                            {t(`${group}.back`)}
                        </Link>
                    </>
                }
            />
            <PageBody>
                <Card title={t(`${group}.sample_card`)}>
                    <p className="text-sm text-secondary-foreground">{t(`${group}.import_notes`)}</p>
                </Card>

                <Card title={t(`${group}.import_card`)}>
                    {messages.length > 0 && (
                        <div className="mb-6 rounded-lg border border-destructive/20 bg-destructive/5 p-4">
                            <h4 className="mb-2 text-sm font-medium text-destructive">{t('common.fix_errors')}</h4>
                            <ul className="list-disc space-y-1 ps-5 text-sm text-destructive">
                                {messages.map((message, index) => (
                                    <li key={index}>{message}</li>
                                ))}
                            </ul>
                        </div>
                    )}
                    <Form action={action} className="grid gap-7" disableWhileProcessing>
                        {({ errors, processing }) => (
                            <>
                                <div className="grid grid-cols-1 gap-5">
                                    <Field className="col-span-1" label={t(`${group}.fields.file`)} hint={t(`${group}.fields.file_hint`)} error={errors.file} required>
                                        <Input id="file" name="file" type="file" accept={accept} required />
                                    </Field>
                                </div>
                                <div className="mt-2 flex items-center justify-start gap-2.5 pt-5">
                                    <button type="submit" className="sgh-btn sgh-btn-primary" disabled={processing}>
                                        <IconUpload aria-hidden />
                                        {t(`${group}.buttons.import`)}
                                    </button>
                                    <Link className="sgh-btn sgh-btn-light" href={backHref}>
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
