import { Form } from '@inertiajs/react';
import { IconCash } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { DEDUCTION_STATUS_TONES, deductionStatusLabel } from '@/components/payment-requests/labels';
import { Badge } from '@/components/ui/Badge';
import { ConfirmSubmit } from '@/components/ui/ConfirmDialog';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { store as storePayrollDeduction } from '@/routes/payment-requests/payroll-deduction';
import type { PayrollDeductionData, PayrollDeductionOfferData } from '@/generated/data';

/**
 * An overdue advance's recovery through eazi-hr's payroll: the latest request and its status, and the "Recover through
 * payroll" form while the viewer may send one.
 */
export function PayrollDeductionPanel({
    requestId,
    deduction,
    offer,
}: {
    requestId: number;
    deduction: PayrollDeductionData | null;
    offer: PayrollDeductionOfferData | null;
}) {
    const { t } = useTranslation();
    const { date, time } = useFormatters();

    if (deduction === null && offer === null) {
        return null;
    }

    return (
        <div className="sgh-card">
            <div className="sgh-card-header">
                <h3 className="sgh-card-title">{t('eazi_hr.deductions.card')}</h3>
                {deduction !== null && (
                    <Badge size="sm" tone={DEDUCTION_STATUS_TONES[deduction.status]}>
                        {deductionStatusLabel(t, deduction.status)}
                    </Badge>
                )}
            </div>
            <div className="sgh-card-content flex flex-col gap-4 p-5">
                {deduction !== null && (
                    <dl className="grid grid-cols-1 gap-3">
                        <Row label={t('eazi_hr.deductions.amount')}>{`${deduction.currency} ${deduction.amount}`}</Row>
                        <Row label={t('eazi_hr.deductions.installments')}>{deduction.installments}</Row>
                        <Row label={t('eazi_hr.deductions.recovered')}>{`${deduction.currency} ${deduction.recoveredAmount}`}</Row>
                        <Row label={t('eazi_hr.deductions.reference')}>{deduction.reference}</Row>
                        {deduction.requestedBy !== null && <Row label={t('eazi_hr.deductions.requested_by')}>{deduction.requestedBy}</Row>}
                        {deduction.sentAt !== null && <Row label={t('eazi_hr.deductions.sent_at')}>{`${date(deduction.sentAt)} ${time(deduction.sentAt)}`}</Row>}
                        {deduction.rejectionReason !== null && <Row label={t('eazi_hr.deductions.rejection_reason')}>{deduction.rejectionReason}</Row>}
                        {deduction.lastError !== null && (
                            <Row label={t('eazi_hr.deductions.last_error')}>
                                <span className="text-destructive">{deduction.lastError}</span>
                            </Row>
                        )}
                    </dl>
                )}

                {offer !== null && (
                    <Form action={storePayrollDeduction(requestId)} className="flex flex-col gap-3" options={{ preserveScroll: true }} disableWhileProcessing>
                        {({ errors }) => (
                            <>
                                <p className="text-sm text-secondary-foreground">{t('eazi_hr.deductions.recover_hint', { date: date(offer.retirementDueOn) })}</p>
                                {errors.payroll_deduction && <p className="text-sm text-destructive">{errors.payroll_deduction}</p>}
                                <div>
                                    <label className="sgh-form-label mb-1.5 block text-sm" htmlFor="deduction_amount">
                                        {t('eazi_hr.deductions.amount')}
                                    </label>
                                    <input
                                        id="deduction_amount"
                                        name="amount"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        max={offer.amount}
                                        className="sgh-input w-full"
                                        defaultValue={offer.amount}
                                        aria-invalid={errors.amount ? true : false}
                                    />
                                    {errors.amount && <p className="mt-1 text-xs text-destructive">{errors.amount}</p>}
                                </div>
                                <div>
                                    <label className="sgh-form-label mb-1.5 block text-sm" htmlFor="deduction_installments">
                                        {t('eazi_hr.deductions.installments')}
                                    </label>
                                    <input
                                        id="deduction_installments"
                                        name="installments"
                                        type="number"
                                        min="1"
                                        max="36"
                                        className="sgh-input w-full"
                                        defaultValue="1"
                                        aria-invalid={errors.installments ? true : false}
                                    />
                                    {errors.installments && <p className="mt-1 text-xs text-destructive">{errors.installments}</p>}
                                </div>
                                <div>
                                    <label className="sgh-form-label mb-1.5 block text-sm" htmlFor="deduction_reason">
                                        {t('eazi_hr.deductions.reason')}
                                    </label>
                                    <input
                                        id="deduction_reason"
                                        name="reason"
                                        type="text"
                                        maxLength={255}
                                        className="sgh-input w-full"
                                        defaultValue={offer.reason}
                                        aria-invalid={errors.reason ? true : false}
                                    />
                                    {errors.reason && <p className="mt-1 text-xs text-destructive">{errors.reason}</p>}
                                </div>
                                <ConfirmSubmit message={t('eazi_hr.deductions.confirm')} confirmLabel={t('eazi_hr.deductions.recover')} buttonClassName="sgh-btn sgh-btn-warning w-full">
                                    <IconCash aria-hidden />
                                    {t('eazi_hr.deductions.recover')}
                                </ConfirmSubmit>
                            </>
                        )}
                    </Form>
                )}

                <p className="text-xs text-muted-foreground">{t('eazi_hr.deductions.not_in_cashbook')}</p>
            </div>
        </div>
    );
}

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex items-start justify-between gap-3">
            <dt className="text-xs font-medium uppercase text-secondary-foreground">{label}</dt>
            <dd className="text-end text-sm text-foreground">{children}</dd>
        </div>
    );
}
