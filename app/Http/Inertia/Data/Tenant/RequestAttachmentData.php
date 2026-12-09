<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Attachment;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

/**
 * A file attached to a payment or retirement request, as the request's page lists it.
 */
final class RequestAttachmentData extends Data
{
    public function __construct(
        public int $id,
        /** The file's name as it was uploaded. */
        public string $name,
        /** The file's size as the server words it: "1.5 MB". */
        public string $size,
        public CarbonImmutable|null $createdAt,
        /** Whether the preview route can show it in the preview dialog (a PDF, image, spreadsheet or Word file). */
        public bool $previewable,
        /** Whether the viewer may delete it here: the owner, while the request is editable, and not a file a document request asked for. */
        public bool $canDelete,
    ) {}

    public static function fromModel(Attachment $attachment, bool $canDelete): self
    {
        return new self(
            id: $attachment->id,
            name: $attachment->original_name,
            size: $attachment->formattedSize(),
            createdAt: $attachment->created_at?->toImmutable(),
            previewable: $attachment->isPreviewable(),
            canDelete: $canDelete,
        );
    }
}
