import { Form, Head, Link } from '@inertiajs/react';
import {
    type Icon,
    IconAlertTriangle,
    IconArrowLeft,
    IconCheckFilled,
    IconCircleCheckFilled,
    IconCircleXFilled,
    IconClockFilled,
    IconCloudUpload,
    IconCurrencyDollar,
    IconDotsCircleHorizontal,
    IconEyeFilled,
    IconFileArrowLeft,
    IconInfoCircleFilled,
    IconInfoSquareFilled,
    IconMessageFilled,
    IconMinus,
    IconPencilFilled,
    IconSendFilled,
    IconTrashFilled,
    IconXFilled,
} from '@tabler/icons-react';
import { type ReactNode, useCallback, useState } from 'react';
import {
    differenceTypeLabel,
    headline,
    methodLabel,
    RETIREMENT_STATUS_TONES,
    STATUS_TONES,
    statusLabel,
    TYPE_TONES,
    typeLabel,
} from '@/components/payment-requests/labels';
import { PayrollDeductionPanel } from '@/components/payment-requests/PayrollDeductionPanel';
import { type AttachmentPreview, AttachmentPreviewModal } from '@/components/requests/AttachmentPreviewModal';
import { DocumentRequestOwnerPanel } from '@/components/requests/DocumentRequestOwnerPanel';
import { RequestAttachmentItem } from '@/components/requests/RequestAttachmentItem';
import { WorkflowStageApproverSummary } from '@/components/requests/WorkflowStageApproverSummary';
import { WorkflowStageRecovery } from '@/components/requests/WorkflowStageRecovery';
import { Badge } from '@/components/ui/Badge';
import { ConfirmButton, ConfirmSubmit } from '@/components/ui/ConfirmDialog';
import { cn } from '@/lib/cn';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { show as showApproval } from '@/routes/approvals';
import { store as disburse } from '@/routes/disbursements';
import { cancel, decline, destroy, edit, index, resubmit, submit } from '@/routes/payment-requests';
import { store as uploadAttachment } from '@/routes/payment-requests/attachments';
import { destroy as destroyComment, store as storeComment } from '@/routes/payment-requests/comments';
import { create as createRetirement, show as showRetirement } from '@/routes/retirement-requests';
import type { PaymentRequestShowProps } from '@/generated/data';

/** The mark beside each stage in the approval progress list, by the stage's status. */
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
};
const WAITING_MARK = {
    icon: IconDotsCircleHorizontal,
    className: 'border-2 border-border bg-background text-muted-foreground',
};

/** The timeline's wording of each activity event; any other event is worded from its name. */
const EVENT_LABEL_KEYS: Record<string, string> = {
    'request.created': 'payment_requests.timeline.created_draft',
    'request.submitted': 'payment_requests.timeline.submitted',
    'request.approved': 'payment_requests.timeline.fully_approved',
    'request.cancelled': 'payment_requests.timeline.cancelled',
    'request.resubmitted': 'payment_requests.timeline.resubmitted',
    'request.updated': 'payment_requests.timeline.updated',
    'stage.approved': 'payment_requests.timeline.stage_approved',
    'stage.rejected': 'payment_requests.timeline.stage_rejected',
    'stage.sent_back': 'payment_requests.timeline.sent_back',
    'request.disbursed': 'payment_requests.timeline.disbursed',
    'payroll_deduction.requested': 'eazi_hr.deductions.timeline.requested',
    'payroll_deduction.status_changed': 'eazi_hr.deductions.timeline.status_changed',
};

/** The colour of a retirement's difference: owed back to the company, owed to the staff member, or settled. */
function differenceClass(type: string | null): string {
    if (type === 'refund_to_company') {
        return 'text-destructive';
    }

    return type === 'pay_to_staff' ? 'text-warning' : 'text-success';
}

