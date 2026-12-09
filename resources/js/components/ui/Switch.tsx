import { Switch as HeadlessSwitch } from '@headlessui/react';
import { cn } from '@/lib/cn';

/**
 * An on/off switch, drawn like the dark mode switch in the Blade user menu.
 */
export function Switch({
    checked,
    onChange,
    label,
    name,
    disabled,
    className,
}: {
    checked: boolean;
    onChange: (checked: boolean) => void;
    /** Names the switch for screen readers when no visible label is tied to it. */
    label?: string;
    name?: string;
    disabled?: boolean;
    className?: string;
}) {
    return (
        <HeadlessSwitch
            checked={checked}
            onChange={onChange}
            name={name}
            disabled={disabled}
            aria-label={label}
            className={cn(
                'relative inline-flex h-5 w-9 shrink-0 items-center rounded-full bg-muted transition-colors data-checked:bg-primary data-disabled:opacity-50',
                className,
            )}
        >
            <span className="inline-block size-4 translate-x-0.5 rounded-full bg-background transition-transform in-data-checked:translate-x-[18px] rtl:-translate-x-0.5 rtl:in-data-checked:-translate-x-[18px]" />
        </HeadlessSwitch>
    );
}
