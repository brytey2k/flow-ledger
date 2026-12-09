import { Head } from '@inertiajs/react';
import { IconCheckFilled, IconTrashFilled } from '@tabler/icons-react';
import { CurrencyForm } from '@/components/currencies/CurrencyForm';
import { BackLink } from '@/components/ui/BackLink';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { useTranslation } from '@/lib/i18n';
import { destroy, index, update } from '@/routes/currencies';
import type { CurrencyEditProps } from '@/generated/data';

export default function Edit({ currency, can }: CurrencyEditProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('currencies.edit_title')} />
            <PageHeader title={t('currencies.edit_title')} subtitle={t('currencies.edit_subtitle')} actions={<BackLink href={index()} label={t('currencies.back')} />} />
            <PageBody>
                <CurrencyForm
                    action={update(currency)}
                    name={currency.name}
                    shortName={currency.shortName}
                    symbol={currency.symbol}
                    submitLabel={t('currencies.buttons.update')}
                    submitIcon={<IconCheckFilled aria-hidden />}
                />
                {can.delete && (
                    <div className="sgh-card">
                        <div className="sgh-card-header">
                            <h3 className="sgh-card-title text-destructive">{t('currencies.danger_zone')}</h3>
                        </div>
                        <div className="sgh-card-content">
                            <div className="flex items-center justify-between">
                                <div>
                                    <h4 className="mb-1 text-sm font-medium text-foreground">{t('currencies.buttons.delete')}</h4>
                                    <p className="text-sm text-secondary-foreground">{t('currencies.delete_warning')}</p>
                                </div>
                                <ConfirmButton
                                    action={destroy(currency)}
                                    message={t('currencies.confirm_delete')}
                                    confirmLabel={t('currencies.buttons.delete')}
                                    buttonClassName="sgh-btn sgh-btn-danger"
                                >
                                    <IconTrashFilled aria-hidden />
                                    {t('currencies.buttons.delete')}
                                </ConfirmButton>
                            </div>
                        </div>
                    </div>
                )}
            </PageBody>
        </>
    );
}
