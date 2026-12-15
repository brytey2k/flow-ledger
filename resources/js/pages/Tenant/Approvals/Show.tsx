import { Form, Head, Link } from '@inertiajs/react';
import {
    type Icon,
    IconAlertTriangle,
    IconArrowLeft,
    IconCheckFilled,
    IconCircleXFilled,
    IconClockFilled,
    IconDotsCircleHorizontal,
    IconEyeFilled,
    IconMinus,
    IconXFilled,
} from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { ApprovalDecisionForm } from '@/components/workflows/ApprovalDecisionForm';
import { DocumentRequestReviewPanel } from '@/components/workflows/DocumentRequestReviewPanel';
import { typeLabel } from '@/components/workflows/templateType';
import { Badge, type BadgeTone } from '@/components/ui/Badge';
import { cn } from '@/lib/cn';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { index } from '@/routes/approvals';
import { open as openDocumentRequest } from '@/routes/document-requests';
import { show as showPaymentRequest } from '@/routes/payment-requests';
import type { ApprovalShowProps } from '@/generated/data';

/** The colour of each request type's pill on the review page; any other type is an uncoloured one. */
const TYPE_TONES: Record<string, BadgeTone> = {
    advance: 'primary',
    expense: 'warning',
};

/** The mark beside each stage in the progress list, by the stage's status. */
const STAGE_MARKS: Record<string, { icon: Icon; className: string }> = {
    approved: {
        icon: IconCheckFilled,
        className: 'bg-success/20 text-success',
    },
    active: { icon: IconClockFilled, className: 'bg-primary/20 text-primary' },
    blocked: {
        icon: IconAlertTriangle,
        className: 'bg-warning/20 text-warning',
    },
    rejected: {
        icon: IconXFilled,
        className: 'bg-destructive/20 text-destructive',
    },
    sent_back: { icon: IconArrowLeft, className: 'bg-warning/20 text-warning' },
    skipped: { icon: IconMinus, className: 'bg-muted text-muted-foreground' },
    cancelled: {
        icon: IconCircleXFilled,
        className: 'bg-muted text-muted-foreground',
    },
};
const WAITING_MARK = {
    icon: IconDotsCircleHorizontal,
    className: 'border-2 border-border bg-background text-muted-foreground',
};

/** The mark beside each decision in the stage's history. */
const ACTION_MARKS: Record<string, { icon: Icon; className: string }> = {
    approve: { icon: IconCheckFilled, className: 'bg-success/20 text-success' },
    reject: {
        icon: IconXFilled,
        className: 'bg-destructive/20 text-destructive',
    },
};
const OTHER_ACTION_MARK = {
    icon: IconArrowLeft,
    className: 'bg-warning/20 text-warning',
};

/** A translated status or decision word, or the raw value with its underscores as spaces when there is none. */
function humanise(t: (key: string) => string, key: string, value: string): string {
    const line = t(key);

    return line === key ? value.replaceAll('_', ' ') : line;
}

