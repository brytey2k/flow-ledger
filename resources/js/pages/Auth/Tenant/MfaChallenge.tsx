import { Head } from '@inertiajs/react';
import { MfaChallengeForm } from '@/components/auth/MfaChallengeForm';
import { useTranslation } from '@/lib/i18n';
import { cancel, verify } from '@/routes/mfa/challenge';
import type { MfaChallengeProps } from '@/generated/data';

export default function MfaChallenge({ recoveryCode }: MfaChallengeProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('two_step.title')} />
            <MfaChallengeForm verify={verify()} cancel={cancel()} lostAccessHint={t('two_step.lost_everything')} recoveryCode={recoveryCode} />
        </>
    );
}
