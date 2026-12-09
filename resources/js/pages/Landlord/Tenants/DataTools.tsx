import { Head, Link, router, usePage } from '@inertiajs/react';
import { type FormEvent, useState } from 'react';
import { TenantAdminNav } from '@/components/landlord/TenantAdminNav';
import { BOLD_SLOT, BoldSlot } from '@/components/ui/BoldSlot';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { index as tenantsIndex } from '@/routes/landlord/tenants';
import { download, preview as previewRoute, run } from '@/routes/landlord/tenants/data-tools';
import type { DataToolData, DataToolPreviewData, TenantDataToolsProps } from '@/generated/data';

export default function DataTools({ tenant, confirmName, hasActiveRun, tools, preview, recentRuns }: TenantDataToolsProps) {
    const { t } = useTranslation();
    const { date, time, number } = useFormatters();
    /** The tool whose form was sent last: the validation errors that come back are its. */
    const [submittedTool, setSubmittedTool] = useState<string | null>(null);

    return (
        <>
            <Head title={t('landlord.data_tools.title', { tenant: tenant.id })} />
            <TenantAdminNav tenantId={tenant.id} current="data_tools" />
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5">
                    <div className="flex flex-col gap-2">
                        <h1 className="text-xl font-medium leading-none text-mono">{t('landlord.data_tools.title', { tenant: tenant.id })}</h1>
                        <p className="text-sm text-secondary-foreground">{t('landlord.data_tools.subtitle')}</p>
                    </div>
                    <Link href={tenantsIndex()} className="sgh-btn sgh-btn-light">
                        {t('landlord.data_tools.back')}
                    </Link>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="grid gap-5 lg:gap-7.5">
                    {hasActiveRun && <div className="rounded-lg border border-warning/30 bg-warning/10 p-4 text-sm text-warning">{t('landlord.data_tools.active_run')}</div>}

                    {tools.map((tool) => (
                        <DataToolCard
                            key={tool.value}
                            tenantId={tenant.id}
                            tool={tool}
                            confirmName={confirmName}
                            hasActiveRun={hasActiveRun}
                            preview={preview?.tool === tool.value ? preview : null}
                            showErrors={submittedTool === tool.value}
                            onSubmit={() => setSubmittedTool(tool.value)}
                        />
                    ))}

                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title">{t('landlord.data_tools.history')}</h3>
                            <p className="sgh-card-subtitle">{t('landlord.data_tools.history_subtitle')}</p>
                        </div>
                        <div className="sgh-card-content p-0">
                            {recentRuns.length === 0 ? (
                                <div className="p-8 text-center text-muted-foreground">{t('landlord.data_tools.no_runs')}</div>
                            ) : (
                                <div className="divide-y">
                                    {recentRuns.map((entry) => (
                                        <div key={entry.id} className="flex flex-col gap-1 p-4 text-sm">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <span className="font-medium">{entry.label}</span>
                                                <span
                                                    className={`sgh-badge ${entry.status === 'completed' ? 'sgh-badge-success' : entry.status === 'failed' ? 'sgh-badge-danger' : 'sgh-badge-warning'}`}
                                                >
                                                    {entry.statusLabel}
                                                </span>
                                            </div>
                                            <span className="text-2sm text-secondary-foreground">
                                                {entry.userEmail ?? t('landlord.data_tools.unknown_user')} &middot;{' '}
                                                {entry.createdAt ? `${date(entry.createdAt)} ${time(entry.createdAt)}` : ''}
                                            </span>
                                            {entry.result.length > 0 && <span className="text-2sm">{entry.result.map((row) => `${row.label}: ${number(row.count)}`).join(', ')}</span>}
                                            {entry.hasExport && (
                                                <a className="text-2sm text-primary underline" href={download.url({ tenant: tenant.id, auditLog: entry.id })}>
                                                    {t('landlord.data_tools.download')}
                                                </a>
                                            )}
                                            {entry.error && <span className="text-2sm text-danger">{entry.error}</span>}
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}

/**
 * One tool's card: its filters, the preview of what it would affect, the confirmation a destructive tool needs, and its
 * Preview and Run buttons. Preview sends the same form to the preview route; the server sends the counts back.
 */
function DataToolCard({
    tenantId,
    tool,
    confirmName,
    hasActiveRun,
    preview,
    showErrors,
    onSubmit,
}: {
    tenantId: string;
    tool: DataToolData;
    confirmName: string;
    hasActiveRun: boolean;
    preview: DataToolPreviewData | null;
    showErrors: boolean;
    onSubmit: () => void;
}) {
    const { t } = useTranslation();
    const { number } = useFormatters();
    const pageErrors = usePage().props.errors ?? {};
    const errors: Record<string, string> = showErrors ? pageErrors : {};
    const statusError = Object.entries(errors).find(([field]) => field === 'statuses' || field.startsWith('statuses.'))?.[1];
    const args = { tenant: tenantId, tool: tool.value };

    const [processing, setProcessing] = useState(false);

    /** Sends the form to the button's route: Preview's (the first button, so Enter previews) or Run's. */
    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const form = event.currentTarget;
        const previewing = (event.nativeEvent as SubmitEvent).submitter?.dataset.action === 'preview';

        onSubmit();
        router.post(previewing ? previewRoute.url(args) : run.url(args), new FormData(form), {
            preserveState: true,
            preserveScroll: true,
            // A run that went through starts the form afresh, as the page did; a preview or a refusal keeps what was entered.
            onSuccess: (page) => {
                if (!previewing && Object.keys(page.props.errors ?? {}).length === 0 && !(page.props.flash as { type: string }[]).some((flash) => flash.type === 'error')) {
                    form.reset();
                }
            },
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <div className="sgh-card">
            <div className="sgh-card-header">
                <h3 className={`sgh-card-title ${tool.destructive ? '' : 'text-mono'}`}>{tool.label}</h3>
                <p className="sgh-card-subtitle">{tool.description}</p>
            </div>
            <div className="sgh-card-content">
                <form method="post" action={run.url(args)} className="grid gap-4" onSubmit={submit}>
                    {tool.dateRange && (
                        <div className="flex flex-wrap gap-4">
                            <div className="flex flex-col gap-1.5">
                                <label className="text-sm font-medium" htmlFor={`from_${tool.value}`}>
                                    {t('landlord.data_tools.from')}
                                </label>
                                <input id={`from_${tool.value}`} name="from" type="date" className="sgh-input" aria-invalid={errors.from ? true : undefined} />
                                {errors.from && <p className="text-sm text-destructive">{errors.from}</p>}
                            </div>
                            <div className="flex flex-col gap-1.5">
                                <label className="text-sm font-medium" htmlFor={`to_${tool.value}`}>
                                    {t('landlord.data_tools.to')}
                                </label>
                                <input id={`to_${tool.value}`} name="to" type="date" className="sgh-input" aria-invalid={errors.to ? true : undefined} />
                                {errors.to && <p className="text-sm text-destructive">{errors.to}</p>}
                            </div>
                        </div>
                    )}

                    {tool.statuses.length > 0 && (
                        <div className="flex flex-col gap-1.5">
                            <span className="text-sm font-medium">{t('landlord.data_tools.statuses')}</span>
                            <div className="flex flex-wrap gap-4">
                                {tool.statuses.map((status) => (
                                    <label key={status.value} className="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="statuses[]" value={status.value} className="sgh-checkbox" />
                                        {status.label}
                                    </label>
                                ))}
                            </div>
                            {statusError && <p className="text-sm text-destructive">{statusError}</p>}
                        </div>
                    )}

                    {tool.keepDrafts && (
                        <label className="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="keep_drafts" value="1" className="sgh-checkbox" />
                            {t('landlord.data_tools.keep_drafts')}
                        </label>
                    )}

                    {preview && (
                        <div className="rounded-lg border border-border bg-secondary/50 p-4 text-sm">
                            <div className="mb-2 font-medium">{t('landlord.data_tools.would_affect')}</div>
                            {preview.counts.length > 0 ? (
                                preview.counts.map((row) => (
                                    <div key={row.label} className="flex justify-between gap-4">
                                        <span>{row.label}</span>
                                        <span className="font-medium">{number(row.count)}</span>
                                    </div>
                                ))
                            ) : (
                                <div className="text-muted-foreground">{t('landlord.data_tools.nothing')}</div>
                            )}
                        </div>
                    )}

                    {tool.destructive && (
                        <div className="grid gap-2">
                            <label className="sgh-form-label" htmlFor={`confirm_${tool.value}`}>
                                <BoldSlot text={t('landlord.data_tools.confirm_prompt', { name: BOLD_SLOT })} value={confirmName} />
                            </label>
                            <input id={`confirm_${tool.value}`} name="confirm_tenant_name" type="text" className="sgh-input" autoComplete="off" />
                        </div>
                    )}

                    <div className="flex gap-2">
                        <button type="submit" data-action="preview" className="sgh-btn sgh-btn-light" disabled={processing}>
                            {t('landlord.data_tools.preview')}
                        </button>
                        <button type="submit" className={`sgh-btn ${tool.destructive ? 'sgh-btn-danger' : 'sgh-btn-primary'}`} disabled={hasActiveRun || processing}>
                            {tool.destructive ? t('landlord.data_tools.run_permanent') : t('landlord.data_tools.run')}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}
