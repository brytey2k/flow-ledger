<?php

declare(strict_types=1);

namespace App\Navigation;

use JsonSerializable;

/**
 * One sidebar link. `active` marks the page the request is on.
 */
final readonly class NavLink implements JsonSerializable
{
    public function __construct(
        public string $label,
        public string $url,
        public NavIcon|null $icon,
        public bool $active,
    ) {}

    /**
     * @return array{type: 'link', label: string, url: string, icon: string|null, active: bool}
     */
    public function jsonSerialize(): array
    {
        return [
            'type' => 'link',
            'label' => $this->label,
            'url' => $this->url,
            'icon' => $this->icon?->value,
            'active' => $this->active,
        ];
    }
}
