import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { useTranslation } from '@/lib/i18n';
import type { PermissionsCatalogueProps } from '@/generated/data';

export default function Index({ groups, totalPermissions }: PermissionsCatalogueProps) {
    const { t, tChoice } = useTranslation();
    const [search, setSearch] = useState('');
    const term = search.toLowerCase();
    const matches = (key: string) => search === '' || key.toLowerCase().includes(term);

    return (
        <>
            <Head title={t('landlord.permissions.title')} />
            <div className="sgh-container-fixed">
                <div className="flex flex-wrap items-center justify-between gap-5 pb-7.5">
                    <div className="flex flex-col gap-2">
                        <h1 className="text-xl font-medium leading-none text-mono">{t('landlord.permissions.title')}</h1>
                        <p className="text-sm text-secondary-foreground">{t('landlord.permissions.subtitle')}</p>
                    </div>
                </div>
            </div>

            <div className="sgh-container-fixed">
                <div className="grid gap-5 lg:gap-7.5">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <input
                            type="search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            className="sgh-input w-full sm:max-w-xs"
                            placeholder={t('landlord.permissions.search')}
                            aria-label={t('landlord.permissions.search')}
                        />
                        <span className="sgh-badge sgh-badge-outline">{tChoice('landlord.permissions.count', totalPermissions)}</span>
                    </div>

                    {groups.map((group) => (
                        <div key={group.category} className="sgh-card" hidden={!group.permissions.some((permission) => matches(permission.key))}>
                            <div className="sgh-card-header">
                                <h3 className="sgh-card-title">{group.label}</h3>
                                <span className="sgh-badge sgh-badge-outline">{group.permissions.length}</span>
                            </div>
                            <div className="sgh-card-table">
                                <table className="sgh-table">
                                    <thead>
                                        <tr>
                                            <th className="min-w-[220px]">{t('landlord.permissions.columns.permission')}</th>
                                            <th className="min-w-[220px]">{t('landlord.permissions.columns.key')}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {group.permissions.map((permission) => (
                                            <tr key={permission.key} hidden={!matches(permission.key)}>
                                                <td className="text-sm text-foreground">{permission.label}</td>
                                                <td>
                                                    <code className="text-xs text-secondary-foreground">{permission.key}</code>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    ))}
                </div>
            </div>
        </>
    );
}
