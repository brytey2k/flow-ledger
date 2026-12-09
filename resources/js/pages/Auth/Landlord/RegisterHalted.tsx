import { Head } from '@inertiajs/react';
import { IconExternalLink, IconInfoCircleFilled } from '@tabler/icons-react';
import { AuthToolbar } from '@/components/auth/AuthToolbar';
import { useTranslation } from '@/lib/i18n';
import { home } from '@/routes/landlord';
import { update as updateLocale } from '@/routes/landlord/locale';
import type { RegisterHaltedProps } from '@/generated/data';

export default function RegisterHalted({ orgUrl }: RegisterHaltedProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('auth.registration_halted_heading')} />
            <AuthToolbar updateUrl={updateLocale.url()} selectId="register-halted-locale" />

            <div className="flex flex-col items-start gap-5 text-start">
                <div className="flex size-14 items-center justify-center rounded-full bg-primary/10">
                    <IconInfoCircleFilled className="size-6 text-primary" />
                </div>

                <div className="flex flex-col gap-2">
                    <h1 className="text-[27px] font-semibold tracking-tight text-foreground">{t('auth.registration_halted_heading')}</h1>
                    <p className="text-[14.5px] leading-relaxed text-muted-foreground">{t('auth.registration_halted_subtitle')}</p>
                </div>

                <div className="w-full rounded-lg border border-border bg-muted/40 p-5">
                    <p className="text-sm text-foreground">{t('auth.registration_halted_body')}</p>
                    <a className="sgh-btn sgh-btn-primary mt-4 flex justify-center gap-2" href={orgUrl} rel="noopener noreferrer" target="_blank">
                        <IconExternalLink className="size-4" />
                        {t('auth.registration_halted_cta')}
                    </a>
                </div>

                {/* The marketing page is Blade: a full page load. */}
                <a className="text-sm sgh-link" href={home.url()}>
                    {t('auth.back_to_home')}
                </a>
            </div>
        </>
    );
}
