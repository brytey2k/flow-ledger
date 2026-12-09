<?php

declare(strict_types=1);

namespace App\Navigation;

use JsonSerializable;

/**
 * A run of sidebar entries under an optional heading.
 */
final readonly class NavSection implements JsonSerializable
{
    /**
     * @param string|null $heading
     * @param list<NavLink|NavGroup> $items
     */
    public function __construct(
        public string|null $heading,
        public array $items,
    ) {}

    /**
     * @return array{heading: string|null, items: list<NavLink|NavGroup>}
     */
    public function jsonSerialize(): array
    {
        return [
            'heading' => $this->heading,
            'items' => $this->items,
        ];
    }
}
