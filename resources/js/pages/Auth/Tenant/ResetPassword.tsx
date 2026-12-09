import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { ErrorSummary } from '@/components/auth/AuthAlerts';
import { AuthToolbar } from '@/components/auth/AuthToolbar';
import { PasswordInput } from '@/components/auth/PasswordInput';
import { PasswordRequirements } from '@/components/auth/PasswordRequirements';
import { useTranslation } from '@/lib/i18n';
import { login } from '@/routes';
import { update as updateLocale } from '@/routes/locale';
import { update } from '@/routes/password';
import type { ResetPasswordProps } from '@/generated/data';

export default function ResetPassword({ token, email, errorMessages }: ResetPasswordProps) {
    const { t } = useTranslation();
    const [password, setPassword] = useState('');
    const [confirmation, setConfirmation] = useState('');

    return (
        <>
            <Head title={t('auth.reset_password')} />
            <AuthToolbar updateUrl={updateLocale.url()} selectId="tenant-reset-locale" />

            <h1 className="mb-2 text-[27px] font-semibold tracking-tight text-foreground">{t('auth.reset_password')}</h1>
            <p className="mb-8 text-[14.5px] leading-relaxed text-muted-foreground">{t('auth.reset_password_subtitle')}</p>

            <ErrorSummary messages={errorMessages} className="mb-5" />

            <Form
                action={update()}
                className="flex flex-col gap-5"
                resetOnError={['password', 'password_confirmation']}
                onError={() => {
                    setPassword('');
                    setConfirmation('');
                }}
            >
                {({ errors, processing }) => (
                    <>
                        <input type="hidden" name="token" value={token} />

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
                                defaultValue={email}
                                required
                                autoFocus
                                aria-invalid={Boolean(errors.email)}
                            />
                            {errors.email && <span className="text-xs text-destructive">{errors.email}</span>}
                        </div>

                        <div className="flex flex-col gap-1">
                            <label className="sgh-label" htmlFor="password">
                                {t('auth.new_password')}
                            </label>
                            <PasswordInput
                                id="password"
                                name="password"
                                placeholder={t('auth.enter_new_password')}
                                toggleLabel={t('auth.new_password')}
                                invalid={Boolean(errors.password)}
                                autoComplete="new-password"
                                onChange={(event) => setPassword(event.target.value)}
                            />
                            {errors.password && <span className="text-xs text-destructive">{errors.password}</span>}
                            <PasswordRequirements inputId="password" password={password} confirmation={confirmation} />
                        </div>

                        <div className="flex flex-col gap-1">
                            <label className="sgh-label" htmlFor="password_confirmation">
                                {t('auth.confirm_password')}
                            </label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                placeholder={t('auth.confirm_new_password')}
                                toggleLabel={t('auth.confirm_password')}
                                autoComplete="new-password"
                                onChange={(event) => setConfirmation(event.target.value)}
                            />
                        </div>

                        <button className="sgh-btn sgh-btn-primary flex justify-center grow" type="submit" disabled={processing}>
                            {t('auth.reset_password')}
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
