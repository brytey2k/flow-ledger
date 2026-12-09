import { Link } from '@inertiajs/react';
import { useTranslation } from '@/lib/i18n';

/**
 * New recovery codes, shown once.
 */
export function RecoveryCodesCard({ codes, homeUrl }: { codes: string[]; homeUrl: string }) {
    const { t } = useTranslation();

    return (
        <div className="sgh-card max-w-2xl">
            <div className="sgh-card-body flex flex-col gap-5">
                <div>
                    <h2 className="text-lg font-medium text-foreground">{t('two_step.save_codes_title')}</h2>
                    <p className="mt-1 text-sm text-muted-foreground">{t('two_step.save_codes_body')}</p>
                </div>

                <ul className="grid max-w-sm grid-cols-2 gap-2 font-mono text-base tracking-wider">
                    {codes.map((code) => (
                        <li key={code} className="rounded bg-muted px-3 py-1.5 text-center">
                            {code}
                        </li>
                    ))}
                </ul>

                <div>
                    <Link className="sgh-btn sgh-btn-primary" href={homeUrl}>
                        {t('two_step.codes_saved')}
                    </Link>
                </div>
            </div>
        </div>
    );
}
