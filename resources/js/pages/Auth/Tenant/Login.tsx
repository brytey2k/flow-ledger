import { Form, Head, Link } from '@inertiajs/react';
import { IconShieldCheckFilled } from '@tabler/icons-react';
import { AuthFlash, ErrorSummary, SsoSignOutReminder } from '@/components/auth/AuthAlerts';
import { AuthToolbar } from '@/components/auth/AuthToolbar';
import { PasswordInput } from '@/components/auth/PasswordInput';
import { useTranslation } from '@/lib/i18n';
import { doLogin } from '@/routes';
import { update as updateLocale } from '@/routes/locale';
import { request as forgotPassword } from '@/routes/password';
import { start as ssoStart } from '@/routes/sso';
import type { TenantLoginProps } from '@/generated/data';

export default function Login({ localAuthEnabled, identityDelegated, ssoEnabled, errorMessages, ssoError, ssoSignOutUrl }: TenantLoginProps) {
    const { t } = useTranslation();
    const messages = ssoError === null ? errorMessages : [...errorMessages, ssoError];

    return (
        <>
            <Head title={t('auth.sign_in')} />
            <AuthToolbar updateUrl={updateLocale.url()} selectId="tenant-auth-locale" />

            <h1 className="mb-2 text-[27px] font-semibold tracking-tight text-foreground">{t('auth.sign_in_heading')}</h1>
            <p className="mb-8 text-[14.5px] leading-relaxed text-muted-foreground">{t('auth.sign_in_subtitle')}</p>

            <SsoSignOutReminder url={ssoSignOutUrl} />
            <AuthFlash />

            {messages.length > 0 && (
                <div className="mb-5">
                    <ErrorSummary messages={messages} />
                </div>
            )}

            {localAuthEnabled && (
                <Form action={doLogin()} className="flex flex-col gap-5" id="sign_in_form" resetOnError={['password']}>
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

                            <div className="flex flex-col gap-1">
                                <div className="flex items-center justify-between gap-1">
                                    <label className="sgh-label" htmlFor="password">
                                        {t('auth.password')}
                                    </label>
                                    {!identityDelegated && (
                                        <Link className="text-sm sgh-link shrink-0" href={forgotPassword()}>
                                            {t('auth.forgot_password_link')}
                                        </Link>
                                    )}
                                </div>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    placeholder={t('auth.enter_password')}
                                    toggleLabel={t('auth.password')}
                                    invalid={Boolean(errors.password)}
                                />
                                {errors.password && <span className="text-xs text-destructive">{errors.password}</span>}
                            </div>

                            <label className="flex items-center gap-2 cursor-pointer">
                                <input className="sgh-checkbox" name="remember" type="checkbox" value="1" />
                                <span className="text-sm text-foreground">{t('auth.remember_me')}</span>
                            </label>

                            <button className="sgh-btn sgh-btn-primary flex justify-center grow" type="submit" disabled={processing}>
                                {t('auth.sign_in')}
                            </button>
                        </>
                    )}
                </Form>
            )}

            {ssoEnabled && (
                <div className="mt-6 flex flex-col gap-3">
                    {localAuthEnabled && (
                        <div className="flex items-center gap-3">
                            <span className="border-t border-border flex-grow" />
                            <span className="text-xs text-muted-foreground">{t('auth.or')}</span>
                            <span className="border-t border-border flex-grow" />
                        </div>
                    )}

                    {/* A full page load: it leaves for the central sign-in. */}
                    <a className="sgh-btn sgh-btn-outline flex justify-center gap-2" href={ssoStart.url()}>
                        <IconShieldCheckFilled />
                        {t('auth.sign_in_with_sso')}
                    </a>
                </div>
            )}
        </>
    );
}
