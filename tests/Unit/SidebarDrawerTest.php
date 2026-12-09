<?php

declare(strict_types=1);

test('mobile drawer uses mutually exclusive display classes', function (): void {
    $contents = file_get_contents(dirname(__DIR__, 2) . '/resources/js/components/shell/Sidebar.tsx');

    expect($contents)
        ->toBeString()
        ->toContain("drawerOpen ? 'flex' : 'hidden'")
        ->toContain('lg:flex');
});
