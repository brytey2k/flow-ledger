import { Form, Head, Link } from '@inertiajs/react';
import { AuthFlash, ErrorSummary } from '@/components/auth/AuthAlerts';
import { AuthToolbar } from '@/components/auth/AuthToolbar';
import { useTranslation } from '@/lib/i18n';
import { login } from '@/routes';
import { update as updateLocale } from '@/routes/locale';
import { email } from '@/routes/password';
import type { PasswordFormProps } from '@/generated/data';

export default function ForgotPassword({ errorMessages }: PasswordFormProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('auth.forgot_password')} />
            <AuthToolbar updateUrl={updateLocale.url()} selectId="tenant-forgot-locale" />

            <h1 className="mb-2 text-[27px] font-semibold tracking-tight text-foreground">{t('auth.forgot_password')}</h1>
            <p className="mb-8 text-[14.5px] leading-relaxed text-muted-foreground">{t('auth.forgot_password_hint')}</p>

            <AuthFlash />
            <ErrorSummary messages={errorMessages} className="mb-5" />

            <Form action={email()} className="flex flex-col gap-5" resetOnSuccess>
                {({ errors, processing }) => (
                    <>
                        <div className="flex flex-col gap-1">
                            <label className="sgh-label" htmlFor="email">
                                {t('auth.email')}
                            </label>
                            <input
                                className="sgh-input"
                                id="email"
                                name="email"
                                placeholder={t('auth.email_placeholder')}
                                type="email"
                                required
                                autoFocus
                                aria-invalid={Boolean(errors.email)}
                            />
                            {errors.email && <span className="text-xs text-destructive">{errors.email}</span>}
                        </div>

                        <button className="sgh-btn sgh-btn-primary flex justify-center grow" type="submit" disabled={processing}>
                            {t('auth.send_reset_link')}
                        </button>
                    </>
                )}
            </Form>

            <div className="mt-6">
                <Link className="text-sm sgh-link" href={login()}>
                    {t('auth.back_to_sign_in')}
                </Link>
            </div>
        </>
    );
}
