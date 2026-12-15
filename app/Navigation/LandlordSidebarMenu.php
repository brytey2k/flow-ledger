<?php

declare(strict_types=1);

namespace App\Navigation;

/**
 * The sidebar of the central (landlord) area, drawn by React (the `shell.menu` shared prop).
 */
final readonly class LandlordSidebarMenu
{
    public function __construct(private MenuBuilder $menu) {}

    /**
     * @return list<NavSection>
     */
    public function build(): array
    {
        $m = $this->menu;

        return $m->menu([
            $m->section(__('navigation.sections.system_management'), [
                $m->link(__('navigation.overview'), 'landlord.overview.index', NavIcon::HeartRateMonitor),
                $m->link(__('navigation.tenants'), 'landlord.tenants.index', NavIcon::Briefcase),
                $m->link(__('navigation.feature_flags'), 'landlord.feature-flags.index', NavIcon::ToggleRight),
                $m->link(__('navigation.ussd_codes'), 'landlord.ussd-codes.index', NavIcon::Phone),
                $m->link(__('navigation.permissions'), 'landlord.permissions.index', NavIcon::Lock),
            ]),
        ]);
    }
}
