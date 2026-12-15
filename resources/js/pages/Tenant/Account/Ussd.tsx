import { Form, Head, usePoll } from '@inertiajs/react';
import { IconInfoCircleFilled } from '@tabler/icons-react';
import { useEffect } from 'react';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { Field } from '@/components/ui/Field';
import { Input } from '@/components/ui/Input';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { destroy, store } from '@/routes/ussd';
import type { UssdAccountProps, UssdCodeData } from '@/generated/data';

const POLL_MS = 5000;

/**
 * The signed-in person's USSD access. They set a PIN, then dial the activation code from their phone, which proves they
 * hold it; the page watches for that while the code is waiting.
 */
export default function Ussd({ status, problem, phone, codes, activationCode, activationExpiresAt }: UssdAccountProps) {
    const { t } = useTranslation();
    const { start, stop } = usePoll(POLL_MS, {}, { autoStart: false, background: 'pause', mode: 'rest' });
    const isPending = status === 'pending';

    useEffect(() => {
        if (isPending) {
            start();
        } else {
            stop();
        }

        return stop;
    }, [isPending]);

    return (
        <>
            <Head title={t('ussd.title')} />
            <div className="sgh-container-fixed">
                <div className="flex flex-col justify-center gap-2 pb-7.5">
                    <h1 className="text-xl font-medium leading-none text-mono">{t('ussd.title')}</h1>
                    <div className="text-sm font-normal text-secondary-foreground">{t('ussd.subtitle')}</div>
                </div>

                <div className="sgh-card max-w-2xl">
                    <div className="sgh-card-body flex flex-col gap-5">
                        {problem && (
                            <div className="sgh-alert sgh-alert-warning" role="status">
                                <IconInfoCircleFilled className="size-4 shrink-0" />
                                <span>{problem}</span>
                            </div>
                        )}

                        {isPending && <Activation phone={phone ?? ''} codes={codes} code={activationCode} expiresAt={activationExpiresAt} />}
                        {status === 'expired' && <Message title={t('ussd.expired_title')} body={t('ussd.expired_body')} />}
                        {status === 'locked' && <Message title={t('ussd.locked_title')} body={t('ussd.locked_body')} />}
                        {status === 'active' && (
                            <div className="flex flex-col gap-3">
                                <Message title={t('ussd.active_title')} body={t('ussd.active_body', { phone: phone ?? '' })} />
                                <Codes codes={codes} />
                            </div>
                        )}
                        {status === 'off' && !problem && <p className="text-sm text-muted-foreground">{t('ussd.intro')}</p>}

                        {!isPending && phone && (
                            <div>
                                <div className="text-sm text-muted-foreground">{t('ussd.phone')}</div>
                                <div className="font-medium text-foreground">{phone}</div>
                                <p className="mt-1 text-xs text-muted-foreground">{t('ussd.phone_hint')}</p>
                            </div>
                        )}

                        {!problem && <PinForm status={status} />}

                        {status !== 'off' && (
                            <div className="border-t border-border pt-5">
                                <ConfirmButton
                                    action={destroy()}
                                    message={t('ussd.turn_off_confirm')}
                                    confirmLabel={t('ussd.turn_off')}
                                    buttonClassName="sgh-btn sgh-btn-outline text-destructive"
                                >
                                    {t('ussd.turn_off')}
                                </ConfirmButton>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

function Message({ title, body }: { title: string; body: string }) {
    return (
        <div>
            <h2 className="text-lg font-medium text-foreground">{title}</h2>
            <p className="mt-1 text-sm text-muted-foreground">{body}</p>
        </div>
    );
}

function Codes({ codes }: { codes: UssdCodeData[] }) {
    return (
        <ul className="flex flex-col gap-1">
            {codes.map((code) => (
                <li key={code.id} className="flex flex-wrap items-baseline gap-2">
                    <span className="font-mono text-lg font-medium text-foreground">{code.serviceCode}</span>
                    {codes.length > 1 && <span className="text-sm text-muted-foreground">{code.name}</span>}
                </li>
            ))}
        </ul>
    );
}

/** What to dial and enter. The code is null in a browser other than the one that asked for it. */
function Activation({ phone, codes, code, expiresAt }: { phone: string; codes: UssdCodeData[]; code: string | null; expiresAt: string | null }) {
    const { t } = useTranslation();
    const { time } = useFormatters();

    if (!code) {
        return <Message title={t('ussd.pending_title')} body={t('ussd.pending_elsewhere')} />;
    }

    return (
        <div className="flex flex-col gap-4">
            <h2 className="text-lg font-medium text-foreground">{t('ussd.pending_title')}</h2>
            <div className="flex flex-col gap-1">
                <p className="text-sm text-muted-foreground">{t('ussd.pending_dial', { phone })}</p>
                <Codes codes={codes} />
            </div>
            <div className="flex flex-col gap-1">
                <p className="text-sm text-muted-foreground">{t('ussd.pending_enter')}</p>
                <p className="font-mono text-2xl font-semibold tracking-widest text-foreground">{code}</p>
            </div>
            {expiresAt && <p className="text-sm text-muted-foreground">{t('ussd.pending_until', { time: time(expiresAt) })}</p>}
        </div>
    );
}

const FIRST_PIN_TEXT = { button: 'ussd.set_pin' };

/** What the form says once someone has set a PIN before. */
const PIN_FORM_TEXT: Record<string, { button: string; hint?: string }> = {
    pending: { button: 'ussd.new_code', hint: 'ussd.new_code_hint' },
    expired: { button: 'ussd.new_code' },
    active: { button: 'ussd.change_pin', hint: 'ussd.change_pin_hint' },
    locked: { button: 'ussd.unlock' },
};

function PinForm({ status }: { status: string }) {
    const { t } = useTranslation();
    const text: { button: string; hint?: string } = PIN_FORM_TEXT[status] ?? FIRST_PIN_TEXT;
    const isExtra = status === 'active' || status === 'pending';

    return (
        <Form action={store()} className={isExtra ? 'flex flex-col gap-4 border-t border-border pt-5' : 'flex flex-col gap-4'} resetOnError resetOnSuccess>
            {({ errors, processing }) => (
                <>
                    {text.hint && <p className="text-sm text-muted-foreground">{t(text.hint)}</p>}
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label={t('ussd.pin')} error={errors.pin} hint={t('ussd.pin_advice')} required>
                            <Input name="pin" type="password" inputMode="numeric" pattern="[0-9]{4}" maxLength={4} autoComplete="off" required />
                        </Field>
                        <Field label={t('ussd.pin_confirmation')} required>
                            <Input name="pin_confirmation" type="password" inputMode="numeric" pattern="[0-9]{4}" maxLength={4} autoComplete="off" required />
                        </Field>
                    </div>
                    <button className="sgh-btn sgh-btn-primary self-start" type="submit" disabled={processing}>
                        {t(text.button)}
                    </button>
                </>
            )}
        </Form>
    );
}
