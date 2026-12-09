<?php

declare(strict_types=1);

namespace App\Navigation;

use JsonSerializable;

/**
 * A sidebar entry that opens to show its links. It starts open when one of them is the current page.
 */
final readonly class NavGroup implements JsonSerializable
{
    /**
     * @param string $label
     * @param NavIcon $icon
     * @param list<NavLink> $links
     */
    public function __construct(
        public string $label,
        public NavIcon $icon,
        public array $links,
    ) {}

    public function isActive(): bool
    {
        foreach ($this->links as $link) {
            if ($link->active) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{type: 'group', label: string, icon: string, active: bool, links: list<NavLink>}
     */
    public function jsonSerialize(): array
    {
        return [
            'type' => 'group',
            'label' => $this->label,
            'icon' => $this->icon->value,
            'active' => $this->isActive(),
            'links' => $this->links,
        ];
    }
}
