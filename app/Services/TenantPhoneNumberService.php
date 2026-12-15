<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PhoneNumberProblem;
use App\Models\Tenant;
use App\Models\Tenant\Staff;
use App\Support\PhoneNumberFormatter;
use Illuminate\Support\Facades\DB;

/** Finds and corrects badly stored staff phone numbers on behalf of a landlord admin. */
class TenantPhoneNumberService
{
    public function __construct(private readonly StaffService $staffService) {}

    /**
     * The staff whose phone number has a problem, by name.
     *
     * @param Tenant $tenant
     *
     * @return list<array{staff_id: int, name: string, branch: string|null, phone: string, problem: PhoneNumberProblem, suggestion: string|null}>
     */
    public function problems(Tenant $tenant): array
    {
        /** @var list<array{staff_id: int, name: string, branch: string|null, phone: string, problem: PhoneNumberProblem, suggestion: string|null}> $problems */
        $problems = $tenant->run(function (): array {
            $staff = Staff::query()
                ->select(['id', 'first_name', 'last_name', 'phone', 'branch_id'])
                ->with('branch:id,name')
                ->where('phone', '!=', '')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->orderBy('id')
                ->get();

            $timesUsed = array_count_values($staff->map(fn(Staff $member): string => $this->standardise((string) $member->phone))->all());
            $problems = [];

            foreach ($staff as $member) {
                $phone = (string) $member->phone;
                [$problem, $suggestion] = $this->check($phone);

                if ($problem === null && $timesUsed[$phone] > 1) {
                    $problem = PhoneNumberProblem::Shared;
                }

                if ($problem !== null) {
                    $problems[] = [
                        'staff_id' => $member->id,
                        'name' => $member->full_name,
                        'branch' => $member->branch?->name,
                        'phone' => $phone,
                        'problem' => $problem,
                        'suggestion' => $suggestion,
                    ];
                }
            }

            return $problems;
        });

        return $problems;
    }

    /**
     * Saves the corrected numbers. A staff member who is gone, or whose number is no longer the one the admin saw, is
     * skipped.
     *
     * @param Tenant $tenant
     * @param list<array{staff_id: int, current: string, phone: string|null}> $fixes
     * @param string $actor
     *
     * @return array{numbers_changed: int, numbers_skipped: int}
     */
    public function apply(Tenant $tenant, array $fixes, string $actor): array
    {
        /** @var array{numbers_changed: int, numbers_skipped: int} $result */
        $result = $tenant->run(fn(): array => DB::transaction(function () use ($fixes, $actor): array {
            $staff = Staff::query()->whereKey(array_column($fixes, 'staff_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $changed = 0;

            foreach ($fixes as $fix) {
                $member = $staff->get($fix['staff_id']);

                if ($member instanceof Staff && trim((string) $member->phone) === $fix['current']) {
                    $this->staffService->correctPhone($member, $fix['phone'], $actor);
                    $changed++;
                }
            }

            return ['numbers_changed' => $changed, 'numbers_skipped' => count($fixes) - $changed];
        }));

        return $result;
    }

    /** @return array{0: PhoneNumberProblem|null, 1: string|null} the problem, if any, and the number it was probably meant to be */
    private function check(string $phone): array
    {
        $standard = $this->standardise($phone);
        $withoutRepeat = PhoneNumberFormatter::withoutRepeatedDialCode($standard);

        if ($withoutRepeat !== null) {
            return [PhoneNumberProblem::RepeatedDialCode, $withoutRepeat];
        }

        if (PhoneNumberFormatter::isValid($standard)) {
            return $standard === $phone ? [null, null] : [PhoneNumberProblem::Formatting, $standard];
        }

        if (str_starts_with($standard, '+')) {
            return [PhoneNumberProblem::Invalid, null];
        }

        $asGhana = PhoneNumberFormatter::assemble('GH', $phone);

        return match (true) {
            $asGhana === null => [PhoneNumberProblem::Invalid, null],
            PhoneNumberFormatter::isValid($asGhana) => [PhoneNumberProblem::NoCountryCode, $asGhana],
            default => [PhoneNumberProblem::NoCountryCode, null],
        };
    }

    /** The number without spaces and symbols; with no country code of its own, it stays without one. */
    private function standardise(string $phone): string
    {
        return PhoneNumberFormatter::assemble(null, $phone) ?? '';
    }
}
