import { Head } from '@inertiajs/react';
import { TwoStepSettings } from '@/components/auth/TwoStepSettings';
import { useTranslation } from '@/lib/i18n';
import { confirm, disable, regenerate } from '@/routes/landlord/mfa';
import type { MfaSettingsProps } from '@/generated/data';

export default function TwoStep(settings: MfaSettingsProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('two_step.title')} />
            <div className="sgh-container-fixed">
                <div className="flex flex-col justify-center gap-2 pb-7.5">
                    <h1 className="text-xl font-medium leading-none text-mono">{t('two_step.title')}</h1>
                    <div className="text-sm font-normal text-secondary-foreground">{t('two_step.subtitle')}</div>
                </div>

                <TwoStepSettings settings={settings} routes={{ confirm: confirm(), regenerate: regenerate(), disable: disable() }} />
            </div>
        </>
    );
}
