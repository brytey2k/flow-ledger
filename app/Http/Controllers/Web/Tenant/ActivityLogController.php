<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Inertia\Data\OptionData;
use App\Http\Inertia\Data\PaginationData;
use App\Http\Inertia\Data\Tenant\ActivityLogEntryData;
use App\Http\Inertia\Data\Tenant\ActivityLogFiltersData;
use App\Http\Inertia\Data\Tenant\ActivityLogIndexProps;
use App\Http\Inertia\Data\Tenant\ActivityLogShowProps;
use App\Models\Tenant\Activity;
use App\Repositories\ActivityLogRepository;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function __construct(
        private readonly ActivityLogRepository $repository,
    ) {}

    public function index(Request $request): Response
    {
        $subjectType = $request->filled('subject_type') ? $request->string('subject_type')->toString() : null;
        $event = $request->filled('event') ? $request->string('event')->toString() : null;
        $causer = $request->filled('causer') ? $request->string('causer')->toString() : null;

        $logs = $this->repository->paginated($subjectType, $event, $causer);

        $subjectTypes = [];

        foreach ($this->repository->subjectTypeOptions() as $alias => $label) {
            $subjectTypes[] = new OptionData(value: $alias, label: $label);
        }

        return Inertia::render('Tenant/ActivityLog/Index', new ActivityLogIndexProps(
            entries: array_values(array_map(
                fn(Activity $activity): ActivityLogEntryData => ActivityLogEntryData::fromModel($activity, $this->repository),
                $logs->items(),
            )),
            pagination: PaginationData::fromPaginator($logs),
            subjectTypes: $subjectTypes,
            filters: new ActivityLogFiltersData(subjectType: $subjectType, event: $event, causer: $causer),
        ));
    }

    public function show(int $activityLog): Response
    {
        $log = $this->repository->find($activityLog);

        return Inertia::render('Tenant/ActivityLog/Show', new ActivityLogShowProps(
            entry: ActivityLogEntryData::fromModel($log, $this->repository),
            propertiesJson: $log->properties === null || $log->properties->isEmpty() ? null : (string) json_encode($log->properties, JSON_PRETTY_PRINT),
        ));
    }
}
