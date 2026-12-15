<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Inertia\Data\UssdUsageData;
use App\Http\Inertia\Data\UssdUsageRowData;
use App\Models\Landlord\UssdChannel;
use App\Models\Landlord\UssdSessionLog;
use App\Models\Tenant;
use Illuminate\Support\Collection;

/** Counts USSD sessions by month. These are our own counts, to compare with the provider's bill. */
class UssdUsageService
{
    private const int MONTHS = 6;

    /**
     * @param Collection<int, UssdChannel> $channels all a tenant's own codes
     */
    public function ofTenantCodes(Collection $channels): UssdUsageData
    {
        return new UssdUsageData($this->monthNames(), $this->byCode($channels, $this->counts($channels)), []);
    }

    /**
     * @param Collection<int, UssdChannel> $channels all the shared codes
     */
    public function ofSharedCodes(Collection $channels): UssdUsageData
    {
        $counts = $this->counts($channels);
        $tenants = Tenant::query()->findMany($counts->pluck('tenant_id')->filter()->unique()->all())->keyBy('id');

        $byTenant = $counts->whereNotNull('tenant_id')->groupBy('tenant_id')
            ->map(function (Collection $rows, string $tenantId) use ($tenants): UssdUsageRowData {
                $name = $tenants->get($tenantId)?->getAttribute('name');

                return $this->row(is_string($name) && $name !== '' ? $name : $tenantId, $rows);
            })
            ->sortBy(fn(UssdUsageRowData $row): string => mb_strtolower($row->label))
            ->values();

        $unknown = $counts->whereNull('tenant_id');

        return new UssdUsageData($this->monthNames(), $this->byCode($channels, $counts), [
            ...$byTenant->all(),
            ...($unknown->isEmpty() ? [] : [$this->row(__('ussd.usage.no_tenant'), $unknown)]),
        ]);
    }

    /**
     * @param Collection<int, UssdChannel> $channels
     * @param Collection<int, \stdClass> $counts
     *
     * @return list<UssdUsageRowData>
     */
    private function byCode(Collection $channels, Collection $counts): array
    {
        return array_values($channels->map(fn(UssdChannel $channel): UssdUsageRowData => $this->row(
            $channel->name . ($channel->service_code === null ? '' : " ({$channel->service_code})"),
            $counts->where('ussd_channel_id', $channel->id),
        ))->all());
    }

    /**
     * @param string $label
     * @param Collection<int, \stdClass> $counts
     */
    private function row(string $label, Collection $counts): UssdUsageRowData
    {
        return new UssdUsageRowData($label, array_map(
            static fn(string $month): int => $counts->where('month', $month)->sum(static fn(\stdClass $count): int => is_numeric($count->sessions) ? (int) $count->sessions : 0),
            $this->months(),
        ));
    }

    /**
     * @param Collection<int, UssdChannel> $channels
     *
     * @return Collection<int, \stdClass> rows of ussd_channel_id, tenant_id, month (2026-12) and sessions
     */
    private function counts(Collection $channels): Collection
    {
        return UssdSessionLog::query()
            ->whereIn('ussd_channel_id', $channels->pluck('id'))
            ->where('started_at', '>=', now()->startOfMonth()->subMonths(self::MONTHS - 1))
            ->selectRaw("ussd_channel_id, tenant_id, TO_CHAR(started_at, 'YYYY-MM') as month, COUNT(*) as sessions")
            ->groupByRaw("ussd_channel_id, tenant_id, TO_CHAR(started_at, 'YYYY-MM')")
            ->toBase()
            ->get();
    }

    /** @return list<string> such as 2026-12, the current month first */
    private function months(): array
    {
        return array_map(static fn(int $ago): string => now()->startOfMonth()->subMonths($ago)->format('Y-m'), range(0, self::MONTHS - 1));
    }

    /** @return list<string> */
    private function monthNames(): array
    {
        return array_map(static fn(int $ago): string => now()->startOfMonth()->subMonths($ago)->translatedFormat('M Y'), range(0, self::MONTHS - 1));
    }
}
