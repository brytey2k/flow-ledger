import { Dialog, DialogBackdrop, DialogPanel, DialogTitle } from '@headlessui/react';
import { IconX } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/cn';
import { useTranslation } from '@/lib/i18n';

/**
 * A dialog, as <x-modal> draws it. It traps focus, closes on Escape or a click outside, and gives focus back to what
 * opened it.
 */
export function Modal({
    open,
    onClose,
    title,
    footer,
    size = 'md',
    children,
}: {
    open: boolean;
    onClose: () => void;
    title?: ReactNode;
    footer?: ReactNode;
    size?: 'md' | 'lg';
    children: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <Dialog open={open} onClose={onClose} className="relative z-50">
            <DialogBackdrop transition className="fixed inset-0 bg-foreground/40 transition-opacity duration-150 data-closed:opacity-0" />
            <div className="fixed inset-0 flex items-start justify-center overflow-y-auto p-4 pt-[10%]">
                <DialogPanel
                    transition
                    className={cn(
                        'relative w-full rounded-2xl border border-border bg-card text-card-foreground shadow-xl transition duration-150 data-closed:scale-95 data-closed:opacity-0',
                        size === 'md' ? 'max-w-md' : 'max-w-2xl',
                    )}
                >
                    <div className="flex items-center justify-between gap-3 border-b border-border p-5">
                        {title && <DialogTitle className="text-sm font-semibold text-foreground">{title}</DialogTitle>}
                        <button type="button" className="sgh-btn sgh-btn-ghost sgh-btn-icon ms-auto" onClick={onClose} aria-label={t('common.close')}>
                            <IconX className="size-4" aria-hidden />
                        </button>
                    </div>
                    <div className="p-5">{children}</div>
                    {footer && <div className="flex items-center justify-end gap-2 border-t border-border p-5">{footer}</div>}
                </DialogPanel>
            </div>
        </Dialog>
    );
}
