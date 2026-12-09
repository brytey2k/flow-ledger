import { Head } from '@inertiajs/react';
import { IconDeviceFloppyFilled } from '@tabler/icons-react';
import { PaymentRequestForm } from '@/components/payment-requests/PaymentRequestForm';
import { BackLink } from '@/components/ui/BackLink';
import { PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { index, store } from '@/routes/payment-requests';
import type { PaymentRequestCreateProps } from '@/generated/data';

export default function Create({ requester, currency, costCodes }: PaymentRequestCreateProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('payment_requests.create_title')} />
            <PageHeader
                title={t('payment_requests.create_title')}
                subtitle={t('payment_requests.create_subtitle')}
                actions={<BackLink href={index()} label={t('payment_requests.back')} />}
            />
            <PaymentRequestForm
                action={store()}
                type={null}
                typeField={({ error, onChange }) => (
                    <>
                        <label className="sgh-form-label mb-2 block" htmlFor="type">
                            {t('payment_requests.fields.type')} <span className="text-destructive">*</span>
                        </label>
                        <select
                            id="type"
                            name="type"
                            className="sgh-select w-full"
                            defaultValue=""
                            onChange={(event) => onChange(event.currentTarget.value)}
                            aria-invalid={error ? true : false}
                        >
                            <option value="">{t('payment_requests.fields.select_type')}</option>
                            <option value="advance">{t('payment_requests.fields.type_advance')}</option>
                            <option value="expense">{t('payment_requests.fields.type_expense')}</option>
                        </select>
                        {error && <p className="mt-1 text-sm text-destructive">{error}</p>}
                    </>
                )}
                requester={requester}
                currency={currency}
                notes={null}
                items={[]}
                costCodes={costCodes}
                submitLabel={t('payment_requests.buttons.save_draft')}
                submitIcon={<IconDeviceFloppyFilled aria-hidden />}
                cancelHref={index()}
            />
        </>
    );
}
