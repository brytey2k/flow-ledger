import { Form, usePage } from '@inertiajs/react';
import { IconInfoCircleFilled, IconShieldCheckFilled } from '@tabler/icons-react';
import { useTranslation } from '@/lib/i18n';
import type { MfaSettingsProps } from '@/generated/data';
import type { RouteDefinition } from '@/wayfinder';

/**
 * The signed-in person's two-step verification, for workspaces and the landlord area alike: set
 * it up while it is off, or make new recovery codes and turn it off while it is
 * on. Someone signed in through single sign-on is sent to that account instead.
 */
export function TwoStepSettings({
    settings,
    routes,
}: {
    settings: MfaSettingsProps;
    routes: { confirm: RouteDefinition<'post'>; regenerate: RouteDefinition<'post'>; disable: RouteDefinition<'delete'> };
}) {
    const { t, tChoice } = useTranslation();

    if (settings.managedExternally) {
        return (
            <div className="sgh-card max-w-2xl">
                <div className="sgh-card-body flex flex-col items-start gap-4">
                    <div className="flex items-center gap-2">
                        <IconShieldCheckFilled className="size-5 text-primary" />
                        <h3 className="text-base font-semibold text-foreground">{t('two_step.managed_externally_title')}</h3>
                    </div>
                    <p className="text-sm text-muted-foreground">{t('two_step.managed_externally')}</p>
                    {settings.idpUrl && (
                        <a href={settings.idpUrl} target="_blank" rel="noopener noreferrer" className="sgh-btn sgh-btn-primary">
                            {t('two_step.go_to_sso_account')}
                        </a>
                    )}
                </div>
            </div>
        );
    }

    if (!settings.enabled) {
        return (
            <div className="sgh-card max-w-2xl">
                <div className="sgh-card-body flex flex-col gap-5">
                    <div>
                        <h2 className="text-lg font-medium text-foreground">{t('two_step.setup_title')}</h2>
                        <p className="mt-1 text-sm text-muted-foreground">{t('two_step.setup_intro')}</p>
                    </div>

                    <ol className="flex list-inside list-decimal flex-col gap-4 text-sm text-muted-foreground">
                        <li>
                            {t('two_step.setup_scan')}
                            {/* The QR code is an SVG MfaService draws from the secret, not anything a person typed. */}
                            <div className="mt-3 block w-fit rounded-md bg-white p-2" dangerouslySetInnerHTML={{ __html: settings.setup?.qrSvg ?? '' }} />
                            <p className="mt-2">
                                {t('two_step.setup_cant_scan')} <code className="break-all font-mono tracking-wider text-foreground">{settings.setup?.secret}</code>
                            </p>
                        </li>
                        <li>
                            {t('two_step.setup_enter_code')}
                            <Form action={routes.confirm} className="mt-3 flex flex-wrap items-start gap-3" resetOnError>
                                {({ errors, processing }) => (
                                    <>
                                        <div>
                                            <input
                                                className="sgh-input w-40 tracking-widest"
                                                name="code"
                                                type="text"
                                                inputMode="numeric"
                                                pattern="[0-9 ]*"
                                                maxLength={7}
                                                autoComplete="one-time-code"
                                                aria-label={t('two_step.code_label')}
                                                required
                                            />
                                            {errors.code && <p className="mt-1 text-sm text-destructive">{errors.code}</p>}
                                        </div>
                                        <button className="sgh-btn sgh-btn-primary" type="submit" disabled={processing}>
                                            {t('two_step.turn_on')}
                                        </button>
                                    </>
                                )}
                            </Form>
                        </li>
                    </ol>
                </div>
            </div>
        );
    }

    return (
        <div className="sgh-card max-w-2xl">
            <div className="sgh-card-body flex flex-col gap-5">
                <div>
                    <h2 className="text-lg font-medium text-foreground">{t('two_step.on_title')}</h2>
                    <p className="mt-1 text-sm text-muted-foreground">{tChoice('two_step.on_body', settings.remainingRecoveryCodes ?? 0)}</p>
                </div>

                <CodeError />

                <Form action={routes.regenerate} className="flex flex-wrap items-end gap-3" resetOnError>
                    {({ processing }) => (
                        <>
                            <div className="flex flex-col gap-1">
                                <label className="sgh-label" htmlFor="regenerate_code">
                                    {t('two_step.current_code_label')}
                                </label>
                                <input className="sgh-input w-40 tracking-widest" id="regenerate_code" name="code" type="text" maxLength={9} autoComplete="one-time-code" required />
                            </div>
                            <button className="sgh-btn sgh-btn-outline" type="submit" disabled={processing}>
                                {t('two_step.new_codes')}
                            </button>
                        </>
                    )}
                </Form>
                <p className="-mt-2 text-xs text-muted-foreground">{t('two_step.new_codes_hint')}</p>

                {settings.mayDisable ? (
                    <Form action={routes.disable} className="flex flex-wrap items-end gap-3 border-t border-border pt-5" resetOnError>
                        {({ processing }) => (
                            <>
                                <div className="flex flex-col gap-1">
                                    <label className="sgh-label" htmlFor="disable_code">
                                        {t('two_step.current_code_label')}
                                    </label>
                                    <input className="sgh-input w-40 tracking-widest" id="disable_code" name="code" type="text" maxLength={9} autoComplete="one-time-code" required />
                                </div>
                                <button className="sgh-btn sgh-btn-outline text-destructive" type="submit" disabled={processing}>
                                    {t('two_step.turn_off')}
                                </button>
                            </>
                        )}
                    </Form>
                ) : (
                    <p className="border-t border-border pt-5 text-sm text-muted-foreground">{t('two_step.required_cannot_disable')}</p>
                )}
            </div>
        </div>
    );
}

/** A wrong current code, from either form, shown once above both as the Blade page did. */
function CodeError() {
    const error = usePage().props.errors?.code;

    if (!error) {
        return null;
    }

    return (
        <div className="sgh-alert sgh-alert-danger" role="alert">
            <IconInfoCircleFilled className="size-4 shrink-0" />
            <span>{error}</span>
        </div>
    );
}
