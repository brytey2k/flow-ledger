import { Form, Head } from '@inertiajs/react';
import { Card } from '@/components/ui/Card';
import { Field } from '@/components/ui/Field';
import { Input } from '@/components/ui/Input';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { UssdCodes } from '@/components/ussd/UssdCodes';
import { UssdUsage } from '@/components/ussd/UssdUsage';
import { useTranslation } from '@/lib/i18n';
import { update } from '@/routes/ussd-settings';
import { store as storeCode, update as updateCode, url as replaceUrl } from '@/routes/ussd-settings/codes';
import type { UssdSettingsProps } from '@/generated/data';

const CODE_ACTIONS = { store: storeCode, update: updateCode, replaceUrl };

export default function Settings({ codes, sharedCodes, callback, defaultIps, maximumAmount, usage, ownCodesIncluded }: UssdSettingsProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('ussd.settings.title')} />
            <PageHeader title={t('ussd.settings.title')} subtitle={t('ussd.settings.subtitle')} />
            <PageBody>
                {!ownCodesIncluded && (
                    <div className="sgh-alert sgh-alert-info" role="status">
                        {t(codes.length > 0 ? 'ussd.codes.add_on_lapsed' : 'ussd.codes.add_on_needed')}
                    </div>
                )}
                {(ownCodesIncluded || codes.length > 0) && <UssdCodes codes={codes} callback={callback} defaultIps={defaultIps} actions={CODE_ACTIONS} />}
                {sharedCodes.length > 0 && (
                    <p className="text-sm text-secondary-foreground">
                        {t('ussd.codes.also_shared')} <span className="font-mono text-foreground">{sharedCodes.map((code) => code.serviceCode).join(', ')}</span>
                    </p>
                )}
                <Card title={t('ussd.settings.advances')}>
                    <Form action={update()} options={{ preserveScroll: true }} className="flex flex-col gap-4">
                        {({ errors, processing }) => (
                            <>
                                <Field
                                    className="max-w-md"
                                    label={t('ussd.settings.maximum_amount')}
                                    hint={t('ussd.settings.maximum_amount_hint')}
                                    error={errors.maximum_amount}
                                >
                                    <Input name="maximum_amount" type="number" inputMode="decimal" min="0.01" step="0.01" defaultValue={maximumAmount ?? ''} />
                                </Field>
                                <button className="sgh-btn sgh-btn-primary self-start" type="submit" disabled={processing}>
                                    {t('common.save')}
                                </button>
                            </>
                        )}
                    </Form>
                </Card>
                <UssdUsage usage={usage} />
            </PageBody>
        </>
    );
}
