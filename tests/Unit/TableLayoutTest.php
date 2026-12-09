<?php

declare(strict_types=1);

test('approval total value is aligned with the amount column', function (): void {
    $contents = file_get_contents(dirname(__DIR__, 2) . '/resources/js/pages/Tenant/Approvals/Show.tsx');

    expect($contents)
        ->toBeString()
        ->toMatch(
            '/<tfoot>\s*<tr>\s*<td colSpan=\{2\}[^>]*>.*?<\/td>\s*<td className="text-end">/s',
        );
});
