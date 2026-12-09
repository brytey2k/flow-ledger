<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Attachment;
use Spatie\LaravelData\Data;

/**
 * A file the requester has uploaded in answer to an open document request, before submitting it.
 */
final class DocumentRequestUploadData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
    ) {}

    public static function fromModel(Attachment $attachment): self
    {
        return new self(id: $attachment->id, name: $attachment->original_name);
    }
}
