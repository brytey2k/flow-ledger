<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\SettingsService;

/**
 * The logos a tenant uploaded in its settings, with Flow Ledger's own as the fallback, for the app layout's sidebar
 * and header.
 *
 * @phpstan-type Logos array{light: string, dark: string, miniLight: string, miniDark: string}
 */
final readonly class TenantBranding
{
    public function __construct(private SettingsService $settings) {}

    /**
     * `light`/`dark` for the full sidebar in each theme; `miniLight`/`miniDark` for the collapsed sidebar.
     *
     * @return Logos
     */
    public function logos(): array
    {
        $small = $this->settings->getSmallLogoUrl();
        $own = self::flowLedger();

        return [
            'light' => $this->settings->getLightLogoUrl() ?? $own['light'],
            'dark' => $this->settings->getDarkLogoUrl() ?? $own['dark'],
            'miniLight' => $small ?? $own['miniLight'],
            'miniDark' => $small ?? $own['miniDark'],
        ];
    }

    /**
     * Flow Ledger's own logos, for the central (landlord) area and as the tenant fallback.
     *
     * @return Logos
     */
    public static function flowLedger(): array
    {
        return [
            'light' => asset('assets/media/app/flowledger_logo_light.png'),
            'dark' => asset('assets/media/app/flowledger_logo_dark.png'),
            'miniLight' => asset('assets/media/app/flowledger_icon_light.png'),
            'miniDark' => asset('assets/media/app/flowledger_icon_dark.png'),
        ];
    }

    /**
     * The icons the header shows on small screens: always Flow Ledger's own, as the Blade header drew them.
     *
     * @return array{light: string, dark: string}
     */
    public static function mobileIcons(): array
    {
        return [
            'light' => asset('assets/media/app/flowledger_icon_light.png'),
            'dark' => asset('assets/media/app/flowledger_icon_dark.png'),
        ];
    }
}
