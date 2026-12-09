import { Form, Head, Link } from '@inertiajs/react';
import {
    IconAlertTriangle,
    IconArrowLeft,
    IconCheckFilled,
    IconCircleCheckFilled,
    IconCircleXFilled,
    IconClockFilled,
    IconCloudUpload,
    IconDotsCircleHorizontal,
    IconInfoCircleFilled,
    IconInfoSquareFilled,
    IconInfoSquareRoundedFilled,
    IconMessageFilled,
    IconPencilFilled,
    IconSendFilled,
    IconXFilled,
} from '@tabler/icons-react';
import { type ReactNode, useCallback, useState } from 'react';
import { AttachmentPreviewModal, type AttachmentPreview } from '@/components/requests/AttachmentPreviewModal';
import { DocumentRequestOwnerPanel } from '@/components/requests/DocumentRequestOwnerPanel';
import { RequestAttachmentItem } from '@/components/requests/RequestAttachmentItem';
import { WorkflowStageApproverSummary } from '@/components/requests/WorkflowStageApproverSummary';
import { WorkflowStageRecovery } from '@/components/requests/WorkflowStageRecovery';
import { STATUS_TONES, statusLabel } from '@/components/retirements/status';
import { Badge } from '@/components/ui/Badge';
import { DataTable, Th } from '@/components/ui/Table';
import { cn } from '@/lib/cn';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { show as showApproval } from '@/routes/approvals';
import { show as showPaymentRequest } from '@/routes/payment-requests';
import { cancel, edit, index, resubmit, settle, submit } from '@/routes/retirement-requests';
import { store as storeAttachment } from '@/routes/retirement-requests/attachments';
import type { RequestTimelineEntryData, RetirementRequestShowProps } from '@/generated/data';

/** The difference banner: its label key and colours. */
const DIFFERENCE_TYPES: Record<string, { label: string; className: string }> = {
    pay_to_staff: { label: 'retirements.status.pay_to_staff', className: 'bg-warning/10 text-warning' },
    refund_to_company: { label: 'retirements.status.refund_company', className: 'bg-destructive/10 text-destructive' },
    nil: { label: 'retirements.status.nil', className: 'bg-success/10 text-success' },
};

/** The timeline's label key for each activity event. */
const EVENT_LABELS: Partial<Record<string, string>> = {
    'retirement.created': 'retirements.timeline.created_draft',
    'retirement.submitted': 'retirements.timeline.submitted',
    'retirement.approved': 'retirements.timeline.fully_approved',
    'retirement.cancelled': 'retirements.timeline.cancelled',
    'retirement.settled': 'retirements.timeline.settled',
    'retirement.resubmitted': 'retirements.timeline.resubmitted',
    'retirement.updated': 'retirements.timeline.updated',
    'stage.approved': 'retirements.timeline.stage_approved',
    'stage.rejected': 'retirements.timeline.stage_rejected',
    'stage.sent_back': 'retirements.timeline.sent_back',
};

/** The round badge before each stage of the approval progress, by the stage's status. */
const STAGE_BADGES: Record<string, { className: string; icon: ReactNode }> = {
    approved: { className: 'bg-success/20 text-success', icon: <IconCheckFilled className="text-xs" aria-hidden /> },
    active: { className: 'bg-primary/20 text-primary', icon: <IconClockFilled className="text-xs" aria-hidden /> },
    blocked: { className: 'bg-warning/20 text-warning', icon: <IconAlertTriangle className="text-xs" aria-hidden /> },
    rejected: { className: 'bg-destructive/20 text-destructive', icon: <IconXFilled className="text-xs" aria-hidden /> },
    sent_back: { className: 'bg-warning/20 text-warning', icon: <IconArrowLeft className="text-xs" aria-hidden /> },
};

const PENDING_STAGE_BADGE = {
    className: 'border-2 border-border bg-background text-muted-foreground',
    icon: <IconDotsCircleHorizontal className="text-xs" aria-hidden />,
};

/** "stage.sent_back" → "Stage Sent Back", as the Blade page printed an event it had no label for. */
function eventHeadline(event: string): string {
    return event.replace(/[._]/g, ' ').replace(/(^|\s)(\S)/g, (_match, space: string, letter: string) => space + letter.toUpperCase());
}

