<?php

declare(strict_types=1);

namespace App\Navigation;

/**
 * The Tabler icons the sidebars use. The value is the icon's Tabler name; React maps the same name to its
 * `@tabler/icons-react` component (resources/js/components/navigation/nav-icons.ts, which TypeScript checks covers
 * every case).
 */
enum NavIcon: string
{
    case ArrowsExchange = 'arrows-exchange';
    case Book = 'book';
    case BookFilled = 'book-filled';
    case Briefcase = 'briefcase-filled';
    case BuildingBank = 'building-bank';
    case Calculator = 'calculator-filled';
    case ChartLine = 'chart-line';
    case Clock = 'clock-filled';
    case FileArrowLeft = 'file-arrow-left';
    case HeartRateMonitor = 'heart-rate-monitor';
    case LayoutGrid = 'layout-grid-filled';
    case Lock = 'lock-filled';
    case Phone = 'phone-filled';
    case PlugConnected = 'plug-connected';
    case Settings = 'settings-filled';
    case ShieldCheck = 'shield-check-filled';
    case ToggleRight = 'toggle-right-filled';
    case Users = 'users';
    case UsersGroup = 'users-group';
    case Wallet = 'wallet';
}
