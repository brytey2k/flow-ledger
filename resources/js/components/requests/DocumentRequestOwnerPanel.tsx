import { Form } from '@inertiajs/react';
import { IconCloudUpload, IconTrashFilled } from '@tabler/icons-react';
import { useTranslation } from '@/lib/i18n';
import { submit } from '@/routes/document-requests';
import { destroy as destroyUpload, store as storeUpload } from '@/routes/document-requests/attachments';
import type { DocumentRequestOwnerData } from '@/generated/data';

/**
 * What the requester sees on their request's page while an approver has asked them for more documents, as
 * <x-document-request-owner-panel> drew it: the reason and, while uploads are open, a drop zone that uploads a file as
 * soon as one is chosen, the files uploaded so far, and the button that sends them to the approver.
 */
export function DocumentRequestOwnerPanel({ documentRequest }: { documentRequest: DocumentRequestOwnerData | null }) {
    const { t } = useTranslation();

    if (documentRequest === null) {
        return null;
    }

    return (
        <div className="rounded-lg border border-primary/30 bg-primary/5 p-4">
            <div className="flex flex-col gap-3">
                <div>
                    <p className="text-sm font-medium text-mono">{t('approvals.document_request_owner.heading')}</p>
                    <p className="text-sm text-secondary-foreground">{documentRequest.reason}</p>
                </div>

                {documentRequest.awaitingUploads ? (
                    <>
                        <Form action={storeUpload(documentRequest.id)} options={{ preserveScroll: true }} resetOnSuccess>
                            {({ errors }) => (
                                <>
                                    <label className="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-border p-4 transition-colors hover:border-primary/50 hover:bg-muted/30">
                                        <IconCloudUpload className="text-2xl text-muted-foreground" aria-hidden />
                                        <span className="text-sm font-medium text-foreground">{t('approvals.document_request_owner.upload')}</span>
                                        <span className="text-xs text-secondary-foreground">{t('approvals.document_request_owner.upload_hint')}</span>
                                        <input
                                            type="file"
                                            name="file"
                                            className="sr-only"
                                            onChange={(event) => event.currentTarget.form?.requestSubmit()}
                                        />
                                    </label>
                                    {errors.file && <p className="mt-1 text-xs text-destructive">{errors.file}</p>}
                                </>
                            )}
                        </Form>

                        {documentRequest.uploads.map((upload) => (
                            <div
                                key={upload.id}
                                className="flex items-center justify-between gap-3 rounded-lg border border-border bg-background p-3"
                            >
                                <span className="min-w-0 truncate text-sm text-foreground">{upload.name}</span>
                                <Form action={destroyUpload([documentRequest.id, upload.id])} options={{ preserveScroll: true }}>
                                    {({ processing }) => (
                                        <button
                                            type="submit"
                                            className="sgh-btn sgh-btn-sm sgh-btn-outline text-destructive"
                                            disabled={processing}
                                            aria-label={t('common.delete')}
                                            title={t('common.delete')}
                                        >
                                            <IconTrashFilled aria-hidden />
                                        </button>
                                    )}
                                </Form>
                            </div>
                        ))}

                        <Form action={submit(documentRequest.id)} options={{ preserveScroll: true }}>
                            {({ processing }) => (
                                <button
                                    type="submit"
                                    className="sgh-btn sgh-btn-primary w-full"
                                    disabled={processing || documentRequest.uploads.length === 0}
                                >
                                    {t('approvals.document_request_owner.submit')}
                                </button>
                            )}
                        </Form>
                    </>
                ) : (
                    <p className="text-sm text-secondary-foreground">{t('approvals.document_request_owner.closed')}</p>
                )}
            </div>
        </div>
    );
}
