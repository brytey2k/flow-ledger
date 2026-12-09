<?php

declare(strict_types=1);

namespace App\Navigation;

use Illuminate\Http\Request;

/**
 * Builds sidebar menus that leave out what the user may not see: a hidden link is dropped, a group with no links
 * left is dropped, and so is a section with no entries left, heading and all.
 */
final readonly class MenuBuilder
{
    public function __construct(private Request $request) {}

    /**
     * @param string|null $heading
     * @param list<NavLink|NavGroup|null> $items
     */
    public function section(string|null $heading, array $items): NavSection|null
    {
        $items = array_values(array_filter($items));

        return $items === [] ? null : new NavSection($heading, $items);
    }

    /**
     * @param string $label
     * @param NavIcon $icon
     * @param list<NavLink|null> $links
     */
    public function group(string $label, NavIcon $icon, array $links): NavGroup|null
    {
        $links = array_values(array_filter($links));

        return $links === [] ? null : new NavGroup($label, $icon, $links);
    }

    /**
     * @param string $label
     * @param string $routeName the route the link opens
     * @param NavIcon|null|null $icon
     * @param bool $visible
     * @param list<string> $activeOn route name patterns (as for routeIs()) on which the link is the current page;
     *                               defaults to the route's own pages (see ownPages())
     * @param list<string> $activeExcept route name patterns that are not, though $activeOn matches them
     */
    public function link(
        string $label,
        string $routeName,
        NavIcon|null $icon = null,
        bool $visible = true,
        array $activeOn = [],
        array $activeExcept = [],
    ): NavLink|null {
        if (! $visible) {
            return null;
        }

        $activeOn = $activeOn === [] ? $this->ownPages($routeName) : $activeOn;
        $active = $this->request->routeIs(...$activeOn)
            && ($activeExcept === [] || ! $this->request->routeIs(...$activeExcept));

        return new NavLink($label, route($routeName), $icon, $active);
    }

    /**
     * @param list<NavSection|null> $sections
     *
     * @return list<NavSection>
     */
    public function menu(array $sections): array
    {
        return array_values(array_filter($sections));
    }

    /**
     * The pages a link counts as current on: for a resource's index (`members.index`), every page of the resource
     * (`members.*`); for any other route (`reports.income-summary`), the route and the routes named under it
     * (`reports.income-summary.breakdown`).
     *
     * @param string $routeName
     *
     * @return list<string>
     */
    private function ownPages(string $routeName): array
    {
        if (str_ends_with($routeName, '.index')) {
            return [substr($routeName, 0, -strlen('index')) . '*'];
        }

        return [$routeName, $routeName . '.*'];
    }
}