export default function Show({
    request,
    items,
    retirements,
    attachments,
    documentRequest,
    timeline,
    stages,
    activeRetirementId,
    payrollDeduction,
    payrollDeductionOffer,
    can,
}: PaymentRequestShowProps) {
    const { t, tChoice } = useTranslation();
    const { date, time } = useFormatters();
    const [preview, setPreview] = useState<AttachmentPreview | null>(null);
    const closePreview = useCallback(() => setPreview(null), []);
    const dateTime = (iso: string) => `${date(iso)} ${time(iso)}`;
    const money = (amount: string) => `${request.currencySymbol ?? ''} ${amount}`;
    const isExpense = request.type === 'expense';
    const isEditable = request.status === 'draft' || request.status === 'sent_back';
    const title = t('payment_requests.show.title', { id: request.id });

    const cancelButton = (
        <ConfirmButton
            action={cancel(request.id)}
            message={t('payment_requests.confirm_cancel')}
            confirmLabel={t('payment_requests.buttons.cancel_request')}
            buttonClassName="sgh-btn sgh-btn-danger sgh-btn-outline w-full"
        >
            <IconXFilled aria-hidden />
            {t('payment_requests.buttons.cancel_request')}
        </ConfirmButton>
    );
    const editLink = (variant: string) => (
        <Link href={edit(request.id)} className={cn('sgh-btn w-full', variant)}>
            <IconPencilFilled aria-hidden />
            {t('payment_requests.buttons.edit_request')}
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
                            <Badge size="sm" tone={TYPE_TONES[request.type]}>
                                {typeLabel(t, request.type)}
                            </Badge>
                            <Badge size="sm" tone={STATUS_TONES[request.status]}>
                                {statusLabel(t, request.status)}
                            </Badge>
                            {request.workflowVersion !== null && (
                                <Badge size="sm" outline>
                                    {t('payment_requests.show.workflow_version', { version: request.workflowVersion })}
                                </Badge>
                            )}
                        </div>
                        {request.createdAt && (
                            <div className="text-sm text-secondary-foreground">
                                {t('payment_requests.page.created_at', {
                                    date: date(request.createdAt),
                                    time: time(request.createdAt),
                                })}
                            </div>
                        )}
                    </div>
                    <div className="flex items-center gap-2.5">
                        <Link className="sgh-btn sgh-btn-outline" href={index()}>
                            <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                            {t('payment_requests.show.back')}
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
                                    <h3 className="sgh-card-title">{t('payment_requests.show.request_details')}</h3>
                                </div>
                                <div className="sgh-card-content p-5 lg:p-7.5 lg:pt-4">
                                    <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        <Detail label={t('payment_requests.show.staff_member')}>
                                            <dd className="text-sm font-medium text-mono">{request.staffName ?? '—'}</dd>
                                        </Detail>
                                        <Detail label={t('common.columns.branch')}>
                                            <dd className="text-sm text-foreground">{request.branchName ?? '—'}</dd>
                                        </Detail>
                                        <Detail label={t('payment_requests.show.currency')}>
                                            <dd className="text-sm text-foreground">{request.currencyLabel ?? '—'}</dd>
                                        </Detail>
                                        <Detail label={t('payment_requests.show.total_amount')}>
                                            <dd className="text-lg font-semibold text-mono">{money(request.totalAmount)}</dd>
                                        </Detail>
                                        {request.submittedAt && (
                                            <Detail label={t('payment_requests.show.submitted')}>
                                                <dd className="text-sm text-foreground">{dateTime(request.submittedAt)}</dd>
                                            </Detail>
                                        )}
                                        {request.approvedAt && (
                                            <Detail label={t('payment_requests.show.approved')}>
                                                <dd className="text-sm text-foreground">{dateTime(request.approvedAt)}</dd>
                                            </Detail>
                                        )}
                                        {request.cancellation && (
                                            <Detail label={t('payment_requests.status.cancelled')}>
                                                <dd className="text-sm text-foreground">
                                                    {request.cancellation.cancelledAt && dateTime(request.cancellation.cancelledAt)}
                                                    {request.cancellation.stageName && <> — {request.cancellation.stageName}</>}
                                                </dd>
                                            </Detail>
                                        )}
                                        {request.notes && (
                                            <Detail label={t('payment_requests.show.notes')} className="sm:col-span-2">
                                                <dd className="whitespace-pre-line text-sm text-foreground">{request.notes}</dd>
                                            </Detail>
                                        )}
                                    </dl>
                                </div>
                            </div>

                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('payment_requests.show.line_items')}</h3>
                                    <Badge size="sm" outline>
                                        {tChoice('payment_requests.item_count', items.length)}
                                    </Badge>
                                </div>
                                <div className="sgh-card-table">
                                    <div className="sgh-scrollable-x-auto border-b border-border">
                                        <table className="sgh-table sgh-table-border">
                                            <thead>
                                                <tr>
                                                    <HeadCell>{t('common.columns.description')}</HeadCell>
                                                    <HeadCell>{t('payment_requests.fields.cost_code')}</HeadCell>
                                                    {isExpense && <HeadCell>{t('payment_requests.show.receipt')}</HeadCell>}
                                                    <HeadCell className="w-[160px] text-end" end>
                                                        {t('common.columns.amount')}
                                                    </HeadCell>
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
                                                                {item.costCode ?? '—'}
                                                                {item.costCode !== null && (
                                                                    <>
                                                                        {' '}
                                                                        <span className="font-normal text-secondary-foreground">
                                                                            {`— ${item.costCodeName}`}
                                                                        </span>
                                                                    </>
                                                                )}
                                                            </span>
                                                        </td>
                                                        {isExpense && (
                                                            <td>
                                                                <span className="text-sm text-secondary-foreground">{item.receiptNumber ?? '—'}</span>
                                                            </td>
                                                        )}
                                                        <td className="text-end">
                                                            <span className="text-sm font-medium text-mono">{money(item.amount)}</span>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <td
                                                        colSpan={isExpense ? 3 : 2}
                                                        className="text-end text-sm font-medium text-secondary-foreground"
                                                    >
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

                            {retirements.length > 0 && (
                                <div className="sgh-card">
                                    <div className="sgh-card-header">
                                        <h3 className="sgh-card-title">{t('payment_requests.show.retirements')}</h3>
                                        <Badge size="sm" outline>
                                            {tChoice('payment_requests.retirement_count', retirements.length)}
                                        </Badge>
                                    </div>
                                    <div className="sgh-card-table">
                                        <div className="sgh-scrollable-x-auto border-b border-border">
                                            <table className="sgh-table sgh-table-border">
                                                <thead>
                                                    <tr>
                                                        <HeadCell>{t('common.columns.id')}</HeadCell>
                                                        <HeadCell>{t('common.columns.submitted')}</HeadCell>
                                                        <HeadCell>{t('common.columns.status')}</HeadCell>
                                                        <HeadCell className="text-end" end>
                                                            {t('payment_requests.show.amount_expended')}
                                                        </HeadCell>
                                                        <HeadCell className="text-end" end>
                                                            {t('payment_requests.show.difference')}
                                                        </HeadCell>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    {retirements.map((retirement) => (
                                                        <tr key={retirement.id}>
                                                            <td>
                                                                <Link
                                                                    href={showRetirement(retirement.id)}
                                                                    className="text-sm font-medium text-primary hover:underline"
                                                                >
                                                                    {`#${retirement.id}`}
                                                                </Link>
                                                            </td>
                                                            <td>
                                                                <span className="text-sm text-foreground">
                                                                    {retirement.date ? date(retirement.date) : ''}
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <Badge size="sm" tone={RETIREMENT_STATUS_TONES[retirement.status]}>
                                                                    {statusLabel(t, retirement.status)}
                                                                </Badge>
                                                            </td>
                                                            <td className="text-end">
                                                                <span className="text-sm font-medium text-mono">
                                                                    {money(retirement.amountExpended)}
                                                                </span>
                                                            </td>
                                                            <td className="text-end">
                                                                <span
                                                                    className={cn(
                                                                        'text-sm font-medium text-mono',
                                                                        differenceClass(retirement.differenceType),
                                                                    )}
                                                                >
                                                                    {money(retirement.differenceAmount)}
                                                                </span>
                                                                {retirement.differenceType && (
                                                                    <span className="block text-xs text-secondary-foreground">
                                                                        {differenceTypeLabel(t, retirement.differenceType)}
                                                                    </span>
                                                                )}
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            )}

                            {isExpense && (
                                <div className="sgh-card">
                                    <div className="sgh-card-header">
                                        <h3 className="sgh-card-title">{t('payment_requests.show.source_documents')}</h3>
                                        <Badge size="sm" outline>
                                            {tChoice('payment_requests.file_count', attachments.length)}
                                        </Badge>
                                    </div>
                                    <div className="sgh-card-content flex flex-col gap-4 p-5">
                                        <DocumentRequestOwnerPanel documentRequest={documentRequest} />
                                        {can.sourceDocumentsRequired && (
                                            <div className="flex items-center gap-2 rounded-lg bg-warning/10 p-3 text-sm text-warning">
                                                <IconInfoSquareFilled aria-hidden />
                                                {t('payment_requests.show.source_documents_required_warning')}
                                            </div>
                                        )}

                                        {attachments.length > 0 ? (
                                            attachments.map((attachment) => (
                                                <RequestAttachmentItem
                                                    key={attachment.id}
                                                    attachment={attachment}
                                                    onPreview={setPreview}
                                                    confirmDeleteMessage={t('payment_requests.show.confirm_delete_attachment')}
                                                />
                                            ))
                                        ) : (
                                            <p className="py-2 text-center text-sm text-secondary-foreground">
                                                {t('payment_requests.show.no_attachments')}
                                            </p>
                                        )}

                                        {can.isOwner && isEditable && (
                                            <Form
                                                action={uploadAttachment(request.id)}
                                                className="mt-2"
                                                options={{
                                                    preserveScroll: true,
                                                }}
                                                resetOnSuccess
                                            >
                                                {({ errors }) => (
                                                    <>
                                                        <label className="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-border p-4 transition-colors hover:border-primary/50 hover:bg-muted/30">
                                                            <IconCloudUpload className="text-2xl text-muted-foreground" aria-hidden />
                                                            <span className="text-sm font-medium text-foreground">{t('common.upload')}</span>
                                                            <span className="text-xs text-secondary-foreground">
                                                                {t('payment_requests.page.upload_hint')}
                                                            </span>
                                                            <input
                                                                type="file"
                                                                name="file"
                                                                className="sr-only"
                                                                onChange={(event) => event.currentTarget.form?.requestSubmit()}
                                                            />
                                                        </label>
                                                        {errors.file && <p className="mt-1 text-xs text-destructive">{errors.file}</p>}
                                                    </>
                                                )}
                                            </Form>
                                        )}
                                    </div>
                                </div>
                            )}

                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('payment_requests.show.timeline')}</h3>
                                </div>
                                <div className="sgh-card-content flex flex-col gap-4 p-5">
                                    {timeline.length === 0 ? (
                                        <p className="py-4 text-center text-sm text-secondary-foreground">
                                            {t('payment_requests.timeline.no_activity')}
                                        </p>
                                    ) : (
                                        timeline.map((entry) =>
                                            entry.kind === 'activity' ? (
                                                <div key={`activity-${entry.id}`} className="flex gap-3">
                                                    <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                                        <IconInfoCircleFilled className="text-sm" aria-hidden />
                                                    </div>
                                                    <div className="flex flex-col gap-0.5">
                                                        <span className="text-sm font-medium text-mono">{eventLabel(t, entry.event ?? '')}</span>
                                                        {entry.userName !== null && (
                                                            <span className="text-xs text-secondary-foreground">
                                                                {t('payment_requests.page.by', {
                                                                    name: entry.userName,
                                                                })}
                                                            </span>
                                                        )}
                                                        {entry.body && <span className="text-sm italic text-foreground">"{entry.body}"</span>}
                                                        {entry.oldStatus && entry.newStatus && (
                                                            <span className="text-xs text-secondary-foreground">
                                                                {statusLabel(t, entry.oldStatus)} → {statusLabel(t, entry.newStatus)}
                                                            </span>
                                                        )}
                                                        {entry.at && <span className="text-xs text-secondary-foreground">{dateTime(entry.at)}</span>}
                                                    </div>
                                                </div>
                                            ) : (
                                                <div key={`comment-${entry.id}`} className="flex gap-3">
                                                    <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                                                        <IconMessageFilled className="text-sm" aria-hidden />
                                                    </div>
                                                    <div className="flex flex-1 flex-col gap-0.5">
                                                        <div className="flex items-center justify-between gap-2">
                                                            <span className="text-sm font-medium text-mono">
                                                                {entry.userName ?? t('payment_requests.page.unknown_user')}
                                                            </span>
                                                            {entry.canDelete && (
                                                                <ConfirmButton
                                                                    action={destroyComment([request.id, entry.id])}
                                                                    message={t('payment_requests.page.confirm_delete_comment')}
                                                                    confirmLabel={t('payment_requests.page.delete_comment')}
                                                                    buttonClassName="text-xs text-destructive hover:underline"
                                                                >
                                                                    {t('payment_requests.page.delete_comment')}
                                                                </ConfirmButton>
                                                            )}
                                                        </div>
                                                        <p className="whitespace-pre-line text-sm text-foreground">{entry.body}</p>
                                                        {entry.at && <span className="text-xs text-secondary-foreground">{dateTime(entry.at)}</span>}
                                                    </div>
                                                </div>
                                            ),
                                        )
                                    )}
                                </div>
                            </div>

                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('common.add_comment')}</h3>
                                </div>
                                <div className="sgh-card-content p-5">
                                    <Form action={storeComment(request.id)} options={{ preserveScroll: true }} resetOnSuccess disableWhileProcessing>
                                        {({ errors, processing }) => (
                                            <div className="flex flex-col gap-3">
                                                <textarea
                                                    name="body"
                                                    rows={3}
                                                    className="sgh-textarea w-full"
                                                    placeholder={t('common.leave_comment')}
                                                    aria-invalid={errors.body ? true : false}
                                                />
                                                {errors.body && <p className="text-sm text-destructive">{errors.body}</p>}
                                                <div>
                                                    <button type="submit" className="sgh-btn sgh-btn-sm sgh-btn-outline" disabled={processing}>
                                                        <IconMessageFilled aria-hidden />
                                                        {t('common.post_comment')}
                                                    </button>
                                                </div>
                                            </div>
                                        )}
                                    </Form>
                                </div>
                            </div>
                        </div>

                        <div className="flex flex-col gap-5 lg:gap-7.5">
                            <div className="sgh-card">
                                <div className="sgh-card-header">
                                    <h3 className="sgh-card-title">{t('payment_requests.show.actions')}</h3>
                                </div>
                                <div className="sgh-card-content flex flex-col gap-3 p-5">
                                    {request.status === 'draft' && (
                                        <>
                                            {can.isOwner && (
                                                <>
                                                    <Form action={submit(request.id)} disableWhileProcessing>
                                                        <button type="submit" className="sgh-btn sgh-btn-primary w-full">
                                                            <IconSendFilled aria-hidden />
                                                            {t('payment_requests.buttons.submit')}
                                                        </button>
                                                    </Form>
                                                    {editLink('sgh-btn-secondary')}
                                                    {cancelButton}
                                                </>
                                            )}
                                            {can.deleteDraft && (
                                                <ConfirmButton
                                                    action={destroy(request.id)}
                                                    message={t('payment_requests.confirm_delete_draft')}
                                                    confirmLabel={t('payment_requests.buttons.delete_draft')}
                                                    buttonClassName="sgh-btn sgh-btn-danger sgh-btn-outline w-full"
                                                >
                                                    <IconTrashFilled aria-hidden />
                                                    {t('payment_requests.buttons.delete_draft')}
                                                </ConfirmButton>
                                            )}
                                        </>
                                    )}

                                    {request.status === 'in_workflow' &&
                                        (can.reviewStageId !== null ? (
                                            <>
                                                <Link href={showApproval(can.reviewStageId)} className="sgh-btn sgh-btn-primary w-full">
                                                    <IconCircleCheckFilled aria-hidden />
                                                    {t('payment_requests.buttons.review_and_approve')}
                                                </Link>
                                                {!can.hasOpenDocumentRequest && (
                                                    <ConfirmButton
                                                        action={decline(request.id)}
                                                        message={t('payment_requests.confirm_decline')}
                                                        confirmLabel={t('payment_requests.buttons.decline_request')}
                                                        buttonClassName="sgh-btn sgh-btn-danger sgh-btn-outline w-full"
                                                    >
                                                        <IconCircleXFilled aria-hidden />
                                                        {t('payment_requests.buttons.decline_request')}
                                                    </ConfirmButton>
                                                )}
                                            </>
                                        ) : (
                                            <>
                                                <div className="flex items-center gap-2 rounded-lg bg-primary/10 p-3 text-sm text-primary">
                                                    <IconClockFilled aria-hidden />
                                                    {t('payment_requests.status.awaiting_approval')}
                                                </div>
                                                {can.isOwner && !can.hasOpenDocumentRequest && cancelButton}
                                            </>
                                        ))}

                                    {request.status === 'approved' && (
                                        <>
                                            <div className="mb-2 flex items-center gap-2 rounded-lg bg-success/10 p-3 text-sm text-success">
                                                <IconCircleCheckFilled aria-hidden />
                                                {t('payment_requests.status.approved_awaiting')}
                                            </div>
                                            {can.disburseRequests &&
                                                (can.disburse ? (
                                                    <Form action={disburse(request.id)} className="flex flex-col gap-3" disableWhileProcessing>
                                                        {({ errors }) => (
                                                            <>
                                                                <div>
                                                                    <label
                                                                        className="sgh-form-label mb-1.5 block text-sm"
                                                                        htmlFor="disbursement_reference"
                                                                    >
                                                                        {t('payment_requests.page.reference')}{' '}
                                                                        <span className="text-xs font-normal text-secondary-foreground">
                                                                            {t('payment_requests.page.reference_optional')}
                                                                        </span>
                                                                    </label>
                                                                    <input
                                                                        id="disbursement_reference"
                                                                        name="disbursement_reference"
                                                                        type="text"
                                                                        className="sgh-input w-full"
                                                                        placeholder={t('payment_requests.show.transaction_ref')}
                                                                        aria-invalid={errors.disbursement_reference ? true : false}
                                                                    />
                                                                    {errors.disbursement_reference && (
                                                                        <p className="mt-1 text-xs text-destructive">
                                                                            {errors.disbursement_reference}
                                                                        </p>
                                                                    )}
                                                                </div>
                                                                <ConfirmSubmit
                                                                    message={t('payment_requests.confirm_disburse')}
                                                                    confirmLabel={t('payment_requests.buttons.disburse')}
                                                                    buttonClassName="sgh-btn sgh-btn-success w-full"
                                                                >
                                                                    <IconCurrencyDollar aria-hidden />
                                                                    {t('payment_requests.buttons.disburse')}
                                                                </ConfirmSubmit>
                                                            </>
                                                        )}
                                                    </Form>
                                                ) : (
                                                    <div className="flex items-start gap-2 rounded-lg bg-warning/10 p-3 text-sm text-warning">
                                                        <IconAlertTriangle className="mt-0.5 shrink-0" aria-hidden />
                                                        {t('workflows.separation.cannot_disburse')}
                                                    </div>
                                                ))}
                                            {can.isOwner && cancelButton}
                                        </>
                                    )}

                                    {request.status === 'sent_back' && (
                                        <>
                                            <div className="mb-2 flex items-center gap-2 rounded-lg bg-warning/10 p-3 text-sm text-warning">
                                                <IconInfoSquareFilled aria-hidden />
                                                {t('payment_requests.show.sent_back_notice')}
                                            </div>
                                            {can.isOwner && (
                                                <>
                                                    {editLink('sgh-btn-outline')}
                                                    <Form action={resubmit(request.id)} disableWhileProcessing>
                                                        <button type="submit" className="sgh-btn sgh-btn-primary w-full">
                                                            <IconSendFilled aria-hidden />
                                                            {t('payment_requests.buttons.resubmit')}
                                                        </button>
                                                    </Form>
                                                    {cancelButton}
                                                </>
                                            )}
                                        </>
                                    )}

                                    {request.status === 'disbursed' && (
                                        <>
                                            {request.type === 'advance' &&
                                                can.createRetirement &&
                                                (can.isOwner && activeRetirementId === null ? (
                                                    <Link href={createRetirement(request.id)} className="sgh-btn sgh-btn-primary w-full">
                                                        <IconFileArrowLeft aria-hidden />
                                                        {t('payment_requests.buttons.retire')}
                                                    </Link>
                                                ) : (
                                                    activeRetirementId !== null && (
                                                        <Link href={showRetirement(activeRetirementId)} className="sgh-btn sgh-btn-outline w-full">
                                                            <IconEyeFilled aria-hidden />
                                                            {t('payment_requests.buttons.view_retirement')}
                                                        </Link>
                                                    )
                                                ))}
                                            <div className="flex flex-col gap-2 rounded-lg bg-info/10 p-3 text-sm text-info">
                                                <div className="flex items-center gap-2">
                                                    <IconCurrencyDollar aria-hidden />
                                                    {t('payment_requests.show.disbursed_on')}{' '}
                                                    {request.disbursedAt ? dateTime(request.disbursedAt) : ''}
                                                </div>
                                                {request.disbursementMethod && (
                                                    <span className="text-xs">
                                                        {t('payment_requests.show.method_label')} {methodLabel(t, request.disbursementMethod)}
                                                    </span>
                                                )}
                                                {request.disbursementReference && (
                                                    <span className="text-xs">
                                                        {t('payment_requests.show.ref_label')} {request.disbursementReference}
                                                    </span>
                                                )}
                                            </div>
                                        </>
                                    )}

                                    {request.status === 'cancelled' && (
                                        <div className="flex items-center gap-2 rounded-lg bg-destructive/10 p-3 text-sm text-destructive">
                                            <IconCircleXFilled aria-hidden />
                                            {t('payment_requests.timeline.cancelled')}
                                        </div>
                                    )}

                                    {request.status === 'denied' && (
                                        <div className="flex items-center gap-2 rounded-lg bg-destructive/10 p-3 text-sm text-destructive">
                                            <IconCircleXFilled aria-hidden />
                                            {t('payment_requests.timeline.denied')}
                                        </div>
                                    )}
                                </div>
                            </div>

                            <PayrollDeductionPanel requestId={request.id} deduction={payrollDeduction} offer={payrollDeductionOffer} />

                            {stages.length > 0 && (
                                <div className="sgh-card">
                                    <div className="sgh-card-header">
                                        <h3 className="sgh-card-title">{t('payment_requests.show.approval_progress')}</h3>
                                    </div>
                                    <div className="sgh-card-content flex flex-col gap-3 p-5">
                                        {stages.map((stage) => {
                                            const mark = STAGE_MARKS[stage.status] ?? WAITING_MARK;
                                            const MarkIcon = mark.icon;

                                            return (
                                                <div key={stage.id} className="flex items-start gap-3">
                                                    <div className="mt-0.5 shrink-0">
                                                        <span className={cn('flex h-6 w-6 items-center justify-center rounded-full', mark.className)}>
                                                            <MarkIcon className="text-xs" aria-hidden />
                                                        </span>
                                                    </div>
                                                    <div className="flex flex-col gap-0.5">
                                                        <span className="text-sm font-medium text-mono">{stage.name}</span>
                                                        <span className="text-xs capitalize text-secondary-foreground">
                                                            {stageStatus(t, stage.status)}
                                                        </span>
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

/** An activity event's wording in the timeline: its own line, or its name with dots and underscores as spaces, capitalised. */
function eventLabel(t: (key: string) => string, event: string): string {
    const key = EVENT_LABEL_KEYS[event];

    return key === undefined ? headline(event.replaceAll('.', ' ')) : t(key);
}

/** A stage status in the page's language, or with its underscores as spaces when there is no translation. */
function stageStatus(t: (key: string) => string, status: string): string {
    const key = `approvals.stage_statuses.${status}`;
    const line = t(key);

    return line === key ? status.replaceAll('_', ' ') : line;
}

function Detail({ label, className, children }: { label: string; className?: string; children: ReactNode }) {
    return (
        <div className={className}>
            <dt className="mb-1 text-xs font-medium uppercase text-secondary-foreground">{label}</dt>
            {children}
        </div>
    );
}

function HeadCell({ className, end = false, children }: { className?: string; end?: boolean; children: ReactNode }) {
    return (
        <th className={className}>
            <span className={cn('sgh-table-col', end && 'justify-end')}>
                <span className="sgh-table-col-label">{children}</span>
            </span>
        </th>
    );
}
