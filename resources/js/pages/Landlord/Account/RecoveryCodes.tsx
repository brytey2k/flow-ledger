import { Head } from '@inertiajs/react';
import { RecoveryCodesCard } from '@/components/auth/RecoveryCodesCard';
import { useTranslation } from '@/lib/i18n';
import type { MfaRecoveryCodesProps } from '@/generated/data';

export default function RecoveryCodes({ codes, homeUrl }: MfaRecoveryCodesProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('two_step.title')} />
            <div className="sgh-container-fixed">
                <div className="flex flex-col justify-center gap-2 pb-7.5">
                    <h1 className="text-xl font-medium leading-none text-mono">{t('two_step.title')}</h1>
                </div>

                <RecoveryCodesCard codes={codes} homeUrl={homeUrl} />
            </div>
        </>
    );
}
