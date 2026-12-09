import { useTranslation } from '@/lib/i18n';

/** The footer. */
export function Footer({ org }: { org: { name: string; url: string } }) {
    const { t } = useTranslation();

    return (
        <footer className="sgh-footer">
            <div className="sgh-container-fixed">
                <div className="flex flex-col items-center justify-center gap-3 py-5 md:flex-row md:justify-between">
                    <div className="order-2 flex gap-2 text-sm font-normal md:order-1">
                        <span className="text-secondary-foreground">{new Date().getFullYear()}©</span>
                        <a className="text-secondary-foreground hover:text-primary" href={org.url} target="_blank" rel="noopener">
                            {org.name}
                        </a>
                    </div>
                    <nav className="order-1 flex gap-4 text-sm font-normal text-secondary-foreground md:order-2">
                        <a className="hover:text-primary" href="https://eazismspro.com" target="_blank" rel="noopener">
                            {t('common.bulk_sms')}
                        </a>
                        <a className="hover:text-primary" href="https://softwaregh.com" target="_blank" rel="noopener">
                            {t('common.buy_software')}
                        </a>
                    </nav>
                </div>
            </div>
        </footer>
    );
}
