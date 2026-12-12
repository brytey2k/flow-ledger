<?php

declare(strict_types=1);

use App\Http\Inertia\SessionTiming;

test('the warning comes at the right time for each session lifetime', function (int $lifetimeMinutes, int $lifetimeSeconds, int $warnSeconds) {
    $timing = SessionTiming::fromLifetimeMinutes($lifetimeMinutes);

    expect($timing->lifetimeSeconds)->toBe($lifetimeSeconds)
        ->and($timing->warnSeconds)->toBe($warnSeconds);
})->with([
    'no lifetime is raised to a minute, warned halfway' => [0, 60, 30],
    'a negative lifetime is raised to a minute' => [-5, 60, 30],
    'one minute is warned halfway' => [1, 60, 30],
    'two minutes are warned halfway' => [2, 120, 60],
    'three minutes are warned halfway' => [3, 180, 90],
    'four minutes are warned two minutes before' => [4, 240, 120],
    'the default two hours are warned two minutes before' => [120, 7200, 120],
    'a day is warned two minutes before' => [1440, 86400, 120],
]);
test('the warning never starts before the session does', function (int $lifetimeMinutes) {
    $timing = SessionTiming::fromLifetimeMinutes($lifetimeMinutes);

    expect($timing->warnSeconds)->toBeGreaterThan(0)
        ->and($timing->warnSeconds)->toBeLessThan($timing->lifetimeSeconds);
})->with([0, 1, 2, 5, 30, 120, 10080]);