export default function Show({ retirement, items, attachments, documentRequest, timeline, stages, can }: RetirementRequestShowProps) {
    const { t, tChoice } = useTranslation();
    const { date, time } = useFormatters();
    const [preview, setPreview] = useState<AttachmentPreview | null>(null);
    const closePreview = useCallback(() => setPreview(null), []);
    const dateTime = (iso: string): string => `${date(iso)} ${time(iso)}`;

    const symbol = retirement.currencySymbol;
    const difference = retirement.differenceType ? DIFFERENCE_TYPES[retirement.differenceType] : undefined;
    const isDraft = retirement.status === 'draft';
    const isSentBack = retirement.status === 'sent_back';
    const title = t('retirements.show.title', { id: retirement.id });

    const cancelButton = (
        <Form action={cancel(retirement.id)}>
            {({ processing }) => (
                <button type="submit" className="sgh-btn sgh-btn-danger sgh-btn-outline w-full" disabled={processing}>
                    <IconXFilled aria-hidden />
                    {t('payment_requests.buttons.cancel_request')}
                </button>
            )}
        </Form>
    );

    const editLink = (
        <Link href={edit(retirement.id)} className="sgh-btn sgh-btn-outline w-full">
            <IconPencilFilled aria-hidden />
            {t('retirements.buttons.edit_request')}
        </Link>
    );

    return (
        <>
            <Head title={title} />
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
                    <div className="flex flex-col justify-center gap-2">
                        <div className="flex items-center gap-3">
                            <h1 className="text-xl font-medium leading-none text-mono">{title}</h1>
                            <Badge size="sm" tone={STATUS_TONES[retirement.status]}>
                                {statusLabel(t, retirement.status)}
                            </Badge>
                        </div>
                        <div className="text-sm text-secondary-foreground">
                            {t('retirements.show.for_advance')}{' '}
                            <Link href={showPaymentRequest(retirement.paymentRequestId)} className="text-primary hover:underline">
                                #{retirement.paymentRequestId}
                            </Link>{' '}
                            &mdash; {retirement.staffName ?? '—'}
                        </div>
                    </div>
                    <div className="flex items-center gap-2.5">
                        <Link className="sgh-btn sgh-btn-outline" href={index()}>
                            <IconArrowLeft aria-hidden />
                            {t('retirements.show.back')}
                        </Link>
                    </div>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="grid gap-5 lg:gap-7.5">
                    <div className="grid grid-cols-1 gap-5 lg:grid-cols-3 lg:gap-7.5">
                        <div className="flex flex-col gap-5 lg:col-span-2 lg:gap-7.5">
                            {/* Summary */}
                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('retirements.show.summary_card')}</h3>
                                </div>
                                <div className="sgh-card-content p-5 lg:p-7.5 lg:pt-4">
                                    <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <Detail label={t('approvals.show.staff_member')} className="text-sm font-medium text-mono">
                                            {retirement.staffName ?? '—'}
                                        </Detail>
                                        <Detail label={t('common.columns.branch')} className="text-sm text-foreground">
                                            {retirement.branchName ?? '—'}
                                        </Detail>
                                        <Detail label={t('retirements.fields.advance_amount')} className="text-sm font-medium text-mono">
                                            {symbol} {retirement.advanceAmount}
                                        </Detail>
                                        <Detail label={t('retirements.fields.total_expended')} className="text-lg font-semibold text-mono">
                                            {symbol} {retirement.totalAmountExpended}
                                        </Detail>
                                        {retirement.submittedAt && (
                                            <Detail label={t('common.columns.submitted')} className="text-sm text-foreground">
                                                {dateTime(retirement.submittedAt)}
                                            </Detail>
                                        )}
                                        {retirement.approvedAt && (
                                            <Detail label={t('payment_requests.show.approved')} className="text-sm text-foreground">
                                                {dateTime(retirement.approvedAt)}
                                            </Detail>
                                        )}
                                        {retirement.notes && (
                                            <Detail label={t('common.notes')} className="text-sm whitespace-pre-line text-foreground" wrapperClassName="sm:col-span-2">
                                                {retirement.notes}
                                            </Detail>
                                        )}
                                    </dl>

                                    <div className={cn('mt-5 flex items-center gap-3 rounded-lg p-4', difference?.className ?? 'bg-muted text-muted-foreground')}>
                                        <div className="flex-1">
                                            <div className="text-sm font-medium">{difference ? t(difference.label) : '—'}</div>
                                            {retirement.differenceType !== 'nil' && (
                                                <div className="font-mono text-lg font-semibold">
                                                    {symbol} {retirement.differenceAmount}
                                                </div>
                                            )}
                                        </div>
                                    </div>

                                    {retirement.noMoneySpent && (
                                        <div className="sgh-alert sgh-alert-warning mt-4">
                                            <span className="sgh-alert-icon">
                                                <IconInfoSquareRoundedFilled className="text-xl" aria-hidden />
                                            </span>
                                            <div className="sgh-alert-content">
                                                <div className="sgh-alert-title">{t('retirements.show.no_spend_notice')}</div>
                                            </div>
                                        </div>
                                    )}
                                </div>
                            </div>

                            {/* Expenditure items */}
                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('retirements.fields.expenditure_items')}</h3>
                                    <Badge size="sm" outline>
                                        {tChoice('retirements.items_count', items.length)}
                                    </Badge>
                                </div>
                                <DataTable>
                                    <thead>
                                        <tr>
                                            <Th>{t('common.columns.description')}</Th>
                                            <Th>{t('retirements.fields.cost_code')}</Th>
                                            <Th>{t('payment_requests.show.receipt')}</Th>
                                            <Th className="w-[140px] text-end" colClassName="justify-end">
                                                {t('common.columns.amount')}
                                            </Th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {items.map((item, itemIndex) => (
                                            <tr key={itemIndex}>
                                                <td>
                                                    <span className="text-sm text-foreground">{item.description}</span>
                                                </td>
                                                <td>
                                                    <span className="text-sm text-mono">
                                                        {item.costCode ?? '—'}{' '}
                                                        {item.costCode !== null && <span className="font-normal text-secondary-foreground">— {item.costCodeName}</span>}
                                                    </span>
                                                </td>
                                                <td>
                                                    <span className="text-sm text-secondary-foreground">{item.receiptNumber ?? '—'}</span>
                                                </td>
                                                <td className="text-end">
                                                    <span className="text-sm font-medium text-mono">
                                                        {symbol} {item.amount}
                                                    </span>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colSpan={3} className="text-end text-sm font-medium text-secondary-foreground">
                                                {t('retirements.fields.total_expended')}
                                            </td>
                                            <td className="text-end">
                                                <span className="text-base font-semibold text-mono">
                                                    {symbol} {retirement.totalAmountExpended}
                                                </span>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </DataTable>
                            </div>

                            {/* Attachments */}
                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('retirements.show.attachments_card')}</h3>
                                    <Badge size="sm" outline>
                                        {tChoice('retirements.files_count', attachments.length)}
                                    </Badge>
                                </div>
                                <div className="sgh-card-content flex flex-col gap-4 p-5">
                                    <DocumentRequestOwnerPanel documentRequest={documentRequest} />
                                    {attachments.length > 0 ? (
                                        attachments.map((attachment) => (
                                            <RequestAttachmentItem
                                                key={attachment.id}
                                                attachment={attachment}
                                                onPreview={setPreview}
                                                confirmDeleteMessage={t('retirements.show.confirm_delete_attachment')}
                                            />
                                        ))
                                    ) : (
                                        <p className="py-2 text-center text-sm text-secondary-foreground">{t('retirements.show.no_attachments')}</p>
                                    )}

                                    {can.uploadAttachments && (
                                        <Form action={storeAttachment(retirement.id)} className="mt-2" options={{ preserveScroll: true }} resetOnSuccess>
                                            {({ errors }) => (
                                                <>
                                                    <label className="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-border p-4 transition-colors hover:border-primary/50 hover:bg-muted/30">
                                                        <IconCloudUpload className="text-2xl text-muted-foreground" aria-hidden />
                                                        <span className="text-sm font-medium text-foreground">{t('common.upload')}</span>
                                                        <span className="text-xs text-secondary-foreground">{t('retirements.show.upload_hint')}</span>
                                                        <input type="file" name="file" className="sr-only" onChange={(event) => event.currentTarget.form?.requestSubmit()} />
                                                    </label>
                                                    {errors.file && <p className="mt-1 text-xs text-destructive">{errors.file}</p>}
                                                </>
                                            )}
                                        </Form>
                                    )}
                                </div>
                            </div>

                            {/* Timeline */}
                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('payment_requests.show.timeline')}</h3>
                                </div>
                                <div className="sgh-card-content flex flex-col gap-4 p-5">
                                    {timeline.length > 0 ? (
                                        timeline.map((entry) => <TimelineEntry key={`${entry.kind}-${entry.id}`} entry={entry} dateTime={dateTime} />)
                                    ) : (
                                        <p className="py-4 text-center text-sm text-secondary-foreground">{t('retirements.timeline.no_activity')}</p>
                                    )}
                                </div>
                            </div>
                        </div>

                        {/* Sidebar */}
                        <div className="flex flex-col gap-5 lg:gap-7.5">
                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('payment_requests.show.actions')}</h3>
                                </div>
                                <div className="sgh-card-content flex flex-col gap-3 p-5">
                                    {isDraft && can.isOwner && (
                                        <>
                                            {editLink}
                                            <Form action={submit(retirement.id)}>
                                                {({ processing }) => (
                                                    <button type="submit" className="sgh-btn sgh-btn-primary w-full" disabled={processing}>
                                                        <IconSendFilled aria-hidden />
                                                        {t('retirements.buttons.submit')}
                                                    </button>
                                                )}
                                            </Form>
                                            {!can.hasOpenDocumentRequest && cancelButton}
                                        </>
                                    )}

                                    {retirement.status === 'in_workflow' && (
                                        <>
                                            {can.reviewStageId !== null ? (
                                                <Link href={showApproval(can.reviewStageId)} className="sgh-btn sgh-btn-primary w-full">
                                                    <IconCircleCheckFilled aria-hidden />
                                                    {t('payment_requests.buttons.review_and_approve')}
                                                </Link>
                                            ) : (
                                                <div className="flex items-center gap-2 rounded-lg bg-primary/10 p-3 text-sm text-primary">
                                                    <IconClockFilled aria-hidden />
                                                    {t('payment_requests.status.awaiting_approval')}
                                                </div>
                                            )}
                                            {can.isOwner && !can.hasOpenDocumentRequest && cancelButton}
                                        </>
                                    )}

                                    {retirement.status === 'approved' && (
                                        <>
                                            <div className="mb-2 flex items-center gap-2 rounded-lg bg-success/10 p-3 text-sm text-success">
                                                <IconCircleCheckFilled aria-hidden />
                                                {t('retirements.status.fully_approved')}
                                            </div>
                                            {can.settle && (
                                                <Form action={settle(retirement.id)} className={cn(retirement.differenceType !== 'nil' && 'flex flex-col gap-2')}>
                                                    {({ processing }) => (
                                                        <>
                                                            {retirement.differenceType !== 'nil' && (
                                                                <div>
                                                                    <label htmlFor="settlement_notes" className="sgh-form-label mb-1 block text-xs">
                                                                        {t('retirements.show.settlement_notes')}{' '}
                                                                        <span className="text-muted-foreground">({t('common.optional')})</span>
                                                                    </label>
                                                                    <textarea
                                                                        id="settlement_notes"
                                                                        name="settlement_notes"
                                                                        rows={2}
                                                                        className="sgh-textarea w-full text-sm"
                                                                        placeholder={t('retirements.show.settlement_notes_placeholder')}
                                                                    />
                                                                </div>
                                                            )}
                                                            <button type="submit" className="sgh-btn sgh-btn-primary w-full" disabled={processing}>
                                                                <IconCircleCheckFilled aria-hidden />
                                                                {t('retirements.buttons.settle')}
                                                            </button>
                                                        </>
                                                    )}
                                                </Form>
                                            )}
                                        </>
                                    )}

                                    {isSentBack && (
                                        <>
                                            <div className="mb-2 flex items-center gap-2 rounded-lg bg-warning/10 p-3 text-sm text-warning">
                                                <IconInfoSquareFilled aria-hidden />
                                                {t('retirements.show.sent_back_notice')}
                                            </div>
                                            {can.isOwner && (
                                                <>
                                                    {editLink}
                                                    <Form action={resubmit(retirement.id)}>
                                                        {({ processing }) => (
                                                            <button type="submit" className="sgh-btn sgh-btn-primary w-full" disabled={processing}>
                                                                <IconSendFilled aria-hidden />
                                                                {t('retirements.buttons.resubmit')}
                                                            </button>
                                                        )}
                                                    </Form>
                                                    {cancelButton}
                                                </>
                                            )}
                                        </>
                                    )}

                                    {retirement.status === 'settled' && (
                                        <div className="flex flex-col gap-1 rounded-lg bg-info/10 p-3 text-sm text-info">
                                            <div className="flex items-center gap-2">
                                                <IconCircleCheckFilled aria-hidden />
                                                {t('retirements.status.settled')}
                                            </div>
                                            {retirement.settledAt && <span className="text-xs">{date(retirement.settledAt)}</span>}
                                            {retirement.settlementNotes && <p className="mt-1 text-xs italic">{retirement.settlementNotes}</p>}
                                        </div>
                                    )}

                                    {retirement.status === 'cancelled' && (
                                        <div className="flex items-center gap-2 rounded-lg bg-destructive/10 p-3 text-sm text-destructive">
                                            <IconCircleXFilled aria-hidden />
                                            {t('retirements.status.cancelled')}
                                        </div>
                                    )}
                                </div>
                            </div>

                            {stages !== null && (
                                <div className="sgh-card">
                                    <div className="sgh-card-header">
                                        <h3 className="sgh-card-title">{t('approvals.show.approval_progress')}</h3>
                                    </div>
                                    <div className="sgh-card-content flex flex-col gap-3 p-5">
                                        {stages.map((stage) => {
                                            const badge = STAGE_BADGES[stage.status] ?? PENDING_STAGE_BADGE;

                                            return (
                                                <div key={stage.id} className="flex items-start gap-3">
                                                    <div className="mt-0.5 shrink-0">
                                                        <span className={cn('flex h-6 w-6 items-center justify-center rounded-full', badge.className)}>{badge.icon}</span>
                                                    </div>
                                                    <div className="flex flex-col gap-0.5">
                                                        <span className="text-sm font-medium text-mono">{stage.name}</span>
                                                        <span className="text-xs text-secondary-foreground capitalize">{stage.status.replaceAll('_', ' ')}</span>
                                                        <WorkflowStageApproverSummary stage={stage} can={can.workflowStages} />
                                                        <WorkflowStageRecovery stage={stage} can={can.workflowStages} />
                                                    </div>
                                                </div>
                                            );
                                        })}
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            </div>
            <AttachmentPreviewModal preview={preview} onClose={closePreview} />
        </>
    );
}

