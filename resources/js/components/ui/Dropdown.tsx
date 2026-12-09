import { Menu, MenuButton, MenuItem, MenuItems, MenuSeparator } from '@headlessui/react';
import { Link } from '@inertiajs/react';
import type { ComponentProps, ReactNode } from 'react';
import { cn } from '@/lib/cn';

const ITEM_CLASSES = 'sgh-dropdown-item cursor-pointer data-focus:bg-accent data-focus:text-accent-foreground';

/**
 * A menu that opens from a button, as the Blade `dropdown` Alpine component does. Its panel floats above the page, so
 * a table's scroll frame no longer clips it (what `tableDropdown` works around).
 *
 *     <Dropdown button={<IconDots />} buttonLabel={t('common.actions')}>
 *         <DropdownLink href={edit.url(member)}>{t('common.edit')}</DropdownLink>
 *         <DropdownButton onClick={...}>{t('common.delete')}</DropdownButton>
 *     </Dropdown>
 */
export function Dropdown({
    button,
    buttonLabel,
    buttonClassName = 'sgh-btn sgh-btn-outline sgh-btn-sm',
    panelClassName,
    anchor = 'bottom end',
    children,
}: {
    button: ReactNode;
    /** Names the button for screen readers when it shows only an icon. */
    buttonLabel?: string;
    buttonClassName?: string;
    panelClassName?: string;
    anchor?: 'bottom end' | 'bottom start';
    children: ReactNode;
}) {
    return (
        <Menu>
            <MenuButton className={buttonClassName} aria-label={buttonLabel}>
                {button}
            </MenuButton>
            <MenuItems anchor={{ to: anchor, gap: 8 }} className={cn('sgh-popover min-w-48 outline-none', panelClassName)}>
                {children}
            </MenuItems>
        </Menu>
    );
}

/** A menu entry that opens an Inertia page. For a page that is still Blade, use DropdownAnchor. */
export function DropdownLink({ className, ...props }: ComponentProps<typeof Link>) {
    return (
        <MenuItem>
            <Link className={cn(ITEM_CLASSES, className)} {...props} />
        </MenuItem>
    );
}

/** A menu entry that is a plain link: a Blade page, another site, or a download. */
export function DropdownAnchor({ className, ...props }: ComponentProps<'a'>) {
    return (
        <MenuItem>
            <a className={cn(ITEM_CLASSES, className)} {...props} />
        </MenuItem>
    );
}

/** A menu entry that runs an action. */
export function DropdownButton({ className, ...props }: ComponentProps<'button'>) {
    return (
        <MenuItem>
            <button type="button" className={cn(ITEM_CLASSES, 'text-start', className)} {...props} />
        </MenuItem>
    );
}

export function DropdownDivider() {
    return <MenuSeparator className="my-2 border-t border-border" />;
}
