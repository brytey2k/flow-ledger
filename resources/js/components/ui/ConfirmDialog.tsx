import { router } from '@inertiajs/react';
import { type ReactNode, useRef, useState } from 'react';
import { Button } from '@/components/ui/Button';
import { Modal } from '@/components/ui/Modal';
import { useTranslation } from '@/lib/i18n';

/**
 * A button that asks before it sends a request, in place of the Blade pages' `confirm()`: deleting, mostly.
 *
 *     <ConfirmButton action={destroy(occupation)} message={t('occupations.delete_confirm')} confirmLabel={t('common.delete')}>
 *         <IconTrashFilled />
 *     </ConfirmButton>
 *
 * `action` is a Wayfinder route call ({url, method}). The dialog stays open, its button busy, until the server answers.
 */
export function ConfirmButton({
    action,
    data,
    title,
    message,
    confirmLabel,
    tone = 'danger',
    buttonClassName,
    buttonLabel,
    children,
}: {
    action: { url: string; method: 'get' | 'post' | 'put' | 'patch' | 'delete' };
    /** What to send with the request, for an action that shares its route with a form (a settings removal, say). */
    data?: Record<string, string | number | boolean>;
    title?: ReactNode;
    message: ReactNode;
    confirmLabel: string;
    tone?: 'danger' | 'primary';
    buttonClassName?: string;
    /** Names the button for screen readers when it shows only an icon. */
    buttonLabel?: string;
    children: ReactNode;
}) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);
    const [processing, setProcessing] = useState(false);

    const confirm = () => {
        router.visit(action.url, {
            method: action.method,
            data,
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                setOpen(false);
            },
        });
    };

    return (
        <>
            <button type="button" className={buttonClassName} aria-label={buttonLabel} title={buttonLabel} onClick={() => setOpen(true)}>
                {children}
            </button>
            <Modal
                open={open}
                onClose={() => !processing && setOpen(false)}
                title={title ?? t('common.confirm')}
                footer={
                    <>
                        <Button variant="outline" onClick={() => setOpen(false)} disabled={processing}>
                            {t('common.cancel')}
                        </Button>
                        <Button variant={tone} onClick={confirm} disabled={processing}>
                            {confirmLabel}
                        </Button>
                    </>
                }
            >
                <p className="text-sm text-muted-foreground">{message}</p>
            </Modal>
        </>
    );
}

/**
 * A submit button that asks before it sends its form, in place of a Blade form's `onsubmit="return confirm(...)"`.
 * The form's own checks run first, so the question comes only for a form that can be sent.
 *
 *     <ConfirmSubmit message={t('members.transfer.confirm_prompt')} confirmLabel={t('members.transfer.confirm')}>
 *         {t('members.transfer.confirm')}
 *     </ConfirmSubmit>
 */
export function ConfirmSubmit({
    title,
    message,
    confirmLabel,
    tone = 'primary',
    buttonClassName,
    disabled,
    children,
}: {
    title?: ReactNode;
    message: ReactNode;
    confirmLabel: string;
    tone?: 'danger' | 'primary';
    buttonClassName?: string;
    disabled?: boolean;
    children: ReactNode;
}) {
    const { t } = useTranslation();
    const [open, setOpen] = useState(false);
    const button = useRef<HTMLButtonElement>(null);

    const ask = () => {
        if (button.current?.form?.reportValidity() !== false) {
            setOpen(true);
        }
    };

    const confirm = () => {
        setOpen(false);
        button.current?.form?.requestSubmit();
    };

    return (
        <>
            <button ref={button} type="button" className={buttonClassName} onClick={ask} disabled={disabled}>
                {children}
            </button>
            <Modal
                open={open}
                onClose={() => setOpen(false)}
                title={title ?? t('common.confirm')}
                footer={
                    <>
                        <Button variant="outline" onClick={() => setOpen(false)}>
                            {t('common.cancel')}
                        </Button>
                        <Button variant={tone} onClick={confirm}>
                            {confirmLabel}
                        </Button>
                    </>
                }
            >
                <p className="text-sm text-muted-foreground">{message}</p>
            </Modal>
        </>
    );
}
