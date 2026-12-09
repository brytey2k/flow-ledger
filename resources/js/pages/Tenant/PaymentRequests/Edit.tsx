import { Head } from '@inertiajs/react';
import { IconDeviceFloppyFilled } from '@tabler/icons-react';
import { PaymentRequestForm } from '@/components/payment-requests/PaymentRequestForm';
import { BackLink } from '@/components/ui/BackLink';
import { PageHeader } from '@/components/ui/PageHeader';
import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';
import { show, update } from '@/routes/payment-requests';
import type { PaymentRequestEditProps } from '@/generated/data';

export default function Edit({ id, type, notes, items, requester, currency, costCodes }: PaymentRequestEditProps) {
    const { t } = useTranslation();
    const isExpense = type === 'expense';

    return (
        <>
            <Head title={t('payment_requests.edit_title', { id })} />
            <PageHeader
                title={t('payment_requests.edit_title', { id })}
                subtitle={t('payment_requests.edit_subtitle')}
                actions={<BackLink href={show(id)} label={t('payment_requests.back')} />}
            />
            <PaymentRequestForm
                action={update(id)}
                type={type}
                typeField={() => (
                    <>
                        <label className="sgh-form-label mb-2 block">{t('payment_requests.fields.type')}</label>
                        <div className="sgh-input flex w-full items-center gap-3 rounded-md bg-muted/40 px-4 py-3">
                            <span className={cn('sgh-badge sgh-badge-sm', isExpense ? 'sgh-badge-warning' : 'sgh-badge-primary')}>
                                {t(isExpense ? 'payment_requests.fields.type_expense' : 'payment_requests.fields.type_advance')}
                            </span>
                        </div>
                    </>
                )}
                requester={requester}
                currency={currency}
                notes={notes}
                items={items}
                costCodes={costCodes}
                submitLabel={t('payment_requests.buttons.save_changes')}
                submitIcon={<IconDeviceFloppyFilled aria-hidden />}
                cancelHref={show(id)}
            />
        </>
    );
}
