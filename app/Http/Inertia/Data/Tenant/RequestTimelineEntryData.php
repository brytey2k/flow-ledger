<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Comment;
use Carbon\CarbonImmutable;
use Spatie\Activitylog\Models\Activity;
use Spatie\LaravelData\Data;

/**
 * An entry of a request's timeline: something that happened to it (an activity) or a comment on it.
 */
final class RequestTimelineEntryData extends Data
{
    public function __construct(
        /** activity or comment */
        public string $kind,
        public int $id,
        public CarbonImmutable|null $at,
        /** The activity's event ("request.submitted"); null for a comment. */
        public string|null $event,
        /** Who did it, or who wrote the comment. */
        public string|null $userName,
        /** The comment's text, or the comment recorded with the activity. */
        public string|null $body,
        public string|null $oldStatus,
        public string|null $newStatus,
        /** Whether the viewer may delete it: their own comment. */
        public bool $canDelete,
    ) {}

    public static function fromActivity(Activity $activity): self
    {
        $comment = $activity->getProperty('comment');
        $oldStatus = $activity->getProperty('old_status');
        $newStatus = $activity->getProperty('new_status');
        $causerName = $activity->causer?->getAttribute('name');

        return new self(
            kind: 'activity',
            id: $activity->id,
            at: $activity->created_at?->toImmutable(),
            event: $activity->event,
            userName: is_scalar($causerName) ? (string) $causerName : null,
            body: is_scalar($comment) && $comment !== '' ? (string) $comment : null,
            oldStatus: is_scalar($oldStatus) && $oldStatus !== '' && is_scalar($newStatus) && $newStatus !== '' ? (string) $oldStatus : null,
            newStatus: is_scalar($oldStatus) && $oldStatus !== '' && is_scalar($newStatus) && $newStatus !== '' ? (string) $newStatus : null,
            canDelete: false,
        );
    }

    public static function fromComment(Comment $comment, int $viewerId): self
    {
        return new self(
            kind: 'comment',
            id: $comment->id,
            at: $comment->created_at?->toImmutable(),
            event: null,
            userName: $comment->user?->name,
            body: $comment->body,
            oldStatus: null,
            newStatus: null,
            canDelete: $comment->user_id === $viewerId,
        );
    }
}
