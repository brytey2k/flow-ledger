import { router, usePage } from '@inertiajs/react';
import { IconUserSquareRounded } from '@tabler/icons-react';
import { useTranslation } from '@/lib/i18n';
import { exitImpersonation } from '@/routes';

/**
 * Shown while a landlord admin is signed in as one of the tenant's users, with the way back.
 */
export function ImpersonationBanner() {
    const { t } = useTranslation();
    const { impersonating, auth } = usePage().props;

    if (!impersonating) {
        return null;
    }

    return (
        <div className="sgh-container-fixed pb-4">
            <div className="sgh-alert sgh-alert-warning flex flex-wrap items-center justify-between gap-3" role="status">
                <div className="flex items-center gap-2">
                    <IconUserSquareRounded aria-hidden />
                    <span className="font-medium">{t('common.impersonation_banner', { name: auth.user?.name ?? '' })}</span>
                </div>
                <button type="button" className="sgh-btn sgh-btn-sm sgh-btn-outline" onClick={() => router.post(exitImpersonation.url())}>
                    {t('common.exit_impersonation')}
                </button>
            </div>
        </div>
    );
}
