import { Form, Head, Link } from '@inertiajs/react';
import { useTranslation } from '@/lib/i18n';
import { login } from '@/routes';
import { confirm } from '@/routes/sso/finalize';
import type { SsoConfirmProps } from '@/generated/data';

export default function SsoConfirm({ token, name, email }: SsoConfirmProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('auth.sso_confirm_title')} />

            <h1 className="mb-2 text-[27px] font-semibold tracking-tight text-foreground">{t('auth.sso_confirm_title')}</h1>
            <p className="mb-6 text-[14.5px] leading-relaxed text-muted-foreground">{t('auth.sso_confirm_body')}</p>

            <div className="mb-6 rounded-md border border-border p-4">
                <div className="text-sm font-medium text-foreground">{name}</div>
                <div className="text-sm text-muted-foreground">{email}</div>
            </div>

            <p className="mb-6 text-sm text-muted-foreground">{t('auth.sso_confirm_warning')}</p>

            <Form action={confirm()} className="flex flex-col gap-3">
                {({ processing }) => (
                    <>
                        <input type="hidden" name="token" value={token} />
                        <button type="submit" className="sgh-btn sgh-btn-primary flex justify-center" disabled={processing}>
                            {t('auth.sso_confirm_continue')}
                        </button>
                        <Link className="sgh-btn sgh-btn-outline flex justify-center" href={login()}>
                            {t('auth.sso_confirm_cancel')}
                        </Link>
                    </>
                )}
            </Form>
        </>
    );
}
