import { Dialog, DialogPanel, DialogTitle } from '@headlessui/react';
import { IconXFilled } from '@tabler/icons-react';
import type { ReactNode } from 'react';
import { useTranslation } from '@/lib/i18n';

/**
 * A dialog drawn as the tenants list's Blade `sgh-modal-*` dialogs were (resetting and deleting a tenant): a coloured
 * title, a close button and a body the caller gives (its form, which carries the `sgh-modal-body` class). It traps
 * focus and closes on Escape or a click on the backdrop.
 */
export function TenantModal({
    open,
    onClose,
    title,
    titleClassName,
    maxWidth,
    children,
}: {
    open: boolean;
    onClose: () => void;
    title: ReactNode;
    /** The title's colour: `text-warning`, `text-danger`. */
    titleClassName: string;
    /** The dialog's width in pixels. */
    maxWidth: number;
    children: ReactNode;
}) {
    const { t } = useTranslation();

    return (
        <Dialog open={open} onClose={onClose} className="fixed inset-0 z-40 flex items-start justify-center overflow-y-auto p-4 pt-[10%]">
            <div className="sgh-modal-backdrop" aria-hidden onClick={onClose} />
            <DialogPanel className="sgh-modal-content" style={{ maxWidth }}>
                <div className="sgh-modal-header">
                    <DialogTitle as="h3" className={`sgh-modal-title ${titleClassName}`}>
                        {title}
                    </DialogTitle>
                    <button type="button" className="sgh-modal-close" aria-label={t('landlord.tenants.close_modal')} onClick={onClose}>
                        <IconXFilled aria-hidden />
                    </button>
                </div>
                {children}
            </DialogPanel>
        </Dialog>
    );
}
