import { Link } from '@inertiajs/react';
import { navIcons } from '@/components/navigation/nav-icons';
import { cn } from '@/lib/cn';
import type { NavLink, NavSection } from '@/types/inertia';

/**
 * The sidebar menu from the `shell.menu` prop, drawn as the Blade sidebars drew it. While the sidebar is collapsed,
 * the CSS (design-system.css) hides the headings and titles and leaves the icons.
 */
export function SidebarMenu({ menu }: { menu: NavSection[] }) {
    return (
        <nav className="flex grow flex-col gap-1" id="sidebar_menu">
            {menu.map((section, index) => (
                <div key={section.heading ?? `section-${index}`} className="contents">
                    {section.heading !== null && <div className="sgh-nav-heading">{section.heading}</div>}
                    {section.items.map((item) =>
                        item.type === 'group'
                            ? item.links.map((link) => <MenuLink key={link.url} link={link} />)
                            : <MenuLink key={item.url} link={item} />,
                    )}
                </div>
            ))}
        </nav>
    );
}

function MenuLink({ link }: { link: NavLink }) {
    const Icon = link.icon ? navIcons[link.icon] : null;

    return (
        <Link href={link.url} className={cn('sgh-nav-item gap-2.5', link.active && 'active')} aria-current={link.active ? 'page' : undefined}>
            {Icon && (
                <span className="sgh-nav-icon">
                    <Icon className="size-4" aria-hidden />
                </span>
            )}
            <span className="sgh-nav-title text-nowrap">{link.label}</span>
        </Link>
    );
}
