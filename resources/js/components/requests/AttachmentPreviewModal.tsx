import { IconLoader2, IconXFilled } from '@tabler/icons-react';
import { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { useTranslation } from '@/lib/i18n';

/** The attachment shown in the preview dialog: its preview URL and its file name. */
export type AttachmentPreview = { url: string; name: string };

/**
 * The dialog a request's attachment previews open in, as <x-attachment-preview-modal> drew it: the preview route's
 * response (a PDF, an image, or a spreadsheet or Word file rendered as HTML) in a frame, with a loading cover until it
 * has loaded. Escape, the backdrop and the close button all close it. It renders on the page's body, so it covers the
 * header and sidebar as the Blade modal did.
 */
export function AttachmentPreviewModal({ preview, onClose }: { preview: AttachmentPreview | null; onClose: () => void }) {
    const { t } = useTranslation();
    const closeButton = useRef<HTMLButtonElement>(null);
    const [loadedUrl, setLoadedUrl] = useState<string | null>(null);
    const open = preview !== null;

    useEffect(() => {
        if (!open) {
            return;
        }

        closeButton.current?.focus();
        document.body.classList.add('overflow-hidden');
        const closeOnEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };
        window.addEventListener('keydown', closeOnEscape);

        return () => {
            window.removeEventListener('keydown', closeOnEscape);
            document.body.classList.remove('overflow-hidden');
        };
    }, [open, onClose]);

    if (preview === null) {
        return null;
    }

    return createPortal(
        <div className="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6">
            <div className="sgh-modal-backdrop" onClick={onClose} />

            <section
                role="dialog"
                aria-modal="true"
                aria-labelledby="attachment-preview-title"
                className="relative z-50 grid h-[min(92vh,56rem)] w-full max-w-6xl grid-rows-[auto_1fr] overflow-hidden rounded-xl border border-border bg-card text-card-foreground shadow-xl"
            >
                <header className="sgh-modal-header">
                    <div className="min-w-0">
                        <h2 id="attachment-preview-title" className="sgh-modal-title">
                            {t('common.preview')}
                        </h2>
                        <p className="truncate text-xs text-secondary-foreground">{preview.name}</p>
                    </div>
                    <button ref={closeButton} type="button" className="sgh-modal-close shrink-0" aria-label={t('common.close')} onClick={onClose}>
                        <IconXFilled aria-hidden />
                    </button>
                </header>

                <div className="relative min-h-0 bg-muted/30">
                    {loadedUrl !== preview.url && (
                        <div className="absolute inset-0 z-10 flex items-center justify-center gap-2 bg-card text-sm text-secondary-foreground">
                            <IconLoader2 className="animate-spin" aria-hidden />
                            {t('common.loading_preview')}
                        </div>
                    )}
                    <iframe
                        key={preview.url}
                        src={preview.url}
                        title={preview.name || t('common.preview')}
                        className="h-full w-full border-0 bg-white"
                        onLoad={() => setLoadedUrl(preview.url)}
                    />
                </div>
            </section>
        </div>,
        document.body,
    );
}
