<?php

declare(strict_types=1);

namespace App\Http\Inertia\Data\Tenant;

use App\Models\Tenant\Activity;
use App\Repositories\ActivityLogRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * An activity log entry as the Activity Log pages show it.
 */
final class ActivityLogEntryData extends Data
{
    /**
     * @param int $id
     * @param string|null $event
     * @param string $description
     * @param string $subjectLabel
     * @param int|string|null $subjectId
     * @param bool $subjectExists
     * @param ActivityLogCauserData|null $causer
     * @param string|null $oldStatus
     * @param string|null $newStatus
     * @param string|null $comment
     * @param list<ActivityLogDetailData> $details the recorded properties other than the status change and comment
     * @param CarbonImmutable $createdAt
     */
    public function __construct(
        public int $id,
        /** The event's key, `user.created` say; null for entries logged without one. */
        public string|null $event,
        public string $description,
        /** What kind of record the entry is about, in words: "Payment Request". */
        public string $subjectLabel,
        public int|string|null $subjectId,
        /** Whether the record still exists; the pages mark a deleted one. */
        public bool $subjectExists,
        /** Null for actions the system performed on its own. */
        public ActivityLogCauserData|null $causer,
        /** The status the record moved from, in words, when the entry records both ends of a status change. */
        public string|null $oldStatus,
        public string|null $newStatus,
        /** The comment left with the action, cut to 80 characters. */
        public string|null $comment,
        public array $details,
        public CarbonImmutable $createdAt,
    ) {}

    public static function fromModel(Activity $activity, ActivityLogRepository $repository): self
    {
        $properties = $activity->properties ?? collect();
        $oldStatus = $activity->getProperty('old_status');
        $newStatus = $activity->getProperty('new_status');
        $comment = $activity->getProperty('comment');
        $causer = $activity->causer;
        $hasStatusChange = filled($oldStatus) && filled($newStatus);

        $details = [];

        foreach ($properties->except(['old_status', 'new_status', 'comment'])->all() as $key => $value) {
            $details[] = new ActivityLogDetailData(
                label: self::words(is_string($key) ? $key : (string) json_encode($key)),
                value: is_string($value) ? $value : (string) json_encode($value),
            );
        }

        return new self(
            id: $activity->id,
            event: $activity->event,
            description: (string) $activity->description,
            subjectLabel: $repository->subjectLabel($activity->subject_type),
            subjectId: $activity->subject_id,
            subjectExists: $activity->subject !== null,
            causer: $causer === null ? null : new ActivityLogCauserData(
                name: self::text($causer->getAttribute('name')) ?? '',
                email: self::text($causer->getAttribute('email')),
            ),
            oldStatus: $hasStatusChange ? self::words(self::text($oldStatus) ?? '') : null,
            newStatus: $hasStatusChange ? self::words(self::text($newStatus) ?? '') : null,
            comment: filled($comment) ? Str::limit(self::text($comment) ?? '', 80) : null,
            details: $details,
            createdAt: ($activity->created_at ?? now())->toImmutable(),
        );
    }

    /**
     * `sent_back` becomes "Sent Back", as the Blade page wrote keys and statuses.
     *
     * @param string $key
     */
    private static function words(string $key): string
    {
        return ucwords(str_replace('_', ' ', $key));
    }

    /**
     * A logged value as text: activity properties and causer attributes are untyped.
     *
     * @param mixed $value
     */
    private static function text(mixed $value): string|null
    {
        if ($value === null) {
            return null;
        }

        return is_scalar($value) ? (string) $value : (string) json_encode($value);
    }
}
