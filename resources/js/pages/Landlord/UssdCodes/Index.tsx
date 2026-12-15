import { Head } from '@inertiajs/react';
import { PageBody, PageHeader } from '@/components/ui/PageHeader';
import { UssdCodes } from '@/components/ussd/UssdCodes';
import { UssdUsage } from '@/components/ussd/UssdUsage';
import { useTranslation } from '@/lib/i18n';
import { store, update, url as replaceUrl } from '@/routes/landlord/ussd-codes';
import type { UssdCodesProps } from '@/generated/data';

const CODE_ACTIONS = { store, update, replaceUrl };

/** The codes Flow Ledger pays for, which any tenant with the shared codes flag can use. */
export default function Index({ codes, callback, defaultIps, usage }: UssdCodesProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('ussd.shared.title')} />
            <PageHeader title={t('ussd.shared.title')} subtitle={t('ussd.shared.subtitle')} />
            <PageBody>
                <UssdCodes codes={codes} callback={callback} defaultIps={defaultIps} isShared actions={CODE_ACTIONS} />
                <UssdUsage usage={usage} isShared />
            </PageBody>
        </>
    );
}