export default function Show({ request, stage, actions, progress, documentRequest, can }: ApprovalShowProps) {
    const { t, tChoice } = useTranslation();
    const { date, time } = useFormatters();
    const dateTime = (iso: string) => `${date(iso)} ${time(iso)}`;
    const money = (amount: string) => `${request.currencySymbol} ${amount}`;

    return (
        <>
            <Head title={t('approvals.show.title', { id: request.id })} />
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
                    <div className="flex flex-col justify-center gap-2">
                        <div className="flex flex-wrap items-center gap-3">
                            <h1 className="text-xl font-medium leading-none text-mono">{t('approvals.show.title', { id: request.id })}</h1>
                            <Badge size="sm" tone={TYPE_TONES[request.type]}>
                                {typeLabel(request.type, t)}
                            </Badge>
                            {request.requestedByUssd && (
                                <Badge size="sm" outline>
                                    {t('ussd.requested_by_ussd')}
                                </Badge>
                            )}
                        </div>
                        <div className="flex items-center gap-2 text-sm text-secondary-foreground">
                            <span>
                                {t('common.columns.stage')}: <span className="font-medium text-mono">{stage.name}</span>
                            </span>
                            {stage.templateVersion !== null && (
                                <Badge size="sm" outline>
                                    {t('approvals.show.workflow_version', {
                                        version: stage.templateVersion,
                                    })}
                                </Badge>
                            )}
                        </div>
                    </div>
                    <div className="flex items-center gap-2.5">
                        <Link className="sgh-btn sgh-btn-outline" href={index()}>
                            <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                            {t('approvals.show.back')}
                        </Link>
                        <Link className="sgh-btn sgh-btn-outline" href={request.url}>
                            <IconEyeFilled aria-hidden />
                            {t('approvals.show.view_request')}
                        </Link>
                    </div>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="grid gap-5 lg:gap-7.5">
                    <div className="grid grid-cols-1 gap-5 lg:grid-cols-3 lg:gap-7.5">
                        <div className="flex flex-col gap-5 lg:col-span-2 lg:gap-7.5">
                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('approvals.show.request_details')}</h3>
                                </div>
                                <div className="sgh-card-content p-5 lg:p-7.5 lg:pt-4">
                                    <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <Detail label={t('approvals.show.staff_member')}>
                                            <dd className="text-sm font-medium text-mono">{request.staffName ?? '—'}</dd>
                                        </Detail>
                                        <Detail label={t('common.columns.branch')}>
                                            <dd className="text-sm text-foreground">{request.branchName ?? '—'}</dd>
                                        </Detail>
                                        <Detail label={t('approvals.show.currency')}>
                                            <dd className="text-sm text-foreground">{request.currencyShortName ?? '—'}</dd>
                                        </Detail>
                                        <Detail label={t('approvals.show.total_amount')}>
                                            <dd className="text-lg font-semibold text-mono">{money(request.totalAmount)}</dd>
                                        </Detail>
                                        {request.submittedAt && (
                                            <Detail label={t('approvals.show.submitted_label')}>
                                                <dd className="text-sm text-foreground">{dateTime(request.submittedAt)}</dd>
                                            </Detail>
                                        )}
                                        {request.retiredRequest && (
                                            <Detail label={t('approvals.show.retiring_request')} className="sm:col-span-2">
                                                <dd className="text-sm text-foreground">
                                                    <Link
                                                        href={showPaymentRequest(request.retiredRequest.id)}
                                                        className="font-medium text-primary hover:underline"
                                                    >
                                                        {t('approvals.request_number', {
                                                            id: request.retiredRequest.id,
                                                        })}{' '}
                                                    </Link>
                                                    <span className="ml-1 text-secondary-foreground">
                                                        — {request.retiredRequest.currencySymbol} {request.retiredRequest.totalAmount}
                                                    </span>
                                                </dd>
                                            </Detail>
                                        )}
                                        {request.notes && (
                                            <Detail label={t('approvals.show.notes')} className="sm:col-span-2">
                                                <dd className="whitespace-pre-line text-sm text-foreground">{request.notes}</dd>
                                            </Detail>
                                        )}
                                    </dl>
                                </div>
                            </div>

                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('approvals.show.line_items')}</h3>
                                    <Badge size="sm" outline>
                                        {tChoice('approvals.count', request.items.length)}
                                    </Badge>
                                </div>
                                <div className="sgh-card-table">
                                    <div className="sgh-scrollable-x-auto border-b border-border">
                                        <table className="sgh-table sgh-table-border">
                                            <thead>
                                                <tr>
                                                    <th>
                                                        <span className="sgh-table-col">
                                                            <span className="sgh-table-col-label">{t('common.columns.description')}</span>
                                                        </span>
                                                    </th>
                                                    <th className="w-[180px]">
                                                        <span className="sgh-table-col">
                                                            <span className="sgh-table-col-label">{t('payment_requests.fields.cost_code')}</span>
                                                        </span>
                                                    </th>
                                                    <th className="w-[160px] text-end">
                                                        <span className="sgh-table-col justify-end">
                                                            <span className="sgh-table-col-label">{t('common.columns.amount')}</span>
                                                        </span>
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {request.items.map((item, itemIndex) => (
                                                    <tr key={itemIndex}>
                                                        <td>
                                                            <span className="text-sm text-foreground">{item.description}</span>
                                                        </td>
                                                        <td>
                                                            <span className="text-sm text-mono">{item.costCode ?? '—'}</span>
                                                            {item.costCodeName !== null && (
                                                                <span className="text-sm font-normal text-secondary-foreground">
                                                                    {' '}
                                                                    — {item.costCodeName}
                                                                </span>
                                                            )}
                                                        </td>
                                                        <td className="text-end">
                                                            <span className="text-sm font-medium text-mono">{money(item.amount)}</span>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <td colSpan={2} className="text-end text-sm font-medium text-secondary-foreground">
                                                        {t('common.total')}
                                                    </td>
                                                    <td className="text-end">
                                                        <span className="text-base font-semibold text-mono">{money(request.totalAmount)}</span>
                                                    </td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            {actions.length > 0 && (
                                <div className="sgh-card">
                                    <div className="sgh-card-header">
                                        <h3 className="sgh-card-title">{t('approvals.show.action_history')}</h3>
                                    </div>
                                    <div className="sgh-card-content flex flex-col gap-4 p-5">
                                        {actions.map((action, actionIndex) => {
                                            const mark = ACTION_MARKS[action.action] ?? OTHER_ACTION_MARK;
                                            const MarkIcon = mark.icon;

                                            return (
                                                <div key={actionIndex} className="flex gap-3">
                                                    <div
                                                        className={cn(
                                                            'flex h-8 w-8 shrink-0 items-center justify-center rounded-full',
                                                            mark.className,
                                                        )}
                                                    >
                                                        <MarkIcon className="text-sm" aria-hidden />
                                                    </div>
                                                    <div className="flex flex-col gap-0.5">
                                                        <span className="text-sm font-medium text-mono">
                                                            {action.userName ?? '—'}{' '}
                                                            <span className="font-normal capitalize text-secondary-foreground">
                                                                {humanise(t, `approvals.actions.${action.action}`, action.action)}
                                                            </span>
                                                        </span>
                                                        {action.comment && <span className="text-sm italic text-foreground">"{action.comment}"</span>}
                                                        {action.createdAt && (
                                                            <span className="text-xs text-secondary-foreground">{dateTime(action.createdAt)}</span>
                                                        )}
                                                    </div>
                                                </div>
                                            );
                                        })}
                                    </div>
                                </div>
                            )}
                        </div>

                        <div className="flex flex-col gap-5 lg:gap-7.5">
                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('approvals.show.your_decision')}</h3>
                                </div>
                                <div className="sgh-card-content p-5">
                                    {!stage.isActive ? (
                                        <div className="flex flex-col items-center gap-2 py-4 text-center">
                                            <span className="flex h-10 w-10 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                                <IconCheckFilled className="text-base" aria-hidden />
                                            </span>
                                            <p className="text-sm font-medium text-mono">{t('approvals.show.already_resolved_heading')}</p>
                                            <p className="text-sm text-secondary-foreground">{t('approvals.show.already_resolved_body')}</p>
                                        </div>
                                    ) : documentRequest ? (
                                        <DocumentRequestReviewPanel
                                            documentRequest={documentRequest}
                                            allowSendBack={stage.allowSendBack}
                                            canCancel={can.cancelDocumentRequest}
                                        />
                                    ) : (
                                        <>
                                            <ApprovalDecisionForm instanceStageId={stage.id} allowSendBack={stage.allowSendBack} />
                                            {stage.allowDocumentRequests && (
                                                <Form
                                                    action={openDocumentRequest(stage.id)}
                                                    className="mt-4 flex flex-col gap-2 border-t border-border pt-4"
                                                    disableWhileProcessing
                                                >
                                                    {({ errors, processing }) => (
                                                        <>
                                                            <label htmlFor="document-request-reason" className="sgh-form-label">
                                                                {t('approvals.document_request.open_label')}
                                                            </label>
                                                            <textarea
                                                                id="document-request-reason"
                                                                name="reason"
                                                                className="sgh-textarea w-full"
                                                                rows={3}
                                                                required
                                                                placeholder={t('approvals.document_request.open_placeholder')}
                                                                aria-invalid={errors.reason ? true : undefined}
                                                            />
                                                            {errors.reason && <p className="text-sm text-destructive">{errors.reason}</p>}
                                                            <button type="submit" className="sgh-btn sgh-btn-outline w-full" disabled={processing}>
                                                                {t('approvals.document_request.open')}
                                                            </button>
                                                        </>
                                                    )}
                                                </Form>
                                            )}
                                        </>
                                    )}
                                </div>
                            </div>

                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('approvals.show.approval_progress')}</h3>
                                </div>
                                <div className="sgh-card-content flex flex-col gap-3 p-5">
                                    {progress.map((step) => {
                                        const mark = STAGE_MARKS[step.status] ?? WAITING_MARK;
                                        const MarkIcon = mark.icon;

                                        return (
                                            <div key={step.id} className="flex items-start gap-3">
                                                <div className="mt-0.5 shrink-0">
                                                    <span
                                                        className={cn(
                                                            'flex h-6 w-6 items-center justify-center rounded-full',
                                                            mark.className,
                                                            step.isCurrent && 'ring-2 ring-primary ring-offset-1',
                                                        )}
                                                    >
                                                        <MarkIcon className="text-xs" aria-hidden />
                                                    </span>
                                                </div>
                                                <div className="flex flex-col gap-0.5">
                                                    <span className={cn('text-sm font-medium text-mono', step.isCurrent && 'text-primary')}>
                                                        {step.name}
                                                        {step.isCurrent && (
                                                            <>
                                                                {' '}
                                                                <span className="text-xs font-normal">({t('common.current')})</span>
                                                            </>
                                                        )}
                                                    </span>
                                                    <span className="text-xs capitalize text-secondary-foreground">
                                                        {humanise(t, `approvals.stage_statuses.${step.status}`, step.status)}
                                                    </span>
                                                    {step.status === 'blocked' && (
                                                        <span className="text-xs text-warning">
                                                            {t('workflows.separation.no_independent_approver')}
                                                        </span>
                                                    )}
                                                </div>
                                            </div>
                                        );
                                    })}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}

function Detail({ label, className, children }: { label: string; className?: string; children: ReactNode }) {
    return (
        <div className={className}>
            <dt className="mb-1 text-xs font-medium uppercase text-secondary-foreground">{label}</dt>
            {children}
        </div>
    );
}
