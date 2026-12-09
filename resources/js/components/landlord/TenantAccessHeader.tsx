import { Link } from '@inertiajs/react';
import { Fragment, type ReactNode } from 'react';

export interface Crumb {
    label: string;
    href?: { url: string; method: 'get' };
}

/**
 * The header of the landlord's pages about a tenant's roles and users: the title, a trail of links back up (Tenants /
 * tenant / page), and the buttons on the end.
 */
export function TenantAccessHeader({ title, crumbs, actions }: { title: string; crumbs: Crumb[]; actions: ReactNode }) {
    return (
        <div className="sgh-container-fixed">
            <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
                <div className="flex flex-col justify-center gap-2">
                    <h1 className="text-xl font-medium leading-none text-mono">{title}</h1>
                    <div className="flex items-center gap-2 text-sm font-normal text-secondary-foreground">
                        {crumbs.map((crumb, position) => (
                            <Fragment key={position}>
                                {position > 0 && <span>/</span>}
                                {crumb.href ? (
                                    <Link href={crumb.href} className="hover:text-primary">
                                        {crumb.label}
                                    </Link>
                                ) : (
                                    <span>{crumb.label}</span>
                                )}
                            </Fragment>
                        ))}
                    </div>
                </div>
                <div className="flex items-center gap-2.5">{actions}</div>
            </div>
        </div>
    );
}

/**
 * An outlined button in a page header that opens another page, with its icon.
 */
export function HeaderLink({ href, icon, label }: { href: { url: string; method: 'get' }; icon: ReactNode; label: string }) {
    return (
        <Link className="sgh-btn sgh-btn-outline" href={href}>
            {icon}
            {label}
        </Link>
    );
}
