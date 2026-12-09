import { Form, usePage } from '@inertiajs/react';
import { IconCircleCheckFilled, IconInfoCircleFilled } from '@tabler/icons-react';
import { useState } from 'react';
import { useTranslation } from '@/lib/i18n';
import type { RouteDefinition } from '@/wayfinder';

/**
 * The code step of a password sign-in, for workspaces and the landlord area alike: a
 * code from the authenticator app, or a recovery code instead. `lostAccessHint` tells someone with neither
 * whom to ask, under the recovery code field.
 */
export function MfaChallengeForm({
    verify,
    cancel,
    lostAccessHint,
    recoveryCode,
}: {
    verify: RouteDefinition<'post'>;
    cancel: RouteDefinition<'post'>;
    lostAccessHint: string;
    /** The recovery code the last attempt used: the form opens in recovery code mode with it filled in. */
    recoveryCode: string | null;
}) {
    const { t } = useTranslation();
    const { flash, errors } = usePage().props;
    const [recovery, setRecovery] = useState(recoveryCode !== null);
    const successes = flash.filter((message) => message.type === 'success').flatMap((message) => message.messages);
    const firstError = Object.values(errors ?? {})[0];

    return (
        <div>
            <h1 className="mb-2 text-[27px] font-semibold tracking-tight text-foreground">{t('two_step.title')}</h1>
            <p className="mb-8 text-[14.5px] leading-relaxed text-muted-foreground">
                <span>{recovery ? t('two_step.challenge_intro_recovery') : t('two_step.challenge_intro')}</span>
            </p>

            {successes.map((line) => (
                <div key={line} className="sgh-alert sgh-alert-success mb-5" role="status">
                    <IconCircleCheckFilled className="size-4 shrink-0" />
                    <span>{line}</span>
                </div>
            ))}

            {firstError && (
                <div className="sgh-alert sgh-alert-danger mb-5" role="alert">
                    <IconInfoCircleFilled className="size-4 shrink-0" />
                    <span>{firstError}</span>
                </div>
            )}

            <Form action={verify} className="flex flex-col gap-5" resetOnError={['code']}>
                {({ processing }) => (
                    <>
                        {/* Only the field of the mode in use is sent: the other is disabled, as the Blade form did it. */}
                        <div className="flex flex-col gap-1" hidden={recovery}>
                            <label className="sgh-label" htmlFor="code">
                                {t('two_step.code_label')}
                            </label>
                            <input
                                className="sgh-input tracking-widest"
                                id="code"
                                name="code"
                                type="text"
                                inputMode="numeric"
                                pattern="[0-9 ]*"
                                maxLength={7}
                                autoComplete="one-time-code"
                                autoFocus
                                disabled={recovery}
                            />
                        </div>

                        <div className="flex flex-col gap-1" hidden={!recovery}>
                            <label className="sgh-label" htmlFor="recovery_code">
                                {t('two_step.recovery_code_label')}
                            </label>
                            <input
                                className="sgh-input uppercase tracking-widest"
                                id="recovery_code"
                                name="recovery_code"
                                type="text"
                                autoComplete="off"
                                placeholder="XXXX-XXXX"
                                defaultValue={recoveryCode ?? ''}
                                disabled={!recovery}
                            />
                            <span className="text-xs text-muted-foreground">{t('two_step.recovery_code_once')}</span>
                        </div>

                        <button className="sgh-btn sgh-btn-primary flex justify-center" type="submit" disabled={processing}>
                            {t('two_step.verify')}
                        </button>
                    </>
                )}
            </Form>

            <div className="mt-5 flex items-center justify-between text-sm">
                <button type="button" className="sgh-link" onClick={() => setRecovery(!recovery)}>
                    <span>{recovery ? t('two_step.use_app_code') : t('two_step.use_recovery_code')}</span>
                </button>
                <Form action={cancel}>
                    <button type="submit" className="text-muted-foreground underline">
                        {t('two_step.cancel')}
                    </button>
                </Form>
            </div>

            {recovery && <p className="mt-6 border-t border-border pt-5 text-sm text-muted-foreground">{lostAccessHint}</p>}
        </div>
    );
}
