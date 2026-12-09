import { useEffect, useRef, useState } from 'react';
import { useTranslation } from '@/lib/i18n';
import type { PermissionGroupData } from '@/generated/data';

/**
 * The permission checkboxes of a role's or user's permissions form, grouped by category (PermissionGroupData on the
 * server), with a "select all" box that is half-checked while only some are. Each checked box submits its id in
 * `permissions[]`, so it goes inside the page's <Form>.
 */
export function PermissionSelector({ groups, selectedIds }: { groups: PermissionGroupData[]; selectedIds: number[] }) {
    const { t } = useTranslation();
    const [selected, setSelected] = useState<Set<number>>(() => new Set(selectedIds));
    const selectAll = useRef<HTMLInputElement>(null);
    const allIds = groups.flatMap((group) => group.permissions.map((permission) => permission.id));
    const allChecked = allIds.length > 0 && allIds.every((id) => selected.has(id));
    const someChecked = allIds.some((id) => selected.has(id));

    useEffect(() => {
        if (selectAll.current) {
            selectAll.current.indeterminate = someChecked && !allChecked;
        }
    }, [someChecked, allChecked]);

    if (allIds.length === 0) {
        return (
            <div className="col-span-full">
                <p className="text-sm text-muted-foreground">{t('roles.permissions.none')}</p>
            </div>
        );
    }

    const toggle = (id: number, checked: boolean) => {
        setSelected((current) => {
            const next = new Set(current);
            if (checked) {
                next.add(id);
            } else {
                next.delete(id);
            }

            return next;
        });
    };

    return (
        <>
            <div className="flex items-center gap-2 border-b pb-4">
                <input
                    ref={selectAll}
                    type="checkbox"
                    id="select-all-permissions"
                    className="cursor-pointer"
                    checked={allChecked}
                    onChange={(event) => setSelected(event.target.checked ? new Set(allIds) : new Set())}
                />
                <label htmlFor="select-all-permissions" className="cursor-pointer text-sm font-medium">
                    {t('roles.permissions.select_all')}
                </label>
            </div>

            <div className="grid gap-6">
                {groups.map((group) => (
                    <div key={group.category}>
                        <h4 className="mb-3 text-sm font-semibold text-secondary-foreground">{group.label}</h4>
                        <div className="grid grid-cols-1 gap-4 lg:grid-cols-2 xl:grid-cols-3">
                            {group.permissions.map((permission) => (
                                <div key={permission.id} className="flex items-start gap-2">
                                    <input
                                        type="checkbox"
                                        id={`permission-${permission.id}`}
                                        name="permissions[]"
                                        value={permission.id}
                                        checked={selected.has(permission.id)}
                                        onChange={(event) => toggle(permission.id, event.target.checked)}
                                        className="permission-checkbox mt-1"
                                    />
                                    <label htmlFor={`permission-${permission.id}`} className="cursor-pointer text-sm">
                                        {permission.label}
                                    </label>
                                </div>
                            ))}
                        </div>
                    </div>
                ))}
            </div>
        </>
    );
}