/**
 * One fact of the summary card: its label above its value.
 */
function Detail({ label, className, wrapperClassName, children }: { label: string; className: string; wrapperClassName?: string; children: ReactNode }) {
    return (
        <div className={wrapperClassName}>
            <dt className="mb-1 text-xs font-medium text-secondary-foreground uppercase">{label}</dt>
            <dd className={className}>{children}</dd>
        </div>
    );
}

/**
 * One entry of the timeline: something that happened to the retirement, or a comment on it.
 */
function TimelineEntry({ entry, dateTime }: { entry: RequestTimelineEntryData; dateTime: (iso: string) => string }) {
    const { t } = useTranslation();

    if (entry.kind === 'comment') {
        return (
            <div className="flex gap-3">
                <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                    <IconMessageFilled className="text-sm" aria-hidden />
                </div>
                <div className="flex flex-1 flex-col gap-0.5">
                    <span className="text-sm font-medium text-mono">{entry.userName ?? t('retirements.timeline.unknown_user')}</span>
                    <p className="text-sm whitespace-pre-line text-foreground">{entry.body}</p>
                    <span className="text-xs text-secondary-foreground">{entry.at ? dateTime(entry.at) : ''}</span>
                </div>
            </div>
        );
    }

    const event = entry.event ?? '';
    const eventLabel = EVENT_LABELS[event];

    return (
        <div className="flex gap-3">
            <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <IconInfoCircleFilled className="text-sm" aria-hidden />
            </div>
            <div className="flex flex-col gap-0.5">
                <span className="text-sm font-medium text-mono">{eventLabel !== undefined ? t(eventLabel) : eventHeadline(event)}</span>
                {entry.userName !== null && <span className="text-xs text-secondary-foreground">{t('retirements.timeline.by', { name: entry.userName })}</span>}
                {entry.body !== null && <span className="text-sm text-foreground italic">&quot;{entry.body}&quot;</span>}
                <span className="text-xs text-secondary-foreground">{entry.at ? dateTime(entry.at) : ''}</span>
            </div>
        </div>
    );
}
