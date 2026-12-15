import {
    type Icon,
    IconArrowsExchange,
    IconBook,
    IconBookFilled,
    IconBriefcaseFilled,
    IconBuildingBank,
    IconCalculatorFilled,
    IconChartLine,
    IconClockFilled,
    IconFileArrowLeft,
    IconHeartRateMonitor,
    IconLayoutGridFilled,
    IconLockFilled,
    IconPhoneFilled,
    IconPlugConnected,
    IconSettingsFilled,
    IconShieldCheckFilled,
    IconToggleRightFilled,
    IconUsers,
    IconUsersGroup,
    IconWallet,
} from '@tabler/icons-react';
import type { NavIconName } from '@/generated/nav-icons';

/**
 * The React component for each sidebar icon (App\Navigation\NavIcon). A new case there fails the type check here
 * until it is added.
 */
export const navIcons: Record<NavIconName, Icon> = {
    'arrows-exchange': IconArrowsExchange,
    book: IconBook,
    'book-filled': IconBookFilled,
    'briefcase-filled': IconBriefcaseFilled,
    'building-bank': IconBuildingBank,
    'calculator-filled': IconCalculatorFilled,
    'chart-line': IconChartLine,
    'clock-filled': IconClockFilled,
    'file-arrow-left': IconFileArrowLeft,
    'heart-rate-monitor': IconHeartRateMonitor,
    'layout-grid-filled': IconLayoutGridFilled,
    'lock-filled': IconLockFilled,
    'phone-filled': IconPhoneFilled,
    'plug-connected': IconPlugConnected,
    'settings-filled': IconSettingsFilled,
    'shield-check-filled': IconShieldCheckFilled,
    'toggle-right-filled': IconToggleRightFilled,
    users: IconUsers,
    'users-group': IconUsersGroup,
    wallet: IconWallet,
};
