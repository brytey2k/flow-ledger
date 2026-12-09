import { IconCloudDownload, IconEyeFilled, IconFileFilled, IconTrashFilled } from '@tabler/icons-react';
import { ConfirmButton } from '@/components/ui/ConfirmDialog';
import { useFormatters } from '@/lib/format';
import { useTranslation } from '@/lib/i18n';
import { destroy, download, preview as previewRoute } from '@/routes/attachments';
import type { RequestAttachmentData } from '@/generated/data';
import type { AttachmentPreview } from './AttachmentPreviewModal';

/**
 * One file in a request's attachments card: its name, size and upload date, with preview (for files the preview route
 * can show), download and, where the viewer may, delete.
 */
export function RequestAttachmentItem({
    attachment,
    onPreview,
    confirmDeleteMessage,
}: {
    attachment: RequestAttachmentData;
    onPreview: (preview: AttachmentPreview) => void;
    confirmDeleteMessage: string;
}) {
    const { t } = useTranslation();
    const { date } = useFormatters();

    return (
        <div className="flex items-center justify-between gap-3 rounded-lg border border-border p-3">
            <div className="flex min-w-0 items-center gap-3">
                <IconFileFilled className="shrink-0 text-muted-foreground" aria-hidden />
                <div className="min-w-0">
                    <p className="truncate text-sm font-medium text-mono">{attachment.name}</p>
                    <p className="text-xs text-secondary-foreground">
                        {attachment.size} &bull; {attachment.createdAt ? date(attachment.createdAt) : ''}
                    </p>
                </div>
            </div>
            <div className="flex shrink-0 items-center gap-2">
                {attachment.previewable && (
                    <button
                        type="button"
                        title={t('common.preview')}
                        aria-label={t('common.preview')}
                        className="sgh-btn sgh-btn-sm sgh-btn-outline"
                        onClick={() =>
                            onPreview({
                                url: previewRoute.url(attachment.id),
                                name: attachment.name,
                            })
                        }
                    >
                        <IconEyeFilled aria-hidden />
                    </button>
                )}
                <a
                    href={download.url(attachment.id)}
                    title={t('common.download')}
                    aria-label={t('common.download')}
                    className="sgh-btn sgh-btn-sm sgh-btn-outline"
                >
                    <IconCloudDownload aria-hidden />
                </a>
                {attachment.canDelete && (
                    <ConfirmButton
                        action={destroy(attachment.id)}
                        message={confirmDeleteMessage}
                        confirmLabel={t('common.delete')}
                        buttonLabel={t('common.delete')}
                        buttonClassName="sgh-btn sgh-btn-sm sgh-btn-outline text-destructive hover:bg-destructive/10"
                    >
                        <IconTrashFilled aria-hidden />
                    </ConfirmButton>
                )}
            </div>
        </div>
    );
}
