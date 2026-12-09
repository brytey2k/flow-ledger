import { Form } from '@inertiajs/react';
import { useTranslation } from '@/lib/i18n';
import { cancel, resolve } from '@/routes/document-requests';
import { store as storeReferrals } from '@/routes/document-requests/referrals';
import type { ApprovalDocumentRequestData } from '@/generated/data';

/**
 * What the approver sees in place of the decision buttons while a request for more documents holds the stage: the
 * reason and where it stands and, for the approver who asked, the next step: asking earlier approvers to re-review the
 * documents, resuming, or settling their concerns. A workflow administrator can also cancel an abandoned request.
 */
export function DocumentRequestReviewPanel({
    documentRequest,
    allowSendBack,
    canCancel,
}: {
    documentRequest: ApprovalDocumentRequestData;
    /** Whether the stage allows sending back, one way to settle a concern. */
    allowSendBack: boolean;
    canCancel: boolean;
}) {
    const { t } = useTranslation();
    const { openedByViewer, status } = documentRequest;

    return (
        <div className="flex flex-col gap-4">
            <div className="rounded-lg border border-warning/30 bg-warning/10 p-3 text-sm text-foreground">
                <p className="font-medium text-mono">{t('approvals.document_request.frozen_heading')}</p>
                <p className="mt-1 text-secondary-foreground">{documentRequest.reason}</p>
                <p className="mt-2 text-xs capitalize text-secondary-foreground">
                    {t('approvals.document_request.status', {
                        status: t(`approvals.document_request.statuses.${status}`),
                    })}
                </p>
            </div>

            {openedByViewer && status === 'submitted' && (
                <>
                    {documentRequest.referralActions.length > 0 && (
                        <Form action={storeReferrals(documentRequest.id)} className="flex flex-col gap-3" disableWhileProcessing>
                            {({ errors, processing }) => (
                                <>
                                    <p className="text-sm font-medium text-mono">{t('approvals.document_request.advisory_heading')}</p>
                                    {documentRequest.referralActions.map((action) => (
                                        <label key={action.value} className="flex items-start gap-2 text-sm text-foreground">
                                            <input
                                                type="checkbox"
                                                name="workflow_action_ids[]"
                                                value={action.value}
                                                className="sgh-checkbox mt-0.5"
                                            />
                                            <span>{action.label}</span>
                                        </label>
                                    ))}
                                    {errors.workflow_action_ids && <p className="text-sm text-destructive">{errors.workflow_action_ids}</p>}
                                    <button type="submit" className="sgh-btn sgh-btn-outline w-full" disabled={processing}>
                                        {t('approvals.document_request.request_advisory')}
                                    </button>
                                </>
                            )}
                        </Form>
                    )}
                    <Form action={resolve(documentRequest.id)} disableWhileProcessing>
                        {({ processing }) => (
                            <>
                                <input type="hidden" name="resolution" value="resume" />
                                <button type="submit" className="sgh-btn sgh-btn-primary w-full" disabled={processing}>
                                    {t('approvals.document_request.resume')}
                                </button>
                            </>
                        )}
                    </Form>
                </>
            )}

            {openedByViewer && status === 'awaiting_re_review' && (
                <>
                    <div className="flex flex-col gap-2 text-sm">
                        {documentRequest.referrals.map((referral) => (
                            <div key={referral.id} className="rounded-lg border border-border p-3">
                                <p className="font-medium text-mono">{referral.reviewerName}</p>
                                <p className="capitalize text-secondary-foreground">
                                    {referral.decision ? t(`approvals.decisions.${referral.decision}`) : t('approvals.decisions.awaiting')}
                                </p>
                                {referral.comment && <p className="mt-1 text-foreground">{referral.comment}</p>}
                            </div>
                        ))}
                    </div>
                    {!documentRequest.hasPendingReferrals && (
                        <Form action={resolve(documentRequest.id)} className="flex flex-col gap-3" disableWhileProcessing>
                            {({ errors, processing }) => (
                                <>
                                    {documentRequest.hasConcern ? (
                                        <>
                                            <select
                                                name="resolution"
                                                className="sgh-select w-full"
                                                required
                                                defaultValue=""
                                                aria-label={t('approvals.document_request.choose_resolution')}
                                            >
                                                <option value="">{t('approvals.document_request.choose_resolution')}</option>
                                                <option value="request_more_documents">
                                                    {t('approvals.document_request.resolutions.request_more_documents')}
                                                </option>
                                                {allowSendBack && (
                                                    <option value="send_back">{t('approvals.document_request.resolutions.send_back')}</option>
                                                )}
                                                <option value="reject">{t('approvals.document_request.resolutions.reject')}</option>
                                                <option value="override">{t('approvals.document_request.resolutions.override')}</option>
                                            </select>
                                            <textarea
                                                name="comment"
                                                className="sgh-textarea w-full"
                                                rows={3}
                                                required
                                                placeholder={t('approvals.document_request.resolution_comment_placeholder')}
                                                aria-label={t('approvals.document_request.resolution_comment_placeholder')}
                                            />
                                        </>
                                    ) : (
                                        <input type="hidden" name="resolution" value="resume" />
                                    )}
                                    {(errors.resolution || errors.comment) && (
                                        <p className="text-sm text-destructive">{errors.resolution ?? errors.comment}</p>
                                    )}
                                    <button type="submit" className="sgh-btn sgh-btn-primary w-full" disabled={processing}>
                                        {t('approvals.document_request.resolve')}
                                    </button>
                                </>
                            )}
                        </Form>
                    )}
                </>
            )}

            {canCancel && (
                <Form action={cancel(documentRequest.id)} className="flex flex-col gap-2 border-t border-border pt-4" disableWhileProcessing>
                    {({ errors, processing }) => (
                        <>
                            <textarea
                                name="reason"
                                className="sgh-textarea w-full"
                                rows={2}
                                required
                                placeholder={t('approvals.document_request.cancel_reason_placeholder')}
                                aria-label={t('approvals.document_request.cancel_reason_placeholder')}
                            />
                            {errors.reason && <p className="text-sm text-destructive">{errors.reason}</p>}
                            <button type="submit" className="sgh-btn sgh-btn-danger sgh-btn-outline w-full" disabled={processing}>
                                {t('approvals.document_request.cancel_window')}
                            </button>
                        </>
                    )}
                </Form>
            )}
        </div>
    );
}
