<?php

declare(strict_types=1);

test('phone input stacks before its fields can overflow a mobile viewport', function (): void {
    $contents = file_get_contents(dirname(__DIR__, 2) . '/resources/js/components/ui/PhoneInput.tsx');

    expect($contents)
        ->toBeString()
        ->toContain('className="flex flex-col gap-2 sm:flex-row"')
        ->toContain('className="sgh-select w-full sm:w-40 sm:shrink-0"')
        ->toContain('className="sgh-input w-full min-w-0"')
        ->not->toContain('min-w-36');
});
