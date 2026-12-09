import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import { ErrorSummary } from '@/components/auth/AuthAlerts';
import { PasswordInput } from '@/components/auth/PasswordInput';
import { PasswordRequirements } from '@/components/auth/PasswordRequirements';
import { useTranslation } from '@/lib/i18n';
import { logout } from '@/routes';
import { update } from '@/routes/password/change';
import type { PasswordFormProps } from '@/generated/data';

export default function ChangePassword({ errorMessages }: PasswordFormProps) {
    const { t } = useTranslation();
    const [password, setPassword] = useState('');
    const [confirmation, setConfirmation] = useState('');

    return (
        <>
            <Head title={t('auth.change_password')} />

            <h1 className="mb-2 text-[27px] font-semibold tracking-tight text-foreground">{t('auth.change_password')}</h1>
            <p className="mb-8 text-[14.5px] leading-relaxed text-muted-foreground">{t('auth.change_password_hint')}</p>

            <ErrorSummary messages={errorMessages} className="mb-5" />

            <Form
                action={update()}
                className="flex flex-col gap-5"
                resetOnError
                onError={() => {
                    setPassword('');
                    setConfirmation('');
                }}
            >
                {({ errors, processing }) => (
                    <>
                        <div className="flex flex-col gap-1">
                            <label className="sgh-label" htmlFor="current_password">
                                {t('auth.current_password')}
                            </label>
                            <PasswordInput
                                id="current_password"
                                name="current_password"
                                placeholder={t('auth.enter_current_password')}
                                toggleLabel={t('auth.current_password')}
                                invalid={Boolean(errors.current_password)}
                                autoComplete="current-password"
                                autoFocus
                            />
                            {errors.current_password && <span className="text-xs text-destructive">{errors.current_password}</span>}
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
                            {t('auth.change_password')}
                        </button>
                    </>
                )}
            </Form>

            <div className="mt-6">
                <Form action={logout()}>
                    <button type="submit" className="text-sm text-muted-foreground hover:text-foreground underline">
                        {t('auth.sign_out_later')}
                    </button>
                </Form>
            </div>
        </>
    );
}
