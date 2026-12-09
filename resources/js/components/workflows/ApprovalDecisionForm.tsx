import { Form } from '@inertiajs/react';
import { IconArrowLeft, IconCircleCheckFilled, IconCircleXFilled } from '@tabler/icons-react';
import { type MouseEvent, useRef, useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Modal } from '@/components/ui/Modal';
import { useTranslation } from '@/lib/i18n';
import { store } from '@/routes/approvals';

/**
 * An approver's decision on a stage: approve, send back (where the stage allows it) or reject, with an optional
 * comment. Rejecting asks first, since it ends the request's whole workflow.
 */
export function ApprovalDecisionForm({ instanceStageId, allowSendBack }: { instanceStageId: number; allowSendBack: boolean }) {
    const { t } = useTranslation();
    const [confirmingReject, setConfirmingReject] = useState(false);
    const rejectButton = useRef<HTMLButtonElement>(null);
    const rejectConfirmed = useRef(false);

    const askBeforeRejecting = (event: MouseEvent<HTMLButtonElement>) => {
        if (rejectConfirmed.current) {
            rejectConfirmed.current = false;

            return;
        }

        event.preventDefault();
        setConfirmingReject(true);
    };

    const reject = () => {
        setConfirmingReject(false);
        rejectConfirmed.current = true;
        rejectButton.current?.click();
    };

    return (
        <Form action={store(instanceStageId)} id="approval-form" disableWhileProcessing>
            {({ errors, processing }) => (
                <>
                    <div className="mb-4">
                        <label className="sgh-form-label mb-2 block" htmlFor="comment">
                            {t('approvals.show.comment_label')}{' '}
                            <span className="text-xs font-normal text-secondary-foreground">{t('approvals.show.comment_required')}</span>
                        </label>
                        <textarea
                            id="comment"
                            name="comment"
                            rows={4}
                            className="sgh-textarea w-full"
                            placeholder={t('approvals.show.comment_placeholder')}
                            aria-invalid={errors.comment ? true : undefined}
                        />
                        {errors.comment && <p className="mt-1 text-sm text-destructive">{errors.comment}</p>}
                        {errors.action && <p className="mt-1 text-sm text-destructive">{errors.action}</p>}
                    </div>

                    <div className="flex flex-col gap-2">
                        <button type="submit" name="action" value="approve" className="sgh-btn sgh-btn-success w-full" disabled={processing}>
                            <IconCircleCheckFilled aria-hidden />
                            {t('common.approve')}
                        </button>
                        {allowSendBack && (
                            <button
                                type="submit"
                                name="action"
                                value="send_back"
                                className="sgh-btn sgh-btn-warning sgh-btn-outline w-full"
                                disabled={processing}
                            >
                                <IconArrowLeft className="rtl:rotate-180" aria-hidden />
                                {t('common.send_back')}
                            </button>
                        )}
                        <button
                            ref={rejectButton}
                            type="submit"
                            name="action"
                            value="reject"
                            className="sgh-btn sgh-btn-danger sgh-btn-outline w-full"
                            disabled={processing}
                            onClick={askBeforeRejecting}
                        >
                            <IconCircleXFilled aria-hidden />
                            {t('common.reject')}
                        </button>
                    </div>

                    <Modal
                        open={confirmingReject}
                        onClose={() => setConfirmingReject(false)}
                        title={t('common.confirm')}
                        footer={
                            <>
                                <Button variant="outline" onClick={() => setConfirmingReject(false)}>
                                    {t('common.cancel')}
                                </Button>
                                <Button variant="danger" onClick={reject}>
                                    {t('common.reject')}
                                </Button>
                            </>
                        }
                    >
                        <p className="text-sm text-muted-foreground">{t('approvals.show.reject_confirm')}</p>
                    </Modal>
                </>
            )}
        </Form>
    );
}
